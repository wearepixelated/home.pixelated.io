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
    public ?int $shop_id = null;
    public ?int $ingredient_id = null;
    public string $name = '';
    public string $quantity = '0';
    public string $unit = '';
    public string $aisle = 'Other';
    public string $source = 'manual';
    public int $ticked = 0;
    public int $have = 0;

    public static function tableName(): string
    {
        return 'shopping_items';
    }

    public function attributes(): array
    {
        return ['family_id', 'shop_id', 'ingredient_id', 'name', 'quantity', 'unit', 'aisle', 'source', 'ticked', 'have'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * @return     array  one shop's list, to buy first, then ticked, by aisle then name
     */
    public static function forShop(int $family_id, int $shop_id): array
    {
        $statement = self::prepare("SELECT id, ingredient_id, name, quantity, unit, aisle, source, ticked, have FROM shopping_items
                                    WHERE family_id = :family_id AND shop_id = :shop_id ORDER BY have ASC, ticked ASC, aisle ASC, name ASC LIMIT 1000");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':shop_id', $shop_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Replace the rows built from the plan with new ones. A row that comes back with the same ingredient and unit
     * keeps its tick, so a rebuild half way round the shop does not lose what is already in the trolley.
     *
     * @param      int    $family_id  family
     * @param      int    $shop_id    the open shop
     * @param      array  $rows       rows from Shopping::build()
     */
    public static function replacePlanRows(int $family_id, int $shop_id, array $rows): void
    {
        Application::$app->db->transaction(function () use ($family_id, $shop_id, $rows) {
            $ticks = self::prepare("SELECT ingredient_id, unit, ticked, have FROM shopping_items WHERE family_id = :family_id AND shop_id = :shop_id AND source = 'plan' AND (ticked = 1 OR have = 1)");
            $ticks->bindValue(':family_id', $family_id);
            $ticks->bindValue(':shop_id', $shop_id);
            $ticks->execute();
            $kept = [];
            foreach ($ticks->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $kept[$row['ingredient_id'] . '|' . $row['unit']] = $row;
            }

            $delete = self::prepare("DELETE FROM shopping_items WHERE family_id = :family_id AND shop_id = :shop_id AND source = 'plan'");
            $delete->bindValue(':family_id', $family_id);
            $delete->bindValue(':shop_id', $shop_id);
            $delete->execute();

            $insert = self::prepare("INSERT INTO shopping_items (family_id, shop_id, ingredient_id, name, quantity, unit, aisle, source, ticked, have)
                                     VALUES (:family_id, :shop_id, :ingredient_id, :name, :quantity, :unit, :aisle, 'plan', :ticked, :have)");
            foreach ($rows as $row) {
                $insert->bindValue(':family_id', $family_id);
                $insert->bindValue(':shop_id', $shop_id);
                $insert->bindValue(':ingredient_id', $row['ingredient_id']);
                $insert->bindValue(':name', $row['name']);
                $insert->bindValue(':quantity', round($row['quantity'], 3));
                $insert->bindValue(':unit', $row['unit']);
                $insert->bindValue(':aisle', $row['aisle']);
                $was = $kept[$row['ingredient_id'] . '|' . $row['unit']] ?? null;
                $insert->bindValue(':ticked', (int) ($was['ticked'] ?? 0));
                $insert->bindValue(':have', (int) ($was['have'] ?? 0));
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
    public static function clear(int $family_id, int $shop_id, bool $plan_only = false): int
    {
        $statement = self::prepare("DELETE FROM shopping_items WHERE family_id = :family_id AND shop_id = :shop_id AND " . ($plan_only ? "source = 'plan'" : 'ticked = 1'));
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':shop_id', $shop_id);
        $statement->execute();
        return $statement->rowCount();
    }

    /**
     * "I already have this": out of the way for this shop. Pressing it again puts it back to buy.
     */
    public static function toggleHave(int $family_id, int $id): bool
    {
        $statement = self::prepare("UPDATE shopping_items SET have = 1 - have, ticked = 0 WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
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
        $statement = self::prepare("SELECT COUNT(*) AS total, COALESCE(SUM(ticked = 0 AND have = 0), 0) AS left_to_get FROM shopping_items WHERE family_id = :family_id
                                    AND shop_id = (SELECT id FROM shops WHERE family_id = :shop_family AND status = 'open' ORDER BY id DESC LIMIT 1)");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':shop_family', $family_id);
        $statement->execute();
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        return ['total' => (int) $row['total'], 'left' => (int) $row['left_to_get']];
    }
}
