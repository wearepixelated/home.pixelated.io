<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 04:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Diet.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\models\planning\Units;

/**
 * What a person needs from a meal, and the rules for whether a recipe suits it. Pure ( no database ).
 *
 * A "need" is an array:
 *   eats    what they eat, strictest first: vegan, vegetarian, pescatarian, everything
 *   flags   gluten_free, garlic_free, allium_free, low_fodmap   ( 1 or 0 )
 *   avoid   ids of specific ingredients they do not eat
 *
 * A meal is eaten by several people and must suit them all, so their needs are COMBINED: the strictest level, every flag
 * anyone has, every ingredient anyone avoids ( combine() ). A recipe suits a need if its animal level is allowed, it has
 * every flag, and it contains nothing that is avoided ( meets() ).
 *
 * Also: recipes.animal and the recipes' flag columns, people.eats / people.need_*, plan_weeks, and dev/SQL/refresh_flags.sql
 * ( how a recipe gets its flags ). The level and flag lists are the same in all of them.
 */
final class Diet
{
    /** What someone eats, strictest first. The order matters: the first one wins when people are combined. */
    public const LEVELS = ['vegan' => 'Vegan', 'vegetarian' => 'Vegetarian', 'pescatarian' => 'Pescatarian', 'everything' => 'Eats anything'];

    /** The flags a person can need and a recipe can have, in the order they are shown */
    public const FLAGS = ['gluten_free' => 'Gluten free', 'garlic_free' => 'No garlic', 'allium_free' => 'No alliums', 'low_fodmap' => 'Low FODMAP'];

    /** What a recipe is, most strict first. A person who eats a level accepts recipes at that level or stricter. */
    public const ANIMAL = ['vegan' => 'Vegan', 'vegetarian' => 'Vegetarian', 'pescatarian' => 'Pescatarian', 'meat' => 'Contains meat'];

    /**
     * Alliums that cannot be swapped out of a recipe. Garlic and onion ( spring onion, scallion ) can be swapped ( Recipe::GARLIC_SWAP, or leave the onion out ),
     * so a "no garlic" or "no alliums" need keeps a recipe that has only those, and flags it ( issues() ) instead of hiding it. Used by sql() only.
     * Also: dev/SQL/refresh_flags.sql, which says whether a recipe has ANY allium ( the flag ), not whether it can be swapped.
     */
    private const HARD_ALLIUMS = 'leek|shallot|chive';

    /** What to say about a recipe that does not meet a flag */
    public const PROBLEMS = ['gluten_free' => 'Not gluten free', 'garlic_free' => 'Has garlic', 'allium_free' => 'Has alliums', 'low_fodmap' => 'Not low FODMAP'];

    /** Which recipe levels a person at each level will eat */
    private const ACCEPTS = [
        'vegan' => ['vegan'],
        'vegetarian' => ['vegan', 'vegetarian'],
        'pescatarian' => ['vegan', 'vegetarian', 'pescatarian'],
        'everything' => ['vegan', 'vegetarian', 'pescatarian', 'meat'],
    ];

    /**
     * A need with nothing in it: eats anything, avoids nothing
     */
    public static function none(): array
    {
        return ['eats' => 'everything'] + array_fill_keys(array_keys(self::FLAGS), 0) + ['avoid' => [], 'tags' => []];
    }

    /**
     * One avoided ingredient inside a need: one part for each reason it is avoided, so a recipe line is judged by the reasons IT breaks
     * ( asafetida is avoided for gluten at any amount and for FODMAP only above a quarter teaspoon: a recipe with a pinch breaks only the first, which has a fix ).
     *
     * @param      array  $parts  flag => [ 'dose' => bool, 'limit' => float|null, 'unit' => string ]. The flag is gluten, garlic, allium, fodmap or manual ( picked by hand, never fixable ).
     *                            A dose part counts only above its limit ( per adult portion; null: at any amount ), the others at any amount.
     * @param      array  $fixes  the flags this ingredient has a swap or a skip for ( ingredient_fixes )
     * @param      array  $weights  unit => grams for one of that unit ( ingredient_weights ), so a tin or an "each" can be compared with a limit in grams
     */
    public static function avoidEntry(array $parts, array $fixes, array $weights = []): array
    {
        return ['parts' => $parts, 'fixes' => array_values(array_unique($fixes)), 'weights' => $weights];
    }

