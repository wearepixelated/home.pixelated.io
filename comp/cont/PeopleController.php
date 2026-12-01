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

    public function index(): string
    {
        return $this->render('people/people', [
            'family' => Family::current(),
            'people' => Person::forFamily($this->family(), true),
            'person' => new Person(),
            'ingredients' => Ingredient::forFamily($this->family()),
            'avoids' => Person::avoidsFor(array_column(Person::forFamily($this->family(), true), 'id')),
        ]);
    }

    public function saveFamily(): string
    {
        $this->guard();
        $family = Family::current();
        $family->name = $this->text('name', 80);
        $family->repeat_gap = max(0, min(30, $this->int('repeat_gap')));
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
        return $this->go('/people', ($id ? 'Saved ' : 'Added ') . $person->name);
    }

    /**
     * Add an ingredient a person avoids, picked from the drop-down
     */
    public function avoid(): string
    {
        $this->guard();
        $person = $this->owned(Person::class, $this->int('person_id'));
        if (!$person) {
            return $this->missing('/people', 'person');
        }
        Person::addAvoid($this->family(), (int) $person->id, $this->int('ingredient_id'));
        return $this->go('/people#person-' . (int) $person->id);
    }

    public function avoidRemove(): string
    {
        $this->guard();
        Person::removeAvoid($this->family(), $this->int('person_id'), $this->int('ingredient_id'));
        return $this->go('/people#person-' . $this->int('person_id'));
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
