<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-01 23:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/RecipeAdapter.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

use homeadmin\models\Diet;

/**
 * A recipe's ingredient lines as they are cooked for the people eating: a line someone avoids is swapped for something else, or left out,
 * or ( when nothing can cure it ) marked as a problem. Pure logic: no database, the need and the fixes are passed in.
 * The judging is Diet::judge(), the same rule the planner's cards use. The method text is not rewritten: the notes sit beside it.
 */
final class RecipeAdapter
{
    /**
     * @param      array  $lines  rows with ingredient_id, name, quantity, unit, essential
     * @param      array  $need   what the meal must suit ( Diet::combine of the people eating )
     * @param      array  $fixes  ingredient id => flag => [ kind, swap_name, ratio, swap_unit, note ] ( Ingredient::fixesFor )
     *
     * @return     array  the same rows, each with action ( keep, skip, swap, block ), name, quantity and unit as cooked, was ( the original name when swapped ) and notes
     */
    public static function adapt(array $lines, array $need, array $fixes): array
    {
        $out = [];
        foreach ($lines as $line) {
            $row = $line + ['action' => 'keep', 'was' => null, 'notes' => []];
            $verdict = Diet::judge($need, (int) $line['ingredient_id'], $line);
            if ($verdict) {
                $row = $verdict['fixable'] ? self::fixed($row, $verdict['broken'], $fixes[(int) $line['ingredient_id']] ?? []) : ['action' => 'block'] + $row;
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Apply the fixes for what a line breaks. Leaving it out cures everything, so a skip wins and only its notes are shown; otherwise the first swap that names
     * a replacement is used, with the notes of the swaps.
     */
    private static function fixed(array $row, array $broken, array $fixes): array
    {
        $chosen = array_values(array_filter(array_map(fn($flag) => $fixes[$flag] ?? null, $broken)));
        $skips = array_values(array_filter($chosen, fn($fix) => $fix['kind'] === 'skip'));
        if ($skips) {
            $row['action'] = 'skip';
            $row['notes'] = array_values(array_unique(array_filter(array_column($skips, 'note'))));
            return $row;
        }
        $row['action'] = 'swap';
        $row['notes'] = array_values(array_unique(array_filter(array_column($chosen, 'note'))));
        foreach ($chosen as $fix) {
            if ($fix['swap_name']) {
                $row['was'] = $row['name'];
                $row['name'] = $fix['swap_name'];
                $row['quantity'] = (float) $row['quantity'] * $fix['ratio'];
                $row['unit'] = $fix['swap_unit'] ?: $row['unit'];
                break;
            }
        }
        return $row;
    }
}