    /**
     * The parts of an entry that a recipe line breaks. A line with no amount, or in a unit that can not be compared with the limit, takes the cautious side.
     *
     * @return     string[]  flags
     */
    private static function broken(array $entry, ?float $quantity, string $unit): array
    {
        $out = [];
        foreach ($entry['parts'] as $flag => $part) {
            if (!$part['dose'] || $part['limit'] === null || $quantity === null || !self::within($entry, $quantity, $unit, $part)) {
                $out[] = $flag;
            }
        }
        return $out;
    }

    /**
     * Is a line's amount within a dose part's limit. Weights and volumes compare directly; a tin, an "each" or a spoon is turned into grams with the ingredient's own
     * weight for it ( when the limit is in grams ). Not comparable at all counts as over, the cautious side.
     */
    private static function within(array $entry, float $quantity, string $unit, array $part): bool
    {
        $limit = Units::grams((float) $part['limit'], $part['unit']);
        $grams = Units::grams($quantity, $unit, $entry['weights'] ?? []);
        if ($limit !== null && $grams !== null) {
            return $grams <= $limit + 1e-9;
        }
        return Units::within($quantity, $unit, (float) $part['limit'], $part['unit']) === true;
    }

    /**
     * Can what a line breaks be cured with a swap or a skip: each broken reason has one, none was picked by hand, and the recipe does not insist on the line
     *
     * @param      string[]  $broken  from broken()
     */
    private static function fixable(array $entry, array $broken, bool $essential): bool
    {
        return $broken && !$essential && !in_array('manual', $broken, true) && !array_diff($broken, $entry['fixes']);
    }

    /**
     * Make a need from loose input ( a database row, a form ), keeping only what is real
     *
     * @param      array   $row     with eats and/or the flag keys, and avoid ( ids )
     * @param      string  $prefix  a prefix on the flag keys ( people.need_gluten_free has "need_" )
     */
    public static function make(array $row, string $prefix = ''): array
    {
        $need = self::none();
        $eats = (string) ($row['eats'] ?? 'everything');
        $need['eats'] = isset(self::LEVELS[$eats]) ? $eats : 'everything';
        foreach (array_keys(self::FLAGS) as $flag) {
            $need[$flag] = (int) !empty($row[$prefix . $flag]);
        }
        // avoid is a map ingredient id => entry ( avoidEntry() ), or a plain list of ids ( each then a hand picked one, avoided at any amount )
        foreach ((array) ($row['avoid'] ?? []) as $key => $value) {
            $id = is_array($value) ? (int) $key : (int) $value;
            if ($id > 0) {
                $need['avoid'][$id] = is_array($value) ? $value : self::avoidEntry(['manual' => ['dose' => false, 'limit' => null, 'unit' => '']], []);
            }
        }
        ksort($need['avoid']);
        $need['tags'] = array_values(array_intersect(array_keys(self::FLAGS), (array) ($row['tags'] ?? [])));
        return self::normalise($need);
    }

    /**
     * No alliums means no garlic either
     */
    private static function normalise(array $need): array
    {
        if ($need['allium_free']) {
            $need['garlic_free'] = 1;
        }
        return $need;
    }

    /**
     * What a meal must suit when all of these people are eating it: the strictest level, every flag, every avoided ingredient
     *
     * @param      array  ...$needs  one need per person eating
     */
    public static function combine(array ...$needs): array
    {
        $out = self::none();
        $order = array_keys(self::LEVELS);
        foreach ($needs as $need) {
            if (array_search($need['eats'], $order, true) < array_search($out['eats'], $order, true)) {
                $out['eats'] = $need['eats'];
            }
            foreach (array_keys(self::FLAGS) as $flag) {
                $out[$flag] = (int) ($out[$flag] || !empty($need[$flag]));
            }
            foreach (($need['avoid'] ?? []) as $id => $entry) {
                $out['avoid'][$id] = isset($out['avoid'][$id]) ? self::pool($out['avoid'][$id], $entry) : $entry;
            }
            $out['tags'] = array_values(array_unique([...$out['tags'], ...($need['tags'] ?? [])]));
        }
        ksort($out['avoid']);
        $out['tags'] = array_values(array_intersect(array_keys(self::FLAGS), $out['tags']));
        return self::normalise($out);
    }

