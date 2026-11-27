<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 01:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/MealTimes.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * When each meal is eaten, and so when it is past. Pure: the clock is passed in, never read here.
 * Slots are those of MealPlan::SLOTS ( lunch, dinner ). Times are "HH:MM".
 */
final class MealTimes
{
    /** @param array<string, string> $times slot => "HH:MM" */
    public function __construct(private array $times)
    {
    }

    public function at(string $slot): string
    {
        return substr($this->times[$slot] ?? '00:00', 0, 5);
    }

    /**
     * Has this meal been and gone: an earlier day, or today and its time has come
     */
    public function isPast(string $date, string $slot, \DateTimeInterface $now): bool
    {
        $today = $now->format('Y-m-d');
        if ($date !== $today) {
            return $date < $today;
        }
        return $now->format('H:i') >= $this->at($slot);
    }

    /**
     * The next meal still to come today, or null when both have been
     */
    public function next(\DateTimeInterface $now): ?string
    {
        foreach ($this->times as $slot => $time) {
            if (!$this->isPast($now->format('Y-m-d'), $slot, $now)) {
                return $slot;
            }
        }
        return null;
    }

    /**
     * Is "HH:MM" a real time of day
     */
    public static function valid(string $time): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time);
    }
}
