<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Person.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\models\planning\Units;

use homeadmin\core\db\FamilyModel;
use homeadmin\core\Input;

/**
 * Someone who eats. Not a login: the child has none.
 */
class Person extends FamilyModel
{
    public const HUES = ['rose' => 'Rose', 'teal' => 'Teal', 'sun' => 'Sun', 'sage' => 'Sage', 'plum' => 'Plum'];
    public const KINDS = ['adult' => 'Adult', 'child' => 'Child'];

    public int $id = 0;
    public int $family_id = 0;
    public ?int $user_id = null;
    public string $name = '';
    public string $kind = 'adult';
    public string $serving = '1.00';
    public string $hue = 'sage';
    public ?string $photo = null;
    public string $eats = 'vegan';
    public int $need_gluten_free = 0;
    public int $need_garlic_free = 0;
    public int $need_allium_free = 0;
    public int $need_low_fodmap = 0;
    public int $active = 1;
    public int $plates = 0;   // is given plates ( Plate ) instead of the family recipe by default

    public static function tableName(): string
    {
        return 'people';
    }

    public function attributes(): array
    {
        return ['family_id', 'user_id', 'name', 'kind', 'serving', 'hue', 'photo', 'eats', 'need_gluten_free', 'need_garlic_free', 'need_allium_free', 'need_low_fodmap', 'active', 'plates'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['name' => 'Name', 'kind' => 'Adult or child', 'serving' => 'Serving', 'hue' => 'Colour'];
    }

    public function rules()
    {
        return [
            'name' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 60]],
        ];
    }

    /**
     * Portion is a share of one adult: sensible bounds, and a default from the kind when blank
     */
    /**
     * Fill this person from a submitted form ( not the family ), then tidy it
     *
     * @param      array  $input  the form, as $_POST
     */
    public function fromForm(array $input): void
    {
        $this->name = Input::text($input, 'name', 60);
        $this->kind = Input::text($input, 'kind', 5);
        $this->serving = Input::text($input, 'serving', 5);
        $this->hue = Input::text($input, 'hue', 5);
        $this->eats = isset(Diet::LEVELS[Input::text($input, 'eats', 12)]) ? Input::text($input, 'eats', 12) : 'vegan';
        // the diet switches that used to be here are the diet buttons now ( DietPresets ): they put ingredients in the avoid list, and people.need_* is no longer read from the form
        $this->active = (int) isset($input['active']);
        $this->plates = (int) isset($input['plates']);
        $this->normalise();
    }

    public function normalise(): void
    {
        $serving = (float) $this->serving;
        if ($serving <= 0) {
            $serving = $this->kind === 'child' ? 0.5 : 1.0;
        }
        // (rounded to a quarter below)
        // a serving goes in quarters ( 0.25, 0.5, 0.75, 1 ... ) up to 3 adults' worth
        $this->serving = number_format(max(0.25, min(3.0, round($serving * 4) / 4)), 2, '.', '');
        if (!isset(Diet::LEVELS[$this->eats])) {
            $this->eats = 'vegan';
        }
        if (!isset(self::HUES[$this->hue])) {
            $this->hue = 'sage';
        }
        if (!isset(self::KINDS[$this->kind])) {
            $this->kind = 'adult';
        }
    }

    /**
     * @return     array  rows ( id, name, kind, serving, hue, photo, active ) for the family, active ones only unless $all
     */
    public static function forFamily(int $family_id, bool $all = false): array
    {
        $statement = self::query($family_id, "SELECT id, user_id, name, kind, serving, hue, photo, eats, need_gluten_free, need_garlic_free, need_allium_free, need_low_fodmap, active, plates FROM people
                                    WHERE {family}" . ($all ? '' : ' AND active = 1') . "
                                    ORDER BY kind ASC, id ASC LIMIT 50");
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Set or clear a person's picture ( a file name from PersonPhoto::store(), or null )
     */
    public static function setPhoto(int $family_id, int $id, ?string $file): bool
    {
        return (bool) self::query($family_id, "UPDATE people SET photo = :photo WHERE id = :id AND {family}", ['photo' => $file, 'id' => $id]);
    }

    /**
     * Each person's avoided ingredients with why, any allowance, and which diets have a fix for them ( what Diet needs to tell a block from a swap )
     *
     * @return     array  person id => [ ingredient id => row ( name, reasons, max_quantity, max_unit, fodmap_limit, fodmap_unit, fixes, weights ) ]
     */
    public static function avoidRowsFor(array $person_ids): array
    {
        $person_ids = array_values(array_map('intval', $person_ids));
        if (!$person_ids) {
            return [];
        }
        $statement = self::prepare("SELECT pa.person_id, pa.ingredient_id, i.name, pa.reasons, pa.max_quantity, pa.max_unit, i.fodmap_limit, i.fodmap_unit,
                                           (SELECT GROUP_CONCAT(f.flag) FROM ingredient_fixes f WHERE f.ingredient_id = i.id) AS fixes,
                                           (SELECT GROUP_CONCAT(CONCAT(w.unit, '=', w.grams) SEPARATOR ';') FROM ingredient_weights w WHERE w.ingredient_id = i.id) AS weights
                                    FROM person_avoids pa JOIN ingredients i ON i.id = pa.ingredient_id
                                    WHERE pa.person_id IN (" . implode(',', $person_ids) . ") ORDER BY i.name LIMIT 5000");
        $statement->execute();
        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['person_id']][(int) $row['ingredient_id']] = $row;
        }
        return $out;
    }

    /**
     * The Diet need of each of these people, avoided ingredients included
     *
     * @param      array  $people  rows from forFamily()
     *
     * @return     array  person id => need
     */
    public static function needsOf(array $people): array
    {
        $avoids = self::avoidRowsFor(array_column($people, 'id'));
        $out = [];
        foreach ($people as $person) {
            $out[(int) $person['id']] = self::need($person, $avoids[(int) $person['id']] ?? []);
        }
        return $out;
    }

    /**
     * What this person needs from a meal, as a Diet need ( with the ingredients they avoid )
     *
     * Each avoided ingredient becomes an entry ( Diet::avoidEntry ): at any amount when a non-FODMAP button or the person picked it, otherwise by amount. The allowance is what
     * the person eats in one serving, the recipe's amounts are for an adult, so the limit is divided by the person's serving ( a child at half a serving may have twice as much on the line ).
     *
     * @param      array  $row    a row from forFamily()
     * @param      array  $avoid  rows from avoidRowsFor() ( ingredient id => row )
     */
    public static function need(array $row, array $avoid = []): array
    {
        $serving = max(0.05, (float) ($row['serving'] ?? 1));
        $entries = [];
        $tags = [];
        foreach ($avoid as $id => $r) {
            $parts = [];
            [$quantity, $unit] = $r['max_quantity'] !== null ? [$r['max_quantity'], $r['max_unit']] : [$r['fodmap_limit'], $r['fodmap_unit']];
            foreach (array_filter(explode(',', (string) $r['reasons'])) as $reason) {
                if ($reason === 'manual') {
                    $parts['manual'] = ['dose' => false, 'limit' => null, 'unit' => ''];
                    continue;
                }
                $flag = DietPresets::FIX_FLAG[$reason];
                $dose = in_array($reason, ['fodmap', 'fodmap_mod'], true);
                $parts[$flag] = ['dose' => $dose, 'limit' => $dose && $quantity !== null ? (float) $quantity / $serving : null, 'unit' => $dose && $quantity !== null ? (string) $unit : ''];
                foreach (DietPresets::PRESETS as $p) {
                    if ($p['reason'] === $reason) {
                        $tags[] = $p['flag'];
                    }
                }
            }
            $weights = [];
            foreach (array_filter(explode(';', (string) ($r['weights'] ?? ''))) as $pair) {
                [$weight_unit, $grams] = array_pad(explode('=', $pair, 2), 2, '0');
                $weights[$weight_unit] = (float) $grams;
            }
            $entries[(int) $id] = Diet::avoidEntry($parts, array_filter(explode(',', (string) ($r['fixes'] ?? ''))), $weights);
        }
        return Diet::make([
            'eats' => $row['eats'] ?? 'vegan',
            'gluten_free' => $row['need_gluten_free'] ?? 0,
            'garlic_free' => $row['need_garlic_free'] ?? 0,
            'allium_free' => $row['need_allium_free'] ?? 0,
            'low_fodmap' => $row['need_low_fodmap'] ?? 0,
            'avoid' => $entries,
            'tags' => $tags,
        ]);
    }
}