    /**
     * What one recipe line breaks for a need, and whether a swap or leaving it out cures it. The one rule behind issues() and RecipeAdapter.
     *
     * @param      array  $line  name, quantity, unit, essential
     *
     * @return     array|null  null when the line is fine; otherwise [ 'broken' => flags, 'fixable' => bool ]
     */
    public static function judge(array $need, int $ingredient_id, array $line): ?array
    {
        $entry = $need['avoid'][$ingredient_id] ?? null;
        if (!$entry) {
            return null;
        }
        $quantity = isset($line['quantity']) && $line['quantity'] !== '' ? (float) $line['quantity'] : null;
        $broken = self::broken($entry, $quantity, (string) ($line['unit'] ?? ''));
        return $broken ? ['broken' => $broken, 'fixable' => self::fixable($entry, $broken, !empty($line['essential']))] : null;
    }

    /**
     * Two people avoid the same ingredient: the meal must suit both, so each reason is the stricter of the two
     */
    private static function pool(array $a, array $b): array
    {
        $parts = $a['parts'];
        foreach ($b['parts'] as $flag => $part) {
            if (!isset($parts[$flag])) {
                $parts[$flag] = $part;
                continue;
            }
            $mine = $parts[$flag];
            // at any amount beats a limit; two limits in the same unit: the smaller; in different units: no amount is safe
            $both = $mine['dose'] && $part['dose'];
            $limit = !$both ? null : (($mine['limit'] === null || $part['limit'] === null || $mine['unit'] !== $part['unit']) ? null : min($mine['limit'], $part['limit']));
            $parts[$flag] = ['dose' => $both, 'limit' => $limit, 'unit' => $limit === null ? '' : $mine['unit']];
        }
        return self::avoidEntry($parts, [...$a['fixes'], ...$b['fixes']], $a['weights'] + $b['weights']);
    }

    /**
     * Does this recipe suit this need
     *
     * @param      array  $recipe  animal, the flag keys, and ingredients ( id => name ) or ingredient_ids
     */
    public static function meets(array $need, array $recipe): bool
    {
        return !self::unmet($need, $recipe);
    }

    /** One word for each flag, for a line that has to fit a small card ( "gluten, garlic, FODMAP" ) */
    public const SHORT = ['gluten_free' => 'gluten', 'garlic_free' => 'garlic', 'allium_free' => 'alliums', 'low_fodmap' => 'FODMAP'];

    /**
     * What a recipe fails, as phrases: empty when it suits. Used to flag a meal that was picked by hand.
     *
     * @return     string[]
     */
    public static function unmet(array $need, array $recipe): array
    {
        return array_column(self::issues($need, $recipe, 'block'), 'long');
    }

    /**
     * The same, in one or two words each ( "gluten", "alliums", "aubergine" ), for a line on a card
     *
     * @return     string[]
     */
    public static function unmetShort(array $need, array $recipe): array
    {
        return array_column(self::issues($need, $recipe, 'block'), 'short');
    }

    /**
     * What a recipe has that someone avoids but a swap or leaving it out cures ( "garlic", "onion" ): fine to cook, with a change
     *
     * @return     string[]
     */
    public static function swapsShort(array $need, array $recipe): array
    {
        return array_column(self::issues($need, $recipe, 'swap'), 'short');
    }

    /**
     * Like swapsShort, in a sentence each
     *
     * @return     string[]
     */
    public static function swaps(array $need, array $recipe): array
    {
        return array_column(self::issues($need, $recipe, 'swap'), 'long');
    }

