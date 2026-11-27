<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 21:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Plan.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

use homeadmin\models\Absence;
use homeadmin\models\Family;
use homeadmin\models\MealPlan;
use homeadmin\models\Person;
use homeadmin\models\Recipe;
use homeadmin\models\ShoppingItem;

/**
 * The planner's use cases: the week to show, the roll, and the shopping list built from the plan.
 * The maths lives in Eating, Roller and Shopping, this only fetches what they need and stores what they return.
 */
final class Plan
{
    /** The longest range one roll or one shopping list covers, so a typo in a date can not fill years */
    public const MAX_DAYS = 31;

    /**
     * Every date from $from to $to inclusive
     *
     * @return     string[]  Y-m-d, at most MAX_DAYS
     */
    public static function dates(string $from, string $to): array
    {
        $dates = [];
        for ($day = strtotime($from); $day <= strtotime($to) && count($dates) < self::MAX_DAYS; $day = strtotime('+1 day', $day)) {
            $dates[] = date('Y-m-d', $day);
        }
        return $dates;
    }

    /**
     * The first day a roll may touch: tomorrow. Today and earlier days are never rolled ( the meal is being eaten or has been ).
     * Choosing a meal by hand is still allowed.
     */
    public static function firstRollableDate(?\DateTimeInterface $now = null): string
    {
        return (\DateTimeImmutable::createFromInterface($now ?? new \DateTimeImmutable('now')))->modify('+1 day')->format('Y-m-d');
    }

    /**
     * Monday of the week holding a date ( today when the date is blank or not a date )
     */
    public static function monday(?string $date): string
    {
        $time = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date)) ? strtotime($date) : time();
        return date('Y-m-d', strtotime('monday this week', $time));
    }

    /**
     * Everything the planner page draws for a date range
     *
     * @return     array  people, dates, plan ( "date|slot" => row ), eating ( "date|slot" => [ person id => serving ] ), absences
     */
    public static function view(int $family_id, string $from, string $to): array
    {
        $people = Person::forFamily($family_id);
        $absences = Absence::overlapping($family_id, $from, $to);
        $dates = self::dates($from, $to);

        $eating = [];
        foreach ($dates as $date) {
            foreach (array_keys(MealPlan::SLOTS) as $slot) {
                $eating[$date . '|' . $slot] = Eating::at($people, $absences, $date, $slot);
            }
        }

        return [
            'people' => $people,
            'dates' => $dates,
            'plan' => MealPlan::between($family_id, $from, $to),
            'eating' => $eating,
            'absences' => $absences,
        ];
    }

    /**
     * Roll: fill every empty, unlocked slot in a range. With $redo the unlocked meals are cleared first, so the
     * whole range is dealt again and only locked meals stay.
     *
     * @param      string|null  $only_slot  fill just lunch or dinner ( the re-roll of one slot )
     * @param      string[]     $needs      only recipes meeting all of these ( DietNeeds ), none for every recipe
     *
     * @return     int  slots filled
     */
    public static function roll(int $family_id, string $from, string $to, bool $redo, ?string $only_slot = null, array $needs = []): int
    {
        // never today or earlier, whatever range was asked for
        $from = max($from, self::firstRollableDate());
        if ($to < $from) {
            return 0;
        }

        $gap = max(0, (int) (Family::current()->repeat_gap ?? 7));
        $pool = Recipe::rollable($family_id, $needs);
        $recipes = array_column($pool, 'meal', 'id');
        $weights = array_map(fn($row) => $row['favourite'] ? Roller::FAVOURITE_WEIGHT : 1, array_column($pool, null, 'id'));
        if (!$recipes) {
            return 0;
        }

        if ($redo) {
            MealPlan::clearRange($family_id, $from, $to);
        }

        $plan = MealPlan::between($family_id, $from, $to);
        $slots = [];
        foreach (self::dates($from, $to) as $date) {
            foreach (array_keys(MealPlan::SLOTS) as $slot) {
                if (($only_slot === null || $only_slot === $slot) && empty($plan[$date . '|' . $slot]['recipe_id'])) {
                    $slots[] = ['date' => $date, 'slot' => $slot];
                }
            }
        }

        // meals already planned in the range, and those either side of it, all count towards the gap
        $around = MealPlan::recipesBetween(
            $family_id,
            date('Y-m-d', strtotime("$from -$gap days")),
            date('Y-m-d', strtotime("$to +$gap days"))
        );

        $filled = (new Roller())->fill($slots, $around, $recipes, $gap, $weights);
        foreach ($filled as $key => $recipe_id) {
            [$date, $slot] = explode('|', $key);
            MealPlan::place($family_id, $date, $slot, $recipe_id, false);
        }

        return count($filled);
    }

    /**
     * Build the shopping list for a range from the plan, scaled by who is eating each meal
     *
     * @return     int  rows on the list from the plan
     */
    public static function buildShopping(int $family_id, string $from, string $to): int
    {
        $view = self::view($family_id, $from, $to);

        $meals = [];
        foreach ($view['plan'] as $key => $row) {
            if (!empty($row['recipe_id'])) {
                $meals[] = ['recipe_id' => (int) $row['recipe_id'], 'factor' => array_sum($view['eating'][$key] ?? [])];
            }
        }

        $rows = Shopping::build($meals, Recipe::linesFor(array_column($meals, 'recipe_id')));
        ShoppingItem::replacePlanRows($family_id, $rows);

        return count($rows);
    }
}
