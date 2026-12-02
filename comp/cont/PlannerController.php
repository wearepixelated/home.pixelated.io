<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/PlannerController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Application;
use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\DietNeeds;
use homeadmin\models\Family;
use homeadmin\models\PlanWeek;
use homeadmin\models\MealPlan;
use homeadmin\models\Person;
use homeadmin\models\Plate;
use homeadmin\models\planning\Plan;
use homeadmin\models\Recipe;
use homeadmin\models\Shop;

/**
 * The meal plan: a week at a time, two meals a day. Roll fills the empty slots, you can set or clear any slot,
 * and lock a meal so the next roll leaves it alone.
 */
class PlannerController extends HomeController
{
    /** Longest a single roll runs, in weeks ( Plan::MAX_DAYS is 31 ) */
    private const MAX_WEEKS = 4;

    public function index(): string
    {
        $from = Plan::weekStart($this->text('week', 10));
        $to = date('Y-m-d', strtotime("$from +6 days"));

        $view = Plan::view($this->family(), $from, $to);
        $extras = PlanWeek::extras($this->family(), $from);
        // what the whole table needs this week ( everyone, plus the extras ): the roll's headline. A meal without someone needs less.
        $week_need = Diet::combine(DietNeeds::toNeed($extras), ...array_values($view['person_needs']));

        return $this->render('planner/planner', $view + [
            'from' => $from,
            'to' => $to,
            'previous' => date('Y-m-d', strtotime("$from -7 days")),
            'next' => date('Y-m-d', strtotime("$from +7 days")),
            'recipes' => Recipe::find($this->family()),
            'today' => date('Y-m-d'),
            'times' => \homeadmin\models\Family::current()->mealTimes(),
            'now' => new \DateTimeImmutable('now'),
            'first_rollable' => Plan::firstRollableDate(),
            'extras' => $extras,
            'shop_stale' => $this->shopStale($from, $to),
            'week_need' => $week_need,
        ]);
    }

    /**
     * Is the open shop's list for days in this week out of date ( the plan changed after it was built )
     */
    private function shopStale(string $from, string $to): bool
    {
        $shop = Shop::current($this->family());
        return $shop->date_from && $shop->date_to && $shop->date_from <= $to && $shop->date_to >= $from && $shop->isStale();
    }

    public function roll(): string
    {
        $this->guard();
        $from = Plan::weekStart($this->text('week', 10));
        $weeks = max(1, min(self::MAX_WEEKS, $this->int('weeks')));
        $to = date('Y-m-d', strtotime("$from +" . (7 * $weeks - 1) . ' days'));

        $first = Plan::firstRollableDate();
        if ($to < $first) {
            return $this->go('/planner?week=' . $from, null, 'Those days have gone. Today and earlier are never rolled, pick a later week.');
        }

        [$filled, $unmatched, $plated] = Plan::roll($this->family(), $from, $to, $this->text('mode', 4) !== 'fill');   // the default deals the unlocked meals again, so rolling twice gives a new set; locked meals stay
        $left_alone = $from < $first ? ' Today and earlier days are left alone.' : '';
        $none = $unmatched ? ' ' . $unmatched . ' ' . ($unmatched === 1 ? 'meal has' : 'meals have') . ' no recipe that suits everyone eating it: switch an extra off above the week, or pick one by hand.' : '';
        return $this->go('/planner?week=' . $from, 'Rolled ' . $filled . ' meal' . ($filled === 1 ? '' : 's') . ($plated ? ' and ' . $plated . ' plate' . ($plated === 1 ? '' : 's') : '') . '.' . $left_alone . $none, $unmatched && !$filled ? 'Nothing to roll: no recipe suits everyone eating those meals.' : null);
    }

    public function reroll(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        $week = Plan::weekStart($date);

        if ($date && $date < Plan::firstRollableDate()) {
            return $this->go('/planner?week=' . $week, null, 'Today and earlier days are never rolled. Tap the meal to choose one by hand.');
        }
        if ($date && isset(MealPlan::SLOTS[$slot])) {
            $plan = MealPlan::between($this->family(), $date, $date)[$date . '|' . $slot] ?? null;
            if (empty($plan['locked'])) {
                MealPlan::place($this->family(), $date, $slot, null, false);
                Plan::roll($this->family(), $date, $date, false, $slot);
            }
        }
        return $this->go('/planner?week=' . $week);
    }

    /**
     * Choose a plate for one person at one meal ( like change(), a page and with ?partial=1 a sheet ): the plates that suit them, one tap to pick
     */
    public function plate(): string
    {
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        $person = array_column(Person::forFamily($this->family()), null, 'id')[$this->int('person_id')] ?? null;
        if (!$date || !isset(MealPlan::SLOTS[$slot]) || !$person || !$person['plates']) {
            return $this->go('/planner');
        }

        $view = Plan::view($this->family(), $date, $date);
        if ($this->text('partial', 1) === '1') {
            $this->setLayout('partial');
        }
        return $this->render('planner/plate', [
            'date' => $date,
            'slot' => $slot,
            'person' => $person,
            'current' => $view['plates'][$date . '|' . $slot][(int) $person['id']]['plate_id'] ?? null,
            'plates' => Plan::suitable($view['plate_list'], Plate::linesFor(array_keys($view['plate_list'])), $person, $view['person_needs'][(int) $person['id']]),
        ]);
    }

