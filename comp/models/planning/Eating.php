<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Eating.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * Who is eating a meal: everyone active, less anyone with an absence covering that date and slot.
 */
final class Eating
{
    /**
     * @param      array   $people    rows with id, serving
     * @param      array   $absences  rows with person_id, start_date, end_date, slot ( both | lunch | dinner )
     * @param      string  $date      Y-m-d
     * @param      string  $slot      lunch | dinner
     *
     * @return     array   person id => serving, for those eating
     */
    public static function at(array $people, array $absences, string $date, string $slot): array
    {
        $away = [];
        foreach ($absences as $absence) {
            if ($date >= $absence['start_date'] && $date <= $absence['end_date'] && in_array($absence['slot'], ['both', $slot], true)) {
                $away[(int) $absence['person_id']] = true;
            }
        }

        $eating = [];
        foreach ($people as $person) {
            if (!isset($away[(int) $person['id']])) {
                $eating[(int) $person['id']] = (float) $person['serving'];
            }
        }

        return $eating;
    }

    /**
     * @return     float  adult portions to cook, the sum of the portions of those eating
     */
    public static function factor(array $people, array $absences, string $date, string $slot): float
    {
        return array_sum(self::at($people, $absences, $date, $slot));
    }
}
