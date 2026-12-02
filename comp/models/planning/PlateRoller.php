<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 15:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/PlateRoller.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * The roll for plates: for each person and meal, one of the plates that suit that person. Pure logic ( plain arrays, the random pick comes from the Roller ).
 * A plate is served at most $max times a person's week while there is a choice, never the same one twice running, and favourites are picked more often.
 */
final class PlateRoller
{
    public function __construct(private Roller $roller)
    {
    }

    /**
     * @param      array  $slots    meals to give plates for: [ 'key' => "Y-m-d|slot", 'week' => the week's first day, 'person_id' => int ]
     * @param      array  $options  person id => [ plate id => weight ]: the plates that suit that person
     * @param      array  $fixed    plates already given, counted towards the week: [ 'week', 'person_id', 'plate_id' ]
     * @param      int    $max      most times one plate is served to one person in a week
     * @param      array  $avoid    person id => a plate not to give them first ( the one a re-roll is replacing )
     *
     * @return     array  [ 'key', 'person_id', 'plate_id' ] for each slot that could be given a plate
     */
    public function fill(array $slots, array $options, array $fixed, int $max, array $avoid = []): array
    {
        usort($slots, fn($a, $b) => [$a['key'], $a['person_id']] <=> [$b['key'], $b['person_id']]);

        $served = [];
        foreach ($fixed as $row) {
            $id = $row['week'] . '|' . $row['person_id'] . '|' . $row['plate_id'];
            $served[$id] = ($served[$id] ?? 0) + 1;
        }

        $out = [];
        $last = $avoid;
        foreach ($slots as $slot) {
            $person = (int) $slot['person_id'];
            $weights = $options[$person] ?? [];
            if (!$weights) {
                continue;
            }

            $load = fn(int $plate): int => $served[$slot['week'] . '|' . $person . '|' . $plate] ?? 0;
            $ids = array_keys($weights);
            $pool = array_filter($ids, fn($plate) => $load($plate) < $max);
            if (!$pool) {
                $least = min(array_map($load, $ids));
                $pool = array_filter($ids, fn($plate) => $load($plate) === $least);
            }
            if (count($pool) > 1 && isset($last[$person])) {
                $pool = array_filter($pool, fn($plate) => $plate !== $last[$person]) ?: $pool;
            }

            $pick = $this->roller->weighted(array_values($pool), $weights);
            $served[$slot['week'] . '|' . $person . '|' . $pick] = $load($pick) + 1;
            $last[$person] = $pick;
            $out[] = ['key' => $slot['key'], 'person_id' => $person, 'plate_id' => $pick];
        }

        return $out;
    }
}
