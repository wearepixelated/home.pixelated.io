<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 04:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Diet.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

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
     * Also: the allium list in Recipe::hasAllium() and dev/SQL/refresh_flags.sql, which say whether a recipe has ANY allium ( the flag ), not whether it can be swapped.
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
        return ['eats' => 'everything'] + array_fill_keys(array_keys(self::FLAGS), 0) + ['avoid' => []];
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
        $need['avoid'] = array_values(array_unique(array_filter(array_map('intval', (array) ($row['avoid'] ?? [])))));
        sort($need['avoid']);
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
            $out['avoid'] = array_values(array_unique([...$out['avoid'], ...($need['avoid'] ?? [])]));
        }
        sort($out['avoid']);
        return self::normalise($out);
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
        return array_column(self::issues($need, $recipe), 'long');
    }

    /**
     * The same, in one or two words each ( "gluten", "alliums", "aubergine" ), for a line on a card
     *
     * @return     string[]
     */
    public static function unmetShort(array $need, array $recipe): array
    {
        return array_column(self::issues($need, $recipe), 'short');
    }

    /**
     * What a recipe fails, each as a long and a short wording ( the one rule behind unmet() and unmetShort() )
     *
     * @return     array  [ [ 'long' => ..., 'short' => ... ], ... ]
     */
    private static function issues(array $need, array $recipe): array
    {
        $out = [];
        if (!in_array($recipe['animal'] ?? 'vegan', self::ACCEPTS[$need['eats']] ?? [], true)) {
            $level = strtolower(self::LEVELS[$need['eats']]);
            $out[] = ['long' => 'Not ' . $level, 'short' => 'not ' . $level];
        }
        foreach (array_keys(self::FLAGS) as $flag) {
            if (!empty($need[$flag]) && empty($recipe[$flag])) {
                $out[] = ['long' => self::PROBLEMS[$flag], 'short' => self::SHORT[$flag]];
            }
        }
        if (!empty($need['avoid'])) {
            // "ingredients" ( id => name ) lets the message say which one; "ingredient_ids" alone says only that there is one
            $names = $recipe['ingredients'] ?? array_fill_keys(array_map('intval', $recipe['ingredient_ids'] ?? []), 'something avoided');
            foreach ($need['avoid'] as $id) {
                if (isset($names[$id])) {
                    $out[] = ['long' => 'Has ' . mb_strtolower($names[$id]), 'short' => mb_strtolower($names[$id])];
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
        if (!empty($need['avoid'])) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM recipe_ingredients av WHERE av.recipe_id = $table.id AND av.ingredient_id IN (" . implode(',', array_map('intval', $need['avoid'])) . '))';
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
        foreach (self::FLAGS as $flag => $label) {
            if (!empty($need[$flag]) && !($flag === 'garlic_free' && !empty($need['allium_free']))) {
                $words[] = $flag === 'low_fodmap' ? 'low FODMAP' : strtolower($label);
            }
        }
        if (!empty($need['avoid'])) {
            $words[] = 'avoiding ' . count($need['avoid']) . ' ' . (count($need['avoid']) === 1 ? 'ingredient' : 'ingredients');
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
        return $need['eats'] . '|' . implode('', array_map(fn($flag) => (int) !empty($need[$flag]), array_keys(self::FLAGS))) . '|' . implode(',', $need['avoid'] ?? []);
    }
}
