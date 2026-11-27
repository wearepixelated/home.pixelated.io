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
    /** Days shown in the grid */
    private const DAYS = 10;

    public function index(): string
    {
        $today = date('Y-m-d');
        $view = Plan::view($this->family(), $today, date('Y-m-d', strtotime($today . ' +' . (self::DAYS - 1) . ' days')));

        return $this->render('absences/absences', [
            'people' => $view['people'],
            'dates' => $view['dates'],
            'eating' => $view['eating'],
            'absences' => Absence::upcoming($this->family()),
            'today' => $today,
            // where a tap on a person on Today sent them: that person, that meal
            'pick_person' => $this->int('person'),
            'pick_meal' => isset(MealPlan::SLOTS[$this->text('meal', 6)]) ? $this->text('meal', 6) : 'both',
        ]);
    }

    public function create(): string
    {
        $this->guard();

        $person_id = $this->int('person_id');
        $people = array_column(Person::forFamily($this->family()), 'id');
        if (!in_array($person_id, array_map('intval', $people), true)) {
            return $this->go('/absences', null, 'Pick who is away');
        }

        $absence = new Absence();
        $absence->person_id = $person_id;
        $absence->start_date = (string) $this->date('start_date', '');
        $absence->end_date = (string) $this->date('end_date', $absence->start_date);
        $absence->slot = $this->text('slot', 6);
        $absence->note = $this->text('note', 120);

        if (!$absence->validate() || !$absence->check()) {
            $field = array_key_first($absence->errors);
            return $this->go('/absences', null, 'Not saved: ' . $absence->getFirstError($field));
        }

        $absence->create();
        return $this->go('/absences', 'Saved');
    }

    public function delete(): string
    {
        $this->guard();
        // only an absence of one of this family's people
        $statement = Absence::prepare("DELETE absences FROM absences JOIN people ON people.id = absences.person_id
                                       WHERE absences.id = :id AND people.family_id = :family_id");
        $statement->bindValue(':id', $this->int('id'));
        $statement->bindValue(':family_id', $this->family());
        $statement->execute();
        return $this->go('/absences', 'Removed');
    }
}
