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
use homeadmin\models\Person;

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
        ]);
    }

    public function saveFamily(): string
    {
        $this->guard();
        $family = Family::current();
        $family->name = $this->text('name', 80);
        $family->repeat_gap = max(0, min(30, $this->int('repeat_gap')));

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
        $person = $id ? Person::get(['id' => $id, 'family_id' => $this->family()]) : new Person();
        if (!$person) {
            return $this->go('/people', null, 'That person could not be found');
        }

        $person->family_id = $this->family();
        $person->name = $this->text('name', 60);
        $person->kind = $this->text('kind', 5);
        $person->serving = $this->text('serving', 5);
        $person->hue = $this->text('hue', 5);
        $person->active = (int) isset($_POST['active']);
        $person->normalise();

        if (!$person->validate()) {
            return $this->go('/people', null, 'A person needs a name');
        }

        if ($id) {
            $person->update();
        } else {
            $person->create();
        }
        return $this->go('/people', ($id ? 'Saved ' : 'Added ') . $person->name);
    }

    public function delete(): string
    {
        $this->guard();
        Person::delete(['id' => $this->int('id'), 'family_id' => $this->family()]);
        return $this->go('/people', 'Removed');
    }
}
