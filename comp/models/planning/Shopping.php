<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Shopping.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * Add the plan up into a shopping list.
 */
final class Shopping
{
    /**
     * @param      array  $meals  planned meals: [ 'recipe_id' => int, 'factor' => adult portions eating ]
     * @param      array  $lines  recipe id => rows [ ingredient_id, name, aisle, staple, quantity ( per adult ), unit ]
     *
     * @return     array  rows [ ingredient_id, name, aisle, quantity, unit ], by aisle then name. Staples are left out
     *                    and a meal nobody is eating ( factor 0 ) adds nothing.
     */
    public static function build(array $meals, array $lines): array
    {
        $sum = [];
        foreach ($meals as $meal) {
            if ($meal['factor'] <= 0) {
                continue;
            }
            foreach ($lines[(int) $meal['recipe_id']] ?? [] as $line) {
                if ($line['staple']) {
                    continue;
                }
                [$quantity, $unit] = Units::normalise((float) $line['quantity'] * $meal['factor'], $line['unit']);
                $key = $line['ingredient_id'] . '|' . $unit;
                $sum[$key] ??= ['ingredient_id' => (int) $line['ingredient_id'], 'name' => $line['name'], 'aisle' => $line['aisle'], 'quantity' => 0.0, 'unit' => $unit];
                $sum[$key]['quantity'] += $quantity;
            }
        }

        $rows = array_values($sum);
        usort($rows, fn($a, $b) => [$a['aisle'], $a['name'], $a['unit']] <=> [$b['aisle'], $b['name'], $b['unit']]);

        return $rows;
    }
}
