<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/DietPicker.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;
use homeadmin\models\planning\Units;

/**
 * What the person page's ingredient selector shows and changes: for one person, every ingredient with one of three states.
 *   avoid  any amount counts: avoided for gluten, garlic, alliums or by hand, or for FODMAP with no limit at all
 *   some   only an amount over a limit counts ( their own limit, else the ingredient's ): avoided for FODMAP, which depends on the amount
 *   ok     not on their list
 * It is the same person_avoids rows the diet buttons write ( DietPresets ) and Person::need() reads, seen the way a person thinks of them.
 */
final class DietPicker extends FamilyModel
{
    public static function tableName(): string
    {
        return 'person_avoids';
    }

    public function attributes(): array
    {
        return [];
    }

    public function assigners(): array
    {
        return [];
    }

    /**
     * Every ingredient the family has, in its group: flagged or not, because a person may avoid one for an allergy or a dislike whatever its FODMAP.
     *
     * @return     array  group => rows ( id, name, fodmap, fodmap_limit, fodmap_unit, gluten, allium, recipes, state, quantity, unit, default, can_some ), in GROUPS order, groups with nothing left out
     */
    public static function rows(int $family_id, int $person_id): array
    {
        $statement = self::query($family_id, "SELECT i.id, i.name, i.gluten, i.fodmap, i.fodmap_limit, i.fodmap_unit, i.allium, i.flag_status,
                                                     pa.reasons, pa.max_quantity, pa.max_unit,
                                                     (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.ingredient_id = i.id) AS recipes
                                              FROM ingredients i LEFT JOIN person_avoids pa ON pa.ingredient_id = i.id AND pa.person_id = :person_id
                                              WHERE {family:i} ORDER BY i.name ASC LIMIT 1000", ['person_id' => $person_id]);
        $out = array_fill_keys(IngredientGroups::GROUPS, []);
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[IngredientGroups::of($row)][] = self::shape($row);
        }
        return array_filter($out, fn($rows) => $rows !== []);
    }

    /**
     * One ingredient row, with the state it is in for this person
     */
    private static function shape(array $row): array
    {
        $reasons = array_filter(explode(',', (string) ($row['reasons'] ?? '')));
        $hard = (bool) array_intersect($reasons, ['manual', 'gluten', 'garlic', 'allium']);
        $own = $row['max_quantity'] !== null;
        [$quantity, $unit] = $own ? [$row['max_quantity'], $row['max_unit']] : [$row['fodmap_limit'], $row['fodmap_unit']];
        $state = !$reasons ? 'ok' : ($hard ? 'avoid' : ($quantity !== null ? 'some' : 'avoid'));
        $row['state'] = $state;
        $row['quantity'] = $quantity !== null ? (float) $quantity : null;
        $row['unit'] = (string) ($unit ?? '');
        $row['own'] = $own;
        $row['reasons_list'] = implode(',', $reasons);
        $row['default'] = $row['fodmap_limit'] !== null ? (float) $row['fodmap_limit'] : null;
        // "some" is about an amount, and only FODMAP has an amount that matters
        $row['can_some'] = $row['fodmap'] !== 'low';
        return $row;
    }

