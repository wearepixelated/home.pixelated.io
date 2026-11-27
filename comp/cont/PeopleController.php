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
        ]);
    }

    public function saveFamily(): string
    {
        $this->guard();
        $family = Family::current();
        $family->name = $this->text('name', 80);
        $family->repeat_gap = max(0, min(30, $this->int('repeat_gap')));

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
        $person->name = $this->text('name', 60);
        $person->kind = $this->text('kind', 5);
        $person->serving = $this->text('serving', 5);
        $person->hue = $this->text('hue', 5);
        $person->active = (int) isset($_POST['active']);
        $person->normalise();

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
        $upload = $_FILES['photo'] ?? null;
        $uploading = $upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        try {
            if ($uploading) {
                $file = PersonPhoto::store((int) $id, $upload);
                Person::setPhoto($this->family(), (int) $id, $file);
                PersonPhoto::delete($old_photo);
            } elseif (isset($_POST['remove_photo']) && $old_photo) {
                Person::setPhoto($this->family(), (int) $id, null);
                PersonPhoto::delete($old_photo);
            }
        } catch (\RuntimeException $e) {
            return $this->go('/people', null, 'Saved ' . $person->name . ', but the picture was not: ' . $e->getMessage());
        }
        return $this->go('/people', ($id ? 'Saved ' : 'Added ') . $person->name);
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
