<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/ShoppingItem.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\DbModel;

class ShoppingItem extends DbModel
{
    public int $id = 0;
    public int $family_id = 0;
    public ?int $ingredient_id = null;
    public string $name = '';
    public string $quantity = '0';
    public string $unit = '';
    public string $aisle = 'Other';
    public string $source = 'manual';
    public int $ticked = 0;

    public static function tableName(): string
    {
        return 'shopping_items';
    }

    public function attributes(): array
    {
        return ['family_id', 'ingredient_id', 'name', 'quantity', 'unit', 'aisle', 'source', 'ticked'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * @return     array  the whole list, to buy first, then ticked, by aisle then name
     */
    public static function forFamily(int $family_id): array
    {
        $statement = self::prepare("SELECT id, name, quantity, unit, aisle, source, ticked FROM shopping_items
                                    WHERE family_id = :family_id ORDER BY ticked ASC, aisle ASC, name ASC LIMIT 1000");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Replace the rows built from the plan with new ones. A row that comes back with the same ingredient and unit
     * keeps its tick, so a rebuild half way round the shop does not lose what is already in the trolley.
     *
     * @param      int    $family_id  family
     * @param      array  $rows       rows from Shopping::build()
     */
    public static function replacePlanRows(int $family_id, array $rows): void
    {
        Application::$app->db->transaction(function () use ($family_id, $rows) {
            $ticks = self::prepare("SELECT ingredient_id, unit FROM shopping_items WHERE family_id = :family_id AND source = 'plan' AND ticked = 1");
            $ticks->bindValue(':family_id', $family_id);
            $ticks->execute();
            $kept = [];
            foreach ($ticks->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $kept[$row['ingredient_id'] . '|' . $row['unit']] = true;
            }

            $delete = self::prepare("DELETE FROM shopping_items WHERE family_id = :family_id AND source = 'plan'");
            $delete->bindValue(':family_id', $family_id);
            $delete->execute();

            $insert = self::prepare("INSERT INTO shopping_items (family_id, ingredient_id, name, quantity, unit, aisle, source, ticked)
                                     VALUES (:family_id, :ingredient_id, :name, :quantity, :unit, :aisle, 'plan', :ticked)");
            foreach ($rows as $row) {
                $insert->bindValue(':family_id', $family_id);
                $insert->bindValue(':ingredient_id', $row['ingredient_id']);
                $insert->bindValue(':name', $row['name']);
                $insert->bindValue(':quantity', round($row['quantity'], 3));
                $insert->bindValue(':unit', $row['unit']);
                $insert->bindValue(':aisle', $row['aisle']);
                $insert->bindValue(':ticked', (int) isset($kept[$row['ingredient_id'] . '|' . $row['unit']]));
                $insert->execute();
            }
        });
    }

    public static function toggleTick(int $family_id, int $id): bool
    {
        $statement = self::prepare("UPDATE shopping_items SET ticked = 1 - ticked WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    /**
     * Remove the ticked rows, or every row built from the plan when $plan_only
     *
     * @return     int  rows removed
     */
    public static function clear(int $family_id, bool $plan_only = false): int
    {
        $statement = self::prepare("DELETE FROM shopping_items WHERE family_id = :family_id AND " . ($plan_only ? "source = 'plan'" : 'ticked = 1'));
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->rowCount();
    }

    public static function remove(int $family_id, int $id): bool
    {
        $statement = self::prepare("DELETE FROM shopping_items WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    /**
     * How many things are on the list and how many are still to get, for the dashboard
     *
     * @return     array  [ total, left ]
     */
    public static function counts(int $family_id): array
    {
        $statement = self::prepare("SELECT COUNT(*) AS total, COALESCE(SUM(ticked = 0), 0) AS left_to_get FROM shopping_items WHERE family_id = :family_id");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return ['total' => (int) $row['total'], 'left' => (int) $row['left_to_get']];
    }
}
