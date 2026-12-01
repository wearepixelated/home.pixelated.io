<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/AbsencesController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Absence;
use homeadmin\models\MealPlan;
use homeadmin\models\planning\Plan;
use homeadmin\models\Person;

/**
 * Someone not eating for a while: a fast, a trip. Any signed in user can set these, so an adult dropping out
 * for a fast takes effect on the planner and the shopping list straight away.
 */
class AbsencesController extends HomeController
{
    /** Days shown in the grid: one week */
    private const DAYS = 7;

    public function index(): string
    {
        $today = date('Y-m-d');
        $from = Plan::weekStart($this->text('week', 10));
        $to = date('Y-m-d', strtotime("$from +" . (self::DAYS - 1) . ' days'));
        $view = Plan::view($this->family(), $from, $to);

        return $this->render('absences/absences', [
            'people' => $view['people'],
            'dates' => $view['dates'],
            'eating' => $view['eating'],
            'absences' => Absence::upcoming($this->family()),
            'today' => $today,
            'from' => $from,
            'to' => $to,
            'previous' => date('Y-m-d', strtotime("$from -" . self::DAYS . ' days')),
            'next' => date('Y-m-d', strtotime("$from +" . self::DAYS . ' days')),
            'this_week' => $from === Plan::weekStart($today),
            // where a tap on a person on Today sent them: that person, that meal
            'pick_person' => $this->int('person'),
            'pick_meal' => isset(MealPlan::SLOTS[$this->text('meal', 6)]) ? $this->text('meal', 6) : 'both',
        ]);
    }

    /**
     * Where to go after saving or removing: back to a person's Away tab when it came from there, else the Away page. Only that one shape of address is accepted.
     */
    private function back(): string
    {
        $back = $this->text('back', 40);
        return preg_match('/^\/person\?id=\d+&tab=away$/', $back) ? $back : '/absences';
    }

    public function create(): string
    {
        $this->guard();

        $person_id = $this->int('person_id');
        $people = array_column(Person::forFamily($this->family()), 'id');
        if (!in_array($person_id, array_map('intval', $people), true)) {
            return $this->go($this->back(), null, 'Pick who is away');
        }

        $absence = new Absence();
        $absence->person_id = $person_id;
        $absence->start_date = (string) $this->date('start_date', '');
        $absence->end_date = (string) $this->date('end_date', $absence->start_date);
        $absence->slot = $this->text('slot', 6);
        $absence->note = $this->text('note', 120);

        if (!$absence->validate() || !$absence->check()) {
            $field = array_key_first($absence->errors);
            return $this->go($this->back(), null, 'Not saved: ' . $absence->getFirstError($field));
        }

        $absence->create();
        return $this->go($this->back(), 'Saved');
    }

    /**
     * One dot on the grid: switch that person's lunch or dinner on that day between here and away
     */
    public function toggle(): string
    {
        $this->guard();
        [$person_id, $date, $slot] = array_pad(explode('|', $this->text('cell', 40)), 3, '');
        $ok = in_array((int) $person_id, array_map('intval', array_column(Person::forFamily($this->family()), 'id')), true)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false && isset(MealPlan::SLOTS[$slot]);
        // from the planner: only a later day ( not today, not the past ), like the roll
        $back = $this->text('back', 8);
        $from_cards = in_array($back, ['planner', 'today'], true);
        $return = $back === 'today' ? '/' : ($back === 'planner' ? '/planner?week=' . Plan::weekStart($date) . '#day-' . $date : '/absences?week=' . Plan::weekStart($date ?? ''));
        if ($ok && $from_cards && $date <= date('Y-m-d')) {
            return $this->go($return, null, 'Today and earlier days cannot be changed here. Use Away.');
        }
        if ($ok) {
            Absence::toggleMeal($this->family(), (int) $person_id, $date, $slot);
        }
        return $this->go($return);
    }

    public function delete(): string
    {
        $this->guard();
        Absence::remove($this->family(), $this->int('id'));
        return $this->go($this->back(), 'Removed');
    }
}
