<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 06:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Away.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * Switching ONE meal of one person between "here" and "away", when absences are stored as date ranges. Pure ( no database ):
 * it says which stored ranges to delete and which to add, the caller does it.
 */
final class Away
{
    /**
     * @param      array   $absences  this person's rows that touch the date: id, start_date, end_date, slot ( both | lunch | dinner ), note
     * @param      string  $date      Y-m-d
     * @param      string  $slot      lunch | dinner
     *
     * @return     array  [ 'delete' => ids, 'insert' => rows of start_date, end_date, slot, note ]
     */
    public static function toggle(array $absences, string $date, string $slot): array
    {
        $covering = array_values(array_filter($absences, fn($a) => $date >= $a['start_date'] && $date <= $a['end_date'] && in_array($a['slot'], ['both', $slot], true)));

        // here: now away for just that meal
        if (!$covering) {
            return ['delete' => [], 'insert' => [['start_date' => $date, 'end_date' => $date, 'slot' => $slot, 'note' => '']]];
        }

        // away: take that one meal out of each range that covers it, and keep the rest of the range as it was
        $other = $slot === 'lunch' ? 'dinner' : 'lunch';
        $out = ['delete' => [], 'insert' => []];
        foreach ($covering as $a) {
            $out['delete'][] = (int) $a['id'];
            $before = date('Y-m-d', strtotime("$date -1 day"));
            $after = date('Y-m-d', strtotime("$date +1 day"));
            if ($a['start_date'] <= $before) {
                $out['insert'][] = ['start_date' => $a['start_date'], 'end_date' => $before, 'slot' => $a['slot'], 'note' => $a['note']];
            }
            if ($a['end_date'] >= $after) {
                $out['insert'][] = ['start_date' => $after, 'end_date' => $a['end_date'], 'slot' => $a['slot'], 'note' => $a['note']];
            }
            if ($a['slot'] === 'both') {
                $out['insert'][] = ['start_date' => $date, 'end_date' => $date, 'slot' => $other, 'note' => $a['note']];
            }
        }
        return $out;
    }
}
