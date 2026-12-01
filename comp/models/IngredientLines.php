<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/IngredientLines.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\DbModel;

/**
 * Saving a list of ingredient lines ( name, amount, unit and one extra column ) for something that owns them: a recipe ( recipe_ingredients, extra: essential )
 * or a plate ( plate_parts, extra: role ). The one place that merges repeats, creates new ingredients and replaces the lines, so the two do not each keep a copy.
 */
class IngredientLines
{
    /**
     * Replace the lines of one owner with what a form sent. A blank name is skipped, an ingredient named twice with the same unit is added up, with
     * different units it is refused.
     *
     * @param      string  $table     the line table ( recipe_ingredients, plate_parts )
     * @param      string  $owner     its owner column ( recipe_id, plate_id )
     * @param      string  $extra     its extra column ( essential, role )
     * @param      array   $rows      rows of [ name, quantity, unit, <extra> ]
     * @param      mixed   $default   the extra value when a row has none
     *
     * @return     array  error messages, empty when saved
     */
    public static function save(string $table, string $owner, int $owner_id, int $family_id, string $extra, mixed $default, array $rows): array
    {
        $errors = [];
        $lines = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $quantity = max(0.0, (float) ($row['quantity'] ?? 0));
            $unit = substr(trim((string) ($row['unit'] ?? '')), 0, 12);
            $value = $row[$extra] ?? $default;
            $key = mb_strtolower($name);

            if (!isset($lines[$key])) {
                $lines[$key] = ['name' => $name, 'quantity' => $quantity, 'unit' => $unit, 'extra' => $value];
            } elseif ($lines[$key]['unit'] === $unit) {
                $lines[$key]['quantity'] += $quantity;
                $lines[$key]['extra'] = is_int($value) ? max((int) $lines[$key]['extra'], $value) : $lines[$key]['extra'];
            } else {
                $errors[] = $name . ' is listed twice with different units';
            }
        }

        if ($errors) {
            return $errors;
        }

        // the table and column names are constants of the two callers, never input
        Application::$app->db->transaction(function () use ($table, $owner, $owner_id, $family_id, $extra, $lines) {
            $delete = DbModel::prepare("DELETE FROM $table WHERE $owner = :owner_id");
            $delete->bindValue(':owner_id', $owner_id);
            $delete->execute();

            $insert = DbModel::prepare("INSERT INTO $table ($owner, ingredient_id, quantity, unit, $extra)
                                        VALUES (:owner_id, :ingredient_id, :quantity, :unit, :extra)
                                        ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), unit = VALUES(unit), $extra = VALUES($extra)");
            foreach ($lines as $line) {
                $insert->bindValue(':owner_id', $owner_id);
                $insert->bindValue(':ingredient_id', Ingredient::findOrCreate($family_id, $line['name']));
                $insert->bindValue(':quantity', $line['quantity']);
                $insert->bindValue(':unit', $line['unit']);
                $insert->bindValue(':extra', $line['extra']);
                $insert->execute();
            }
        });

        return [];
    }
}
