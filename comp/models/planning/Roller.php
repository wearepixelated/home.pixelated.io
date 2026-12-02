<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Roller.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * The roll: fill empty meal slots with recipes at random, keeping the same recipe at least $gap days apart.
 * Locked slots, and slots already holding a recipe you want to keep, are never touched.
 * A recipe can carry a weight ( a favourite is picked more often ): the gap still applies, so a favourite
 * turns up as often as the gap allows but never two days running.
 */
final class Roller
{
    /** How much more likely a favourite is to be picked than an ordinary recipe */
    public const FAVOURITE_WEIGHT = 3;

    /** @var callable(int): int  a random int from 0 to max, injectable so a test can be repeatable */
    private $rand;

    public function __construct(?callable $rand = null)
    {
        $this->rand = $rand ?? fn(int $max): int => random_int(0, $max);
    }

    /**
     * @param      array  $slots    slots to fill, in any order: [ 'date' => Y-m-d, 'slot' => lunch|dinner ]
     * @param      array  $fixed    slots that stay and count towards the gap: [ 'date', 'recipe_id' ], those outside the range too
     * @param      array  $recipes  recipe id => meal ( lunch | dinner | both )
     * @param      int    $gap      days to keep the same recipe apart
     * @param      array  $weights  recipe id => weight ( whole number, default 1 )
     *
     * @return     array  "Y-m-d|slot" => recipe id, only for slots that could be filled
     */
    public function fill(array $slots, array $fixed, array $recipes, int $gap, array $weights = []): array
    {
        usort($slots, fn($a, $b) => [$a['date'], $a['slot']] <=> [$b['date'], $b['slot']]);

        // recipe id => timestamps it is already used on
        $used = [];
        foreach ($fixed as $row) {
            $used[(int) $row['recipe_id']][] = strtotime($row['date']);
        }

        $out = [];
        foreach ($slots as $slot) {
            $pool = array_keys(array_filter($recipes, fn($meal) => $meal === 'both' || $meal === $slot['slot']));
            if (!$pool) {
                continue;
            }

            $day = strtotime($slot['date']);
            // how many days to the nearest use of each recipe ( no use at all is as far as can be )
            $nearest = [];
            foreach ($pool as $id) {
                $nearest[$id] = PHP_INT_MAX;
                foreach ($used[$id] ?? [] as $when) {
                    $nearest[$id] = min($nearest[$id], (int) round(abs($when - $day) / 86400));
                }
            }

            // far enough apart if we can, else the ones furthest from their last use
            $ok = array_keys(array_filter($nearest, fn($days) => $days >= $gap));
            if (!$ok) {
                $best = max($nearest);
                $ok = array_keys(array_filter($nearest, fn($days) => $days === $best));
            }

            $pick = $this->weighted($ok, $weights);
            $out[$slot['date'] . '|' . $slot['slot']] = $pick;
            $used[$pick][] = $day;
        }

        return $out;
    }

    /**
     * One of the candidates, chosen at random with each one's weight
     *
     * @param      int[]  $candidates  ids ( recipes, or plates for PlateRoller )
     * @param      array  $weights     id => weight
     */
    public function weighted(array $candidates, array $weights): int
    {
        $total = 0;
        foreach ($candidates as $id) {
            $total += max(1, (int) ($weights[$id] ?? 1));
        }

        $point = ($this->rand)($total - 1);
        foreach ($candidates as $id) {
            $point -= max(1, (int) ($weights[$id] ?? 1));
            if ($point < 0) {
                return $id;
            }
        }
        return end($candidates);
    }
}
