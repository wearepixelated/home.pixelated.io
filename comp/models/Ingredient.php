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

/**
 * An ingredient, named once per family. The aisle groups the shopping list, a staple is never put on it.
 */
class Ingredient extends FamilyModel
{
    public const AISLES = ['Fruit & veg', 'Chilled', 'Tins & dry', 'Grains & pasta', 'Bakery', 'Frozen', 'Spices & oils', 'Drinks', 'Household', 'Other'];

    public int $id = 0;
    public int $family_id = 0;
    public string $name = '';
    public string $aisle = 'Other';
    public int $staple = 0;

    public static function tableName(): string
    {
        return 'ingredients';
    }

    public function attributes(): array
    {
        return ['family_id', 'name', 'aisle', 'staple'];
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