    /**
     * Set a person's plate for a meal by hand ( kept through the next roll ), or leave it to the roll with no plate_id
     */
    public function plateSet(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        if ($date && isset(MealPlan::SLOTS[$slot]) && $this->int('person_id')) {
            Plan::setPlate($this->family(), $date, $slot, $this->int('person_id'), $this->int('plate_id') ?: null);
        }
        return $this->go('/planner?week=' . Plan::weekStart($date) . '#day-' . $date);
    }

    public function plateReroll(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        if ($date && $date < Plan::firstRollableDate()) {
            return $this->go('/planner?week=' . Plan::weekStart($date), null, 'Today and earlier days are never rolled. Tap the plate to choose one by hand.');
        }
        if ($date && isset(MealPlan::SLOTS[$slot]) && $this->int('person_id')) {
            Plan::rerollPlate($this->family(), $date, $slot, $this->int('person_id'));
        }
        return $this->go('/planner?week=' . Plan::weekStart($date) . '#day-' . $date);
    }

    public function set(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        $recipe = $this->int('recipe_id') ?: null;

        if ($date && isset(MealPlan::SLOTS[$slot])) {
            // a meal you choose yourself is kept through the next roll
            MealPlan::place($this->family(), $date, $slot, $recipe, $recipe !== null);
        }
        return $this->go('/planner?week=' . Plan::weekStart($date));
    }

    /**
     * Switch one diet need on or off for a week, or put the week back to the household's
     */
    public function needsAction(): string
    {
        $this->guard();
        $week = Plan::weekStart($this->text('week', 10));
        if ($this->text('reset', 1) === '1') {
            PlanWeek::reset($this->family(), $week);
        } else {
            PlanWeek::toggle($this->family(), $week, $this->text('toggle', 20));
        }
        return $this->go('/planner?week=' . $week);
    }

    public function lock(): string
    {
        $this->guard();
        $date = $this->date('date');

        if ($date) {
            $locked = MealPlan::toggleDayLock($this->family(), $date);
            return $this->go('/planner?week=' . Plan::weekStart($date) . '#day-' . $date, $locked ? Ui::nice($date) . ' is locked. Roll leaves it alone.' : Ui::nice($date) . ' is unlocked.');
        }
        return $this->go('/planner');
    }

    /**
     * Choose a meal for one slot: the recipes that suit it, searchable, one tap to pick. Works as a page and, with
     * ?partial=1, as just the list ( for a sheet ).
     */
    public function change(): string
    {
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        if (!$date || !isset(MealPlan::SLOTS[$slot])) {
            return $this->go('/planner');
        }

        $term = $this->text('q', 60);
        // the picker starts with what that meal must suit ( who is eating it and the week's extras ); the chips change it
        $meal_need = Plan::view($this->family(), $date, $date)['needs'][$date . '|' . $slot];
        $default = DietNeeds::fromNeed($meal_need);
        $needs = $this->needs('needs', $default);
        $need = DietNeeds::toNeed($needs);
        if ($needs === $default) {
            $need['avoid'] = $meal_need['avoid'];   // an avoided ingredient is not a chip: it stays while the chips are the meal's own
        }
        $current = MealPlan::between($this->family(), $date, $date)[$date . '|' . $slot] ?? null;

        $params = [
            'date' => $date,
            'slot' => $slot,
            'term' => $term,
            'needs' => $needs,
            'current' => $current,
            'recipes' => array_slice(Recipe::find($this->family(), $term, $need, false, $slot), 0, 60),
        ];
        if ($this->text('partial', 1) === '1') {
            $this->setLayout('partial');
        }
        return $this->render('planner/change', $params);
    }

    /**
     * Reset the week: take out every unlocked meal from tomorrow on. Nothing asks first ( a locked day stays, and it can be undone ): the toast has an Undo.
     */
    public function clear(): string
    {
        $this->guard();
        $from = Plan::weekStart($this->text('week', 10));
        // clearing is a roll's cousin: it leaves today and earlier alone too
        $start = max($from, Plan::firstRollableDate());
        $end = date('Y-m-d', strtotime("$from +6 days"));
        $gone = MealPlan::unlockedIn($this->family(), $start, $end);
        if (!$gone) {
            return $this->go('/planner?week=' . $from, 'Nothing to reset: no unlocked meals from tomorrow on.');
        }

        MealPlan::clearRange($this->family(), $start, $end);
        $session = Application::$app->session;
        $session->set('plan_undo', ['week' => $from, 'rows' => $gone]);
        $session->setFlash('undo', '/planner/undo');   // the toast shows an Undo button for it ( layouts/main.layout.php )
        return $this->go('/planner?week=' . $from, 'Reset the week: took out ' . count($gone) . ' meal' . (count($gone) === 1 ? '' : 's') . '. Locked days stay.');
    }

    /**
     * Put back what the last reset took out ( only into slots that are still empty )
     */
    public function undo(): string
    {
        $this->guard();
        $session = Application::$app->session;
        $undo = $session->get('plan_undo');
        $session->remove('plan_undo');
        if (!is_array($undo) || empty($undo['rows'])) {
            return $this->go('/planner', null, 'There is nothing to undo.');
        }
        $back = MealPlan::putBack($this->family(), $undo['rows']);
        $days = array_column($undo['rows'], 'plan_date');
        Plan::plate($this->family(), min($days), max($days));   // the plates went with the meals: deal them again
        return $this->go('/planner?week=' . Plan::weekStart((string) ($undo['week'] ?? '')), 'Put back ' . $back . ' meal' . ($back === 1 ? '' : 's') . '.');
    }
}
