<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Ingredient.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\DbModel;

/**
 * An ingredient, named once per family. The aisle groups the shopping list, a staple is never put on it.
 */
class Ingredient extends DbModel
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
     * Find an ingredient by name ( the unique key is case insensitive ) or make it
     *
     * @return     int  its id
     */
    public static function findOrCreate(int $family_id, string $name): int
    {
        $name = mb_substr(trim(preg_replace('/\s+/', ' ', $name)), 0, 100);

        $statement = self::prepare("SELECT id FROM ingredients WHERE family_id = :family_id AND name = :name");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':name', $name);
        $statement->execute();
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
        $statement = self::prepare("SELECT id, name, aisle, staple, whole FROM ingredients WHERE family_id = :family_id ORDER BY aisle ASC, name ASC LIMIT 1000");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Set the aisle and staple flag of one ingredient
     */
    public static function classify(int $family_id, int $id, string $aisle, bool $staple, bool $whole): bool
    {
        $aisle = in_array($aisle, self::AISLES, true) ? $aisle : 'Other';
        $statement = self::prepare("UPDATE ingredients SET aisle = :aisle, staple = :staple, whole = :whole WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':aisle', $aisle);
        $statement->bindValue(':staple', (int) $staple);
        $statement->bindValue(':whole', (int) $whole);
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    /**
     * Mark an ingredient as one the household always has ( a staple: never put on a list ), or not
     */
    public static function setStaple(int $family_id, int $id, bool $staple): bool
    {
        $statement = self::prepare("UPDATE ingredients SET staple = :staple WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':staple', (int) $staple);
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }
}