    /**
     * Put one ingredient in a state for a person. Both must be this family's ( checked here, not trusted from the form ).
     *
     * @param      string      $state     avoid, some or ok
     * @param      float|null  $quantity  for some: their own limit per serving, null to use the ingredient's
     *
     * @return     bool  false when it was not allowed ( not found, or some on an ingredient with no FODMAP )
     */
    public static function set(int $family_id, int $person_id, int $ingredient_id, string $state, ?float $quantity = null, string $unit = ''): bool
    {
        $ingredient = self::query($family_id, "SELECT i.id, i.fodmap FROM ingredients i WHERE {family:i} AND i.id = :id", ['id' => $ingredient_id])->fetch(\PDO::FETCH_ASSOC);
        $person = self::query($family_id, "SELECT people.id FROM people WHERE {family:people} AND people.id = :id", ['id' => $person_id])->fetch(\PDO::FETCH_COLUMN);
        if (!$ingredient || !$person) {
            return false;
        }
        if ($state === 'ok') {
            self::query($family_id, "DELETE pa FROM person_avoids pa JOIN people ON people.id = pa.person_id WHERE pa.person_id = :person_id AND pa.ingredient_id = :ingredient_id AND {family:people}",
                        ['person_id' => $person_id, 'ingredient_id' => $ingredient_id]);
            return true;
        }
        if ($state === 'avoid') {
            self::query($family_id, "INSERT INTO person_avoids (person_id, ingredient_id, reasons)
                                     SELECT people.id, i.id, 'manual' FROM people JOIN ingredients i ON i.family_id = people.family_id
                                     WHERE people.id = :person_id AND i.id = :ingredient_id AND {family:people}
                                     ON DUPLICATE KEY UPDATE reasons = reasons | VALUES(reasons), max_quantity = NULL, max_unit = ''", ['person_id' => $person_id, 'ingredient_id' => $ingredient_id]);
            return true;
        }
        if ($state === 'some' && $ingredient['fodmap'] !== 'low') {
            // an amount only matters for FODMAP: the other reasons ( which count at any amount ) are given up, and only the FODMAP one stays
            $unit = in_array($unit, Units::CHOICES, true) ? $unit : '';
            $quantity = $quantity !== null && $quantity > 0 ? min(100000.0, $quantity) : null;
            self::query($family_id, "INSERT INTO person_avoids (person_id, ingredient_id, reasons, max_quantity, max_unit)
                                     SELECT people.id, i.id, :reason, :quantity, :unit FROM people JOIN ingredients i ON i.family_id = people.family_id
                                     WHERE people.id = :person_id AND i.id = :ingredient_id AND {family:people}
                                     ON DUPLICATE KEY UPDATE reasons = VALUES(reasons), max_quantity = VALUES(max_quantity), max_unit = VALUES(max_unit)",
                        ['person_id' => $person_id, 'ingredient_id' => $ingredient_id, 'reason' => $ingredient['fodmap'] === 'high' ? 'fodmap' : 'fodmap_mod',
                         'quantity' => $quantity, 'unit' => $quantity === null ? '' : $unit]);
            return true;
        }
        return false;
    }

    /**
     * Put one ingredient back exactly as it was ( the reasons, and their own amount ): what Undo sends. No reasons means it was not on the list.
     *
     * @param      string[]  $reasons  from DietPresets::REASONS
     */
    public static function restore(int $family_id, int $person_id, int $ingredient_id, array $reasons, ?float $quantity, string $unit): bool
    {
        $reasons = array_values(array_intersect(DietPresets::REASONS, $reasons));
        if (!$reasons) {
            return self::set($family_id, $person_id, $ingredient_id, 'ok');
        }
        $unit = in_array($unit, Units::CHOICES, true) ? $unit : '';
        $quantity = $quantity !== null && $quantity > 0 ? min(100000.0, $quantity) : null;
        return (bool) self::query($family_id, "INSERT INTO person_avoids (person_id, ingredient_id, reasons, max_quantity, max_unit)
                                               SELECT people.id, i.id, :reasons, :quantity, :unit FROM people JOIN ingredients i ON i.family_id = people.family_id
                                               WHERE people.id = :person_id AND i.id = :ingredient_id AND {family:people}
                                               ON DUPLICATE KEY UPDATE reasons = VALUES(reasons), max_quantity = VALUES(max_quantity), max_unit = VALUES(max_unit)",
                                  ['reasons' => implode(',', $reasons), 'quantity' => $quantity, 'unit' => $quantity === null ? '' : $unit, 'person_id' => $person_id, 'ingredient_id' => $ingredient_id]);
    }

    /**
     * Avoid, or allow, every ingredient in a group in one go
     *
     * @return     int  ingredients changed
     */
    public static function setGroup(int $family_id, int $person_id, string $group, string $state): int
    {
        if (!in_array($group, IngredientGroups::GROUPS, true) || !in_array($state, ['avoid', 'ok'], true)) {
            return 0;
        }
        $n = 0;
        foreach (self::rows($family_id, $person_id)[$group] ?? [] as $row) {
            $n += (int) self::set($family_id, $person_id, (int) $row['id'], $state);
        }
        return $n;
    }
}
