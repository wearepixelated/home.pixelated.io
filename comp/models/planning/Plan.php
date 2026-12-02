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
use homeadmin\models\Diet;
use homeadmin\models\DietNeeds;
use homeadmin\models\Family;
use homeadmin\models\MealPlan;
use homeadmin\models\MealPlate;
use homeadmin\models\Plate;
use homeadmin\models\PlanWeek;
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
     * The first day of the week holding a date ( today when the date is blank or not a date ). A week starts on the family's
     * week_start_day ( 1 Monday .. 7 Sunday ) and runs seven days.
     *
     * @param      int|null  $start_day  1 to 7, or null for the family's
     */
    public static function weekStart(?string $date, ?int $start_day = null): string
    {
        $start_day = min(7, max(1, $start_day ?? (int) Family::current()->week_start_day));
        $time = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date)) ? strtotime($date) : time();
        $back = ((int) date('N', $time) - $start_day + 7) % 7;
        return date('Y-m-d', strtotime("-$back days", $time));
    }

    /**
     * Everything the planner page draws for a date range
     *
     * @return     array  people, dates, plan ( "date|slot" => row ), plates ( "date|slot" => [ person id => [ plate_id, locked ] ] ), plate_list ( plate id => row ), ingredients ( recipe id => [ ingredient id => line ] ), eating ( "date|slot" => [ person id => serving ] ), absences,
     *                    person_needs ( person id => Diet need ), needs ( "date|slot" => the Diet need that meal must suit: everyone eating it, plus the week's extras )
     */
    public static function view(int $family_id, string $from, string $to): array
    {
        $people = Person::forFamily($family_id);
        $absences = Absence::overlapping($family_id, $from, $to);
        $dates = self::dates($from, $to);

        $person_needs = Person::needsOf($people);
        $extras = [];
        $eating = [];
        $needs = [];
        foreach ($dates as $date) {
            $week = self::weekStart($date);
            $extras[$week] ??= DietNeeds::toNeed(PlanWeek::extras($family_id, $week));
            foreach (array_keys(MealPlan::SLOTS) as $slot) {
                $key = $date . '|' . $slot;
                $eating[$key] = Eating::at($people, $absences, $date, $slot);
                $needs[$key] = Diet::combine($extras[$week], ...array_map(fn($id) => $person_needs[$id], array_keys($eating[$key])));
            }
        }

        $plan = MealPlan::between($family_id, $from, $to);
        // what is in each planned recipe ( ingredient id => its line: name, quantity, unit, essential ), so a meal can be checked against the ingredients people avoid, by amount
        $ingredients = [];
        foreach (Recipe::linesFor(array_filter(array_column($plan, 'recipe_id'))) as $recipe_id => $lines) {
            $ingredients[$recipe_id] = array_column($lines, null, 'ingredient_id');
        }

        // who has which plate, only when somebody is given plates ( one query fewer for a family without )
        $plates = [];
        $plate_list = [];
        if (array_filter($people, fn($person) => $person['plates'])) {
            $plates = MealPlate::between($family_id, $from, $to);
            $plate_list = array_column(Plate::forFamily($family_id), null, 'id');
        }

        return [
            'people' => $people,
            'dates' => $dates,
            'plan' => $plan,
            'plates' => $plates,
            'plate_list' => $plate_list,
            'ingredients' => $ingredients,
            'eating' => $eating,
            'absences' => $absences,
            'person_needs' => $person_needs,
            'needs' => $needs,
        ];
    }

    /**
     * Roll: fill every empty, unlocked slot in a range. With $redo the unlocked meals are cleared first, so the
     * whole range is dealt again and only locked meals stay. Never touches today or earlier.
     *
     * Each meal is rolled for who is eating it ( their needs together, plus the week's extras ), so a dinner without Holly can
     * be gluten free-less, and a week marked "also low FODMAP" is low FODMAP throughout.
     *
     * @param      string|null  $only_slot  fill just lunch or dinner ( the re-roll of one slot )
     *
     * @return     array  [ slots filled, slots left empty because no recipe suited them, plates given ]
     */
    public static function roll(int $family_id, string $from, string $to, bool $redo, ?string $only_slot = null): array
    {
        // never today or earlier, whatever range was asked for
        $from = max($from, self::firstRollableDate());
        if ($to < $from) {
            return [0, 0, 0];
        }

        if ($redo) {
            MealPlan::clearRange($family_id, $from, $to);
        }

        $view = self::view($family_id, $from, $to);
        // the slots to fill, grouped by what they must suit ( one pool of recipes per group )
        $groups = [];
        foreach ($view['dates'] as $date) {
            foreach (array_keys(MealPlan::SLOTS) as $slot) {
                $key = $date . '|' . $slot;
                if (($only_slot === null || $only_slot === $slot) && empty($view['plan'][$key]['recipe_id'])) {
                    $groups[Diet::signature($view['needs'][$key])]['need'] = $view['needs'][$key];
                    $groups[Diet::signature($view['needs'][$key])]['slots'][] = ['date' => $date, 'slot' => $slot];
                }
            }
        }

        $gap = max(0, (int) (Family::current()->repeat_gap ?? 7));
        // meals already planned in the range, and those either side of it, all count towards the gap ( and so do the ones this roll places )
        $around = MealPlan::recipesBetween($family_id, date('Y-m-d', strtotime("$from -$gap days")), date('Y-m-d', strtotime("$to +$gap days")));

        $filled = 0;
        $wanted = 0;
        foreach ($groups as $group) {
            $wanted += count($group['slots']);
            $pool = Recipe::rollable($family_id, $group['need']);
            if (!$pool) {
                continue;
            }
            $recipes = array_column($pool, 'meal', 'id');
            $weights = array_map(fn($row) => $row['favourite'] ? Roller::FAVOURITE_WEIGHT : 1, array_column($pool, null, 'id'));
            foreach ((new Roller())->fill($group['slots'], $around, $recipes, $gap, $weights) as $key => $recipe_id) {
                [$date, $slot] = explode('|', $key);
                MealPlan::place($family_id, $date, $slot, $recipe_id, false);
                $around[] = ['date' => $date, 'recipe_id' => $recipe_id];
                $filled++;
            }
        }

        // then a plate for each person who is given plates, for the meals that now exist ( a re-roll of one meal leaves the plates it has )
        return [$filled, $wanted - $filled, self::plate($family_id, $from, $to, $only_slot)];
    }

    /**
     * Give plates: for each person who is given plates and is eating a planned meal that has none, one that suits them.
     * A plate someone already has ( chosen by hand, or rolled earlier ) is left alone: take it off first to deal another.
     *
     * @param      string|null  $only_slot    just lunch or dinner
     * @param      int|null     $only_person  just this person
     * @param      array        $avoid        person id => a plate not to give them first
     *
     * @return     int  plates given
     */
    public static function plate(int $family_id, string $from, string $to, ?string $only_slot = null, ?int $only_person = null, array $avoid = []): int
    {
        $view = self::view($family_id, $from, $to);
        $people = array_filter($view['people'], fn($person) => $person['plates'] && ($only_person === null || (int) $person['id'] === $only_person));
        if (!$people || !$view['plate_list']) {
            return 0;
        }

        $slots = [];
        foreach ($view['plan'] as $key => $row) {
            if ($only_slot !== null && $row['slot'] !== $only_slot) {
                continue;
            }
            foreach ($people as $person) {
                $pid = (int) $person['id'];
                if (isset($view['eating'][$key][$pid]) && !array_key_exists($pid, $view['plates'][$key] ?? [])) {
                    $slots[] = ['key' => $key, 'week' => self::weekStart($row['plan_date']), 'person_id' => $pid];
                }
            }
        }
        if (!$slots) {
            return 0;
        }

        $lines = Plate::linesFor(array_keys($view['plate_list']));
        $options = [];
        foreach ($people as $person) {
            $options[(int) $person['id']] = array_map(fn($plate) => $plate['favourite'] ? Roller::FAVOURITE_WEIGHT : 1,
                                                      self::suitable($view['plate_list'], $lines, $person, $view['person_needs'][(int) $person['id']]));
        }

        // plates already given this week count, so a plate is spread out ( the whole weeks the range touches )
        $given = [];
        $weeks_from = self::weekStart($from);
        foreach (MealPlate::between($family_id, $weeks_from, date('Y-m-d', strtotime(self::weekStart($to) . ' +6 days'))) as $key => $by_person) {
            foreach ($by_person as $pid => $row) {
                if ($row['plate_id'] !== null) {
                    $given[] = ['week' => self::weekStart(explode('|', $key)[0]), 'person_id' => $pid, 'plate_id' => $row['plate_id']];
                }
            }
        }

        $max = max(1, (int) (Family::current()->plate_max_per_week ?? 2));
        $count = 0;
        foreach ((new PlateRoller(new Roller()))->fill($slots, $options, $given, $max, $avoid) as $pick) {
            $count += (int) MealPlate::give($family_id, (int) $view['plan'][$pick['key']]['id'], $pick['person_id'], $pick['plate_id'], false);
        }
        return $count;
    }

    /**
     * The plates that suit a person: in the roll, for their kind of person, at their eating level, and without anything they avoid.
     * Plates carry no gluten, garlic or FODMAP flags ( they are not recipes ): what keeps one safe is the person's avoid list, which already says it by ingredient.
     * Also used by the plate picker, so what it offers is what the roll could give.
     *
     * @param      array  $plate_list  plate id => row ( audience, animal, active ... ), from Plate::forFamily()
     * @param      array  $lines       plate id => [ ingredient id => line ], from Plate::linesFor()
     * @param      array  $person      a row from Person::forFamily()
     * @param      array  $need        the person's Diet need
     *
     * @return     array  plate id => row, favourites first as in $plate_list
     */
    public static function suitable(array $plate_list, array $lines, array $person, array $need): array
    {
        $unchecked = array_fill_keys(array_keys(Diet::FLAGS), 1);
        return array_filter($plate_list, fn($plate) => $plate['active']
            && in_array($plate['audience'], [$person['kind'], 'any'], true)
            && Diet::meets($need, ['animal' => $plate['animal'], 'ingredients' => $lines[(int) $plate['id']] ?? []] + $unchecked));
    }

    /**
     * Choose a plate by hand: it is kept through the next roll. Makes the meal's row first when there is none yet ( a meal nothing has been chosen for ).
     * A null plate means the person shares the family meal.
     */
    public static function setPlate(int $family_id, string $date, string $slot, int $person_id, ?int $plate_id): bool
    {
        $row = MealPlan::between($family_id, $date, $date)[$date . '|' . $slot] ?? null;
        if (!$row) {
            // place() would blank a recipe, so it only runs when there is no row at all
            MealPlan::place($family_id, $date, $slot, null, false);
            $row = MealPlan::between($family_id, $date, $date)[$date . '|' . $slot] ?? null;
        }
        return $row ? MealPlate::give($family_id, (int) $row['id'], $person_id, $plate_id, true) : false;
    }

    /**
     * Deal one person's plate for one meal again, never the same plate it had
     *
     * @return     int  plates given ( 0 or 1 )
     */
    public static function rerollPlate(int $family_id, string $date, string $slot, int $person_id): int
    {
        $row = MealPlan::between($family_id, $date, $date)[$date . '|' . $slot] ?? null;
        if (!$row) {
            return 0;
        }
        $had = MealPlate::between($family_id, $date, $date)[$date . '|' . $slot][$person_id]['plate_id'] ?? null;
        MealPlate::remove($family_id, (int) $row['id'], $person_id);
        return self::plate($family_id, $date, $date, $slot, $person_id, $had === null ? [] : [$person_id => $had]);
    }

    /**
     * A fingerprint of what a shopping list for a range depends on: each planned meal's recipe and how many portions are eaten.
     * Equal fingerprints mean the list still matches the plan.
     *
     * @param      array  $view  the result of view() for the range
     */
    public static function signatureOf(array $view): string
    {
        $parts = [];
        foreach ($view['plan'] as $key => $row) {
            if (!empty($row['recipe_id'])) {
                $parts[] = $key . '=' . (int) $row['recipe_id'] . '*' . array_sum($view['eating'][$key] ?? []);
            }
        }
        sort($parts);
        return md5(implode(';', $parts));
    }

    public static function signature(int $family_id, string $from, string $to): string
    {
        return self::signatureOf(self::view($family_id, $from, $to));
    }

    /**
     * Build a shop's list for a range from the plan, scaled by who is eating each meal. A meal that has already been eaten
     * ( an earlier day, or today once its time has come ) adds nothing.
     *
     * @return     array  [ things on the list from the plan, meals counted, the plan's signature ]
     */
    public static function buildShopping(int $family_id, int $shop_id, string $from, string $to, MealTimes $times, \DateTimeInterface $now): array
    {
        $view = self::view($family_id, $from, $to);

        $meals = [];
        foreach ($view['plan'] as $key => $row) {
            if (empty($row['recipe_id']) || $times->isPast($row['plan_date'], $row['slot'], $now)) {
                continue;
            }
            $meals[] = ['recipe_id' => (int) $row['recipe_id'], 'factor' => array_sum($view['eating'][$key] ?? [])];
        }

        $rows = Shopping::build($meals, Recipe::linesFor(array_column($meals, 'recipe_id')));
        ShoppingItem::replacePlanRows($family_id, $shop_id, $rows);

        return [count($rows), count($meals), self::signatureOf($view)];
    }
}
