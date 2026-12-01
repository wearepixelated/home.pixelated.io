<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/PeopleController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\middlewares\AdminMiddleware;
use homeadmin\models\Family;
use homeadmin\models\Ingredient;
use homeadmin\models\Absence;
use homeadmin\models\DietPicker;
use homeadmin\models\DietPresets;
use homeadmin\models\Person;
use homeadmin\models\planning\MealTimes;
use homeadmin\models\PersonPhoto;

/**
 * The family and who is in it ( admin only ): name, how long before a recipe repeats, and the people who eat.
 */
class PeopleController extends HomeController
{
    public function __construct()
    {
        $this->registerMiddleware(new AdminMiddleware());
    }

    /**
     * The list: one summary card per person. Everything about a person is on their own page ( person() ).
     */
    public function index(): string
    {
        $people = Person::forFamily($this->family(), true);
        $ids = array_column($people, 'id');
        return $this->render('people/people', [
            'family' => Family::current(),
            'people' => $people,
            'presets' => DietPresets::state($this->family(), $ids),
            'avoids' => Person::avoidRowsFor($ids),
            'away' => Absence::awayNow($this->family()),
        ]);
    }

    /**
     * One person: a large header, and the tabs Profile, Diet and Away. A tab is its own address, so Back goes where you expect.
     */
    public function person(): string
    {
        $person = $this->owned(Person::class, $this->int('id'));
        if (!$person) {
            return $this->missing('/people', 'person');
        }
        $tab = in_array($this->text('tab', 8), ['profile', 'diet', 'away'], true) ? $this->text('tab', 8) : 'profile';
        $groups = DietPicker::rows($this->family(), (int) $person->id);
        $count = fn(string $state) => array_sum(array_map(fn($rows) => is_array($rows) ? count(array_filter($rows, fn($r) => $r['state'] === $state)) : 0, $groups));

        return $this->render('people/person', [
            'person' => $person,
            'tab' => $tab,
            'groups' => $tab === 'diet' ? $groups : [],
            'presets' => DietPresets::state($this->family(), [(int) $person->id])[(int) $person->id] ?? [],
            'avoiding' => $count('avoid'),
            'some' => $count('some'),
            'absences' => array_values(array_filter(Absence::upcoming($this->family()), fn($a) => (int) $a['person_id'] === (int) $person->id)),
            'family' => Family::current(),
        ]);
    }

    public function saveFamily(): string
    {
        $this->guard();
        $family = Family::current();
        $family->name = $this->text('name', 80);
        $family->repeat_gap = max(0, min(30, $this->int('repeat_gap')));
        $family->plate_max_per_week = max(1, min(14, $this->int('plate_max_per_week') ?: 2));
        $family->week_start_day = max(1, min(7, $this->int('week_start_day') ?: 1));

        $lunch = $this->text('lunch_time', 5);
        $dinner = $this->text('dinner_time', 5);
        if (!MealTimes::valid($lunch) || !MealTimes::valid($dinner) || $lunch >= $dinner) {
            return $this->go('/people', null, 'Lunch and dinner need real times, lunch the earlier one');
        }
        $family->lunch_time = $lunch . ':00';
        $family->dinner_time = $dinner . ':00';

        if (!$family->validate()) {
            return $this->go('/people', null, 'The family needs a name');
        }
        $family->update();
        return $this->go('/people', 'Family saved');
    }

    public function save(): string
    {
        $this->guard();
        $id = $this->int('id');
        $person = $this->ownedOrNew(Person::class, $id);
        if (!$person) {
            return $this->missing('/people', 'person');
        }

        $person->family_id = $this->family();
        $person->fromForm($_POST);

        if (!$person->validate()) {
            return $this->go('/people', null, 'A person needs a name');
        }

        $old_photo = $person->photo;
        if ($id) {
            $person->update();
        } else {
            $id = $person->create();
        }

        // a new picture, or the remove tick. A bad picture does not undo the rest of the save.
        try {
            $photo = PersonPhoto::fromRequest((int) $id, $_FILES['photo'] ?? null, isset($_POST['remove_photo']), $old_photo);
            if ($photo !== false) {
                Person::setPhoto($this->family(), (int) $id, $photo);
                PersonPhoto::delete($old_photo);
            }
        } catch (\RuntimeException $e) {
            return $this->go('/people', null, 'Saved ' . $person->name . ', but the picture was not: ' . $e->getMessage());
        }
        return $this->go('/person?id=' . (int) $id . '&tab=profile', ($id ? 'Saved ' : 'Added ') . $person->name);
    }

    /**
     * Press a diet button: select everything it selects, or, when it is all selected already, clear it. Only its own reason is touched.
     */
    public function diet(): string
    {
        $this->guard();
        $person = $this->owned(Person::class, $this->int('person_id'));
        $preset = $this->text('preset', 20);
        if (!$person || !isset(DietPresets::PRESETS[$preset])) {
            return $this->missing('/people', 'person');
        }
        [$selected, $total] = DietPresets::state($this->family(), [(int) $person->id])[(int) $person->id][$preset];
        if ($total > 0 && $selected >= $total) {
            DietPresets::clear($this->family(), (int) $person->id, $preset);
        } else {
            DietPresets::apply($this->family(), (int) $person->id, $preset);
        }
        return $this->answer('/person?id=' . (int) $person->id . '&tab=diet');
    }

    /**
     * One ingredient for one person: avoid, some ( up to an amount ) or ok, or restore ( Undo: back to exactly what it was ). From the selector's buttons.
     */
    public function ingredient(): string
    {
        $this->guard();
        $person = $this->owned(Person::class, $this->int('person_id'));
        if (!$person) {
            return $this->answer('/people', false, null, 'Pick a person');
        }
        $quantity = str_replace(',', '.', $this->text('quantity', 12));
        $state = $this->text('state', 7);
        $amount = is_numeric($quantity) ? (float) $quantity : null;
        $ok = $state === 'restore'
            ? DietPicker::restore($this->family(), (int) $person->id, $this->int('ingredient_id'), explode(',', $this->text('reasons', 80)), $amount, $this->text('unit', 12))
            : DietPicker::set($this->family(), (int) $person->id, $this->int('ingredient_id'), $state, $amount, $this->text('unit', 12));
        return $this->answer('/person?id=' . (int) $person->id . '&tab=diet#i-' . $this->int('ingredient_id'), $ok, null, 'That could not be changed');
    }

    /**
     * Avoid, or allow, a whole group of ingredients
     */
    public function group(): string
    {
        $this->guard();
        $person = $this->owned(Person::class, $this->int('person_id'));
        if (!$person) {
            return $this->answer('/people', false, null, 'Pick a person');
        }
        $n = DietPicker::setGroup($this->family(), (int) $person->id, $this->text('group', 40), $this->text('state', 5));
        return $this->answer('/person?id=' . (int) $person->id . '&tab=diet', $n > 0, null, 'Nothing was changed');
    }

    public function delete(): string
    {
        $this->guard();
        $person = $this->owned(Person::class, $this->int('id'));
        if ($person) {
            PersonPhoto::delete($person->photo);
            Person::delete(['id' => $person->id, 'family_id' => $this->family()]);
        }
        return $this->go('/people', 'Removed');
    }
}