    /**
     * What a recipe fails, each as a long and a short wording ( the one rule behind unmet(), unmetShort(), swaps() and swapsShort() )
     *
     * @param      string  $level  block: it does not suit. swap: it suits once something is swapped or left out.
     *
     * @return     array  [ [ 'long' => ..., 'short' => ... ], ... ]
     */
    private static function issues(array $need, array $recipe, string $level): array
    {
        $out = [];
        if ($level === 'block') {
            if (!in_array($recipe['animal'] ?? 'vegan', self::ACCEPTS[$need['eats']] ?? [], true)) {
                $kind = strtolower(self::LEVELS[$need['eats']]);
                $out[] = ['long' => 'Not ' . $kind, 'short' => 'not ' . $kind];
            }
            foreach (array_keys(self::FLAGS) as $flag) {
                if (!empty($need[$flag]) && empty($recipe[$flag])) {
                    $out[] = ['long' => self::PROBLEMS[$flag], 'short' => self::SHORT[$flag]];
                }
            }
        }
        if (!empty($need['avoid'])) {
            // "ingredients": id => name, or id => [ name, quantity, unit, essential ] ( then the amount decides for a limit, and a recipe can insist on a line );
            // "ingredient_ids" alone says only that there is one
            $lines = $recipe['ingredients'] ?? array_fill_keys(array_map('intval', $recipe['ingredient_ids'] ?? []), 'something avoided');
            foreach ($need['avoid'] as $id => $entry) {
                if (!isset($lines[$id])) {
                    continue;
                }
                $line = is_array($lines[$id]) ? $lines[$id] : ['name' => $lines[$id]];
                $verdict = self::judge($need, (int) $id, $line);
                if (!$verdict) {
                    continue;
                }
                if (($level === 'swap') === $verdict['fixable']) {
                    $out[] = ['long' => ($verdict['fixable'] ? 'Swap or leave out: ' : 'Has ') . mb_strtolower($line['name']), 'short' => mb_strtolower($line['name'])];
                }
            }
        }
        return $out;
    }

