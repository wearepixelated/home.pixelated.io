<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Ingredient.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;
use homeadmin\models\planning\Units;

/**
 * An ingredient, named once per family. The aisle groups the shopping list, a staple is never put on it.
 */
class Ingredient extends FamilyModel
{
    /** The FODMAP level of an ingredient ABOVE its fodmap_limit. Also: ingredients.fodmap in setup_db.sql, ingredient_flags.json. */
    public const FODMAP = ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'];

    /** Which allium an ingredient is ( no garlic selects garlic only, no alliums selects all three ). Also: ingredients.allium in setup_db.sql. */
    public const ALLIUM = ['none' => 'None', 'garlic' => 'Garlic', 'onion' => 'Onion', 'other' => 'Other allium'];

    /** How far its diet facts can be trusted. Also: ingredients.flag_status in setup_db.sql. */
    public const STATUS = ['draft' => 'Draft', 'unsure' => 'Needs checking', 'sourced' => 'Sourced', 'checked' => 'Checked'];

    public const AISLES = ['Fruit & veg', 'Chilled', 'Tins & dry', 'Grains & pasta', 'Bakery', 'Frozen', 'Spices & oils', 'Drinks', 'Household', 'Other'];

    public int $id = 0;
    public int $family_id = 0;
    public string $name = '';
    public string $aisle = 'Other';
    public int $staple = 0;
    public int $whole = 0;
    public int $gluten = 0;
    public string $fodmap = 'low';
    public ?float $fodmap_limit = null;
    public string $fodmap_unit = '';
    public string $allium = 'none';
    public string $flag_status = 'draft';
    public ?string $flag_note = null;

    public static function tableName(): string
    {
        return 'ingredients';
    }

    public function attributes(): array
    {
        return ['family_id', 'name', 'aisle', 'staple', 'whole', 'gluten', 'fodmap', 'fodmap_limit', 'fodmap_unit', 'allium', 'flag_status', 'flag_note'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * Find an ingredient by name ( the unique key is case insensitive ), or by one of its other names ( ingredient_aliases ), or make it
     *
     * @return     int  its id
     */
    public static function findOrCreate(int $family_id, string $name): int
    {
        $name = mb_substr(trim(preg_replace('/\s+/', ' ', $name)), 0, 100);

        $statement = self::query($family_id, "SELECT id FROM ingredients WHERE {family} AND name = :name", ['name' => $name]);
        if ($id = $statement->fetch(\PDO::FETCH_COLUMN)) {
            return (int) $id;
        }

        $statement = self::query($family_id, "SELECT ingredient_id FROM ingredient_aliases WHERE {family:ingredient_aliases} AND alias = :alias", ['alias' => mb_strtolower($name)]);
        if ($id = $statement->fetch(\PDO::FETCH_COLUMN)) {
            return (int) $id;
        }

        $ingredient = new self();
        $ingredient->family_id = $family_id;
        $ingredient->name = $name;
        $ingredient->flag_status = 'unsure';   // nobody has said what is in it yet: a recipe label made from it is a guess until it is checked on /ingredients/diet
        return $ingredient->create();
    }

    /**
     * @return     array  rows ( id, name, aisle, staple ) for the family, by aisle then name
     */
    public static function forFamily(int $family_id): array
    {
        $statement = self::query($family_id, "SELECT id, name, aisle, staple, whole FROM ingredients WHERE {family} ORDER BY aisle ASC, name ASC LIMIT 1000");
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * How these ingredients can be swapped or left out, by diet
     *
     * @param      int[]  $ids  ingredient ids
     *
     * @return     array  ingredient id => flag => [ kind, swap_name ( or null ), ratio, swap_unit ( or null ), note ( or null ) ]
     */
    public static function fixesFor(int $family_id, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $statement = self::query($family_id, "SELECT f.ingredient_id, f.flag, f.kind, s.name AS swap_name, f.ratio, f.swap_unit, f.note
                                              FROM ingredient_fixes f JOIN ingredients ON ingredients.id = f.ingredient_id LEFT JOIN ingredients s ON s.id = f.swap_ingredient_id
                                              WHERE {family} AND f.ingredient_id IN (" . implode(',', $ids) . ") LIMIT 2000");
        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['ingredient_id']][$row['flag']] = ['kind' => $row['kind'], 'swap_name' => $row['swap_name'], 'ratio' => (float) $row['ratio'], 'swap_unit' => $row['swap_unit'], 'note' => $row['note']];
        }
        return $out;
    }

    /**
     * Every ingredient with its diet facts and how many recipes use it, for the diet page
     *
     * @return     array  rows ( id, name, gluten, fodmap, fodmap_limit, fodmap_unit, allium, flag_status, flag_note, recipes ), by name
     */
    public static function dietRows(int $family_id): array
    {
        return self::query($family_id, "SELECT id, name, gluten, fodmap, fodmap_limit, fodmap_unit, allium, flag_status, flag_note,
                                               (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.ingredient_id = ingredients.id) AS recipes
                                        FROM ingredients WHERE {family} ORDER BY name ASC LIMIT 1000")->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Set the diet facts of one ingredient. Anything that is not a real choice becomes the safe default.
     *
     * @param      string  $limit  the amount per adult portion up to which it is low FODMAP, blank for none
     */
    public static function setDiet(int $family_id, int $id, bool $gluten, string $fodmap, string $limit, string $unit, string $allium, string $status): bool
    {
        $limit = str_replace(',', '.', trim($limit));
        $limit = is_numeric($limit) && (float) $limit > 0 ? min(100000.0, (float) $limit) : null;
        $unit = in_array($unit, Units::CHOICES, true) ? $unit : '';
        return (bool) self::query($family_id, "UPDATE ingredients SET gluten = :gluten, fodmap = :fodmap, fodmap_limit = :limit, fodmap_unit = :unit, allium = :allium, flag_status = :status
                                               WHERE id = :id AND {family}",
                                  ['gluten' => (int) $gluten, 'fodmap' => isset(self::FODMAP[$fodmap]) ? $fodmap : 'low', 'limit' => $limit, 'unit' => $limit === null ? '' : $unit,
                                   'allium' => isset(self::ALLIUM[$allium]) ? $allium : 'none', 'status' => isset(self::STATUS[$status]) ? $status : 'draft', 'id' => $id]);
    }

    /**
     * Set the aisle and staple flag of one ingredient
     */
    public static function classify(int $family_id, int $id, string $aisle, bool $staple, bool $whole): bool
    {
        $aisle = in_array($aisle, self::AISLES, true) ? $aisle : 'Other';
        return (bool) self::query($family_id, "UPDATE ingredients SET aisle = :aisle, staple = :staple, whole = :whole WHERE id = :id AND {family}",
                                  ['aisle' => $aisle, 'staple' => (int) $staple, 'whole' => (int) $whole, 'id' => $id]);
    }

    /**
     * Mark an ingredient as one the household always has ( a staple: never put on a list ), or not
     */
    public static function setStaple(int $family_id, int $id, bool $staple): bool
    {
        return (bool) self::query($family_id, "UPDATE ingredients SET staple = :staple WHERE id = :id AND {family}", ['staple' => (int) $staple, 'id' => $id]);
    }
}
