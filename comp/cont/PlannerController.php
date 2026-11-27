<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/PlannerController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\MealPlan;
use homeadmin\models\planning\Plan;
use homeadmin\models\Recipe;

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
        $from = Plan::monday($this->text('week', 10));
        $to = date('Y-m-d', strtotime("$from +6 days"));

        return $this->render('planner/planner', Plan::view($this->family(), $from, $to) + [
            'from' => $from,
            'to' => $to,
            'previous' => date('Y-m-d', strtotime("$from -7 days")),
            'next' => date('Y-m-d', strtotime("$from +7 days")),
            'recipes' => Recipe::find($this->family()),
            'today' => date('Y-m-d'),
        ]);
    }

    public function roll(): string
    {
        $this->guard();
        $from = Plan::monday($this->text('week', 10));
        $weeks = max(1, min(self::MAX_WEEKS, $this->int('weeks')));
        $to = date('Y-m-d', strtotime("$from +" . (7 * $weeks - 1) . ' days'));

        if (!Recipe::rollable($this->family(), $this->diet())) {
            return $this->go('/planner?week=' . $from, null, 'No recipes match that diet yet, the roll has nothing to choose from');
        }

        $filled = Plan::roll($this->family(), $from, $to, $this->text('mode', 4) === 'redo', null, $this->diet());
        return $this->go('/planner?week=' . $from, 'Rolled ' . $filled . ' meal' . ($filled === 1 ? '' : 's'));
    }

    /**
     * The diet the roll is limited to ( blank or vegan is every recipe, as they are all vegan )
     */
    private function diet(): ?string
    {
        $diet = $this->text('diet', 20);
        return isset(Recipe::FILTERS[$diet]) ? $diet : null;
    }

    public function reroll(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        $week = Plan::monday($date);

        if ($date && isset(MealPlan::SLOTS[$slot])) {
            $plan = MealPlan::between($this->family(), $date, $date)[$date . '|' . $slot] ?? null;
            if (empty($plan['locked'])) {
                MealPlan::place($this->family(), $date, $slot, null, false);
                Plan::roll($this->family(), $date, $date, false, $slot, $this->diet());
            }
        }
        return $this->go('/planner?week=' . $week);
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
        return $this->go('/planner?week=' . Plan::monday($date));
    }

    public function lock(): string
    {
        $this->guard();
        $date = $this->date('date');
        $slot = $this->text('slot', 6);

        if ($date && isset(MealPlan::SLOTS[$slot])) {
            MealPlan::toggleLock($this->family(), $date, $slot);
        }
        return $this->go('/planner?week=' . Plan::monday($date));
    }

    public function clear(): string
    {
        $this->guard();
        $from = Plan::monday($this->text('week', 10));
        MealPlan::clearRange($this->family(), $from, date('Y-m-d', strtotime("$from +6 days")));
        return $this->go('/planner?week=' . $from, 'Cleared the unlocked meals');
    }
}