    /**
     * The SQL that keeps only recipes suiting a need. Everything comes from the constants and integer ids, never from text.
     */
    public static function sql(array $need, string $table = 'recipes'): string
    {
        $sql = '';
        if ($need['eats'] !== 'everything') {
            $sql .= " AND $table.animal IN ('" . implode("','", self::ACCEPTS[$need['eats']]) . "')";
        }
        foreach (array_keys(self::FLAGS) as $flag) {
            // garlic_free and allium_free are not filtered on their flags: garlic and onion can be swapped, so see HARD_ALLIUMS below
            if (!empty($need[$flag]) && $flag !== 'garlic_free' && $flag !== 'allium_free') {
                $sql .= " AND $table.$flag = 1";
            }
        }
        if (!empty($need['allium_free'])) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM recipe_ingredients al JOIN ingredients ai ON ai.id = al.ingredient_id WHERE al.recipe_id = $table.id AND ai.name REGEXP '" . self::HARD_ALLIUMS . "')";
        }
        return $sql . self::avoidSql($need, $table);
    }

    /**
     * The part of sql() for avoided ingredients: a recipe is dropped only when it has an avoided ingredient in a way that breaks a reason AND that cannot be cured
     * ( no swap or skip for the reason, picked by hand, or the recipe insists on the line ). Always-blocking ingredients are grouped into one test; ones decided by an amount get their own.
     */
    private static function avoidSql(array $need, string $table): string
    {
        $always = [];       // ids of which any line blocks
        $essential = [];    // ids of which a line blocks only when the recipe insists on it
        $own = [];          // id => condition on the line ( al ), for ingredients decided by an amount
        foreach (($need['avoid'] ?? []) as $id => $entry) {
            $id = (int) $id;
            $conds = [];
            foreach ($entry['parts'] as $flag => $part) {
                $fixable = $flag !== 'manual' && in_array($flag, $entry['fixes'], true);
                $always_breaks = !$part['dose'] || $part['limit'] === null || !Units::comparable($part['unit']);
                if ($always_breaks) {
                    $conds[] = $fixable ? 'E' : 'A';
                    continue;
                }
                // every unit that can be turned into the limit's unit, and how many of the limit's unit one of it is: weights and volumes, and ( for a limit in grams )
                // the ingredient's own tin, each or spoon
                $units = Units::comparable($part['unit']);
                if (Units::massSize($part['unit'])) {
                    foreach (($entry['weights'] ?? []) as $weight_unit => $grams) {
                        $units[(string) $weight_unit] = (float) $grams / Units::massSize($part['unit']);
                    }
                }
                $to = [];
                foreach ($units as $unit => $size) {
                    $to[] = "WHEN '" . $unit . "' THEN " . rtrim(rtrim(sprintf('%.6F', $size), '0'), '.');
                }
                $within = "LOWER(%1\$s.unit) IN ('" . implode("','", array_map('strval', array_keys($units))) . "') AND %1\$s.quantity * CASE LOWER(%1\$s.unit) " . implode(' ', $to) . ' END <= ' . rtrim(rtrim(sprintf('%.6F', $part['limit']), '0'), '.');
                $conds[] = $fixable ? ['E', $within] : ['A', $within];
            }
            if (in_array('A', $conds, true)) {
                $always[] = $id;
            } elseif ($conds && !array_filter($conds, 'is_array')) {
                $essential[] = $id;
            } elseif ($conds) {
                $own[$id] = $conds;
            }
        }
        $sql = '';
        if ($always) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM recipe_ingredients av WHERE av.recipe_id = $table.id AND av.ingredient_id IN (" . implode(',', $always) . '))';
        }
        if ($essential) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM recipe_ingredients ae WHERE ae.recipe_id = $table.id AND ae.essential = 1 AND ae.ingredient_id IN (" . implode(',', $essential) . '))';
        }
        $n = 0;
        foreach ($own as $id => $conds) {
            $alias = 'al' . $n++;
            $or = [];
            foreach ($conds as $cond) {
                if ($cond === 'A') { $or[] = '1'; continue; }
                if ($cond === 'E') { $or[] = "$alias.essential = 1"; continue; }
                [$kind, $within] = $cond;
                $or[] = '(NOT (' . sprintf($within, $alias) . ')' . ($kind === 'E' ? " AND $alias.essential = 1" : '') . ')';
            }
            $sql .= " AND NOT EXISTS (SELECT 1 FROM recipe_ingredients $alias WHERE $alias.recipe_id = $table.id AND $alias.ingredient_id = $id AND (" . implode(' OR ', $or) . '))';
        }
        return $sql;
    }

    /**
     * In words: "vegan, gluten free and no garlic", or "anything"
     */
    public static function sentence(array $need): string
    {
        $words = [];
        if ($need['eats'] !== 'everything') {
            $words[] = strtolower(self::LEVELS[$need['eats']]);
        }
        $has = fn(string $flag) => !empty($need[$flag]) || in_array($flag, $need['tags'] ?? [], true);
        foreach (self::FLAGS as $flag => $label) {
            if ($has($flag) && !($flag === 'garlic_free' && $has('allium_free'))) {
                $words[] = $flag === 'low_fodmap' ? 'low FODMAP' : strtolower($label);
            }
        }
        $by_hand = count(array_filter($need['avoid'] ?? [], fn($entry) => isset($entry['parts']['manual'])));
        if ($by_hand) {
            $words[] = 'avoiding ' . $by_hand . ' ' . ($by_hand === 1 ? 'ingredient' : 'ingredients');
        }
        if (!$words) {
            return 'anything';
        }
        $last = array_pop($words);
        return $words ? implode(', ', $words) . ' and ' . $last : $last;
    }

    /**
     * Two needs the same ( used to group meals that share a rule )
     */
    public static function signature(array $need): string
    {
        return $need['eats'] . '|' . implode('', array_map(fn($flag) => (int) !empty($need[$flag]), array_keys(self::FLAGS))) . '|' . md5(json_encode($need['avoid'] ?? []));
    }
}
