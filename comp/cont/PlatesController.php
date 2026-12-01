<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/PlatesController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Ingredient;
use homeadmin\models\Plate;

/**
 * Plates: the named set meals made of parts. List, build, save, favourite, delete. The data is Plate, the lines are IngredientLines.
 */
class PlatesController extends HomeController
{
    /** Blank part rows offered under the ones a plate has, so a few can be added in one go with no JavaScript */
    private const SPARE_ROWS = 4;

    public function index(): string
    {
        $audience = $this->text('for', 6);
        $audience = isset(Plate::AUDIENCES[$audience]) ? $audience : null;
        return $this->render('plates/plates', ['plates' => Plate::forFamily($this->family(), $audience), 'audience' => $audience]);
    }

    public function edit(): string
    {
        $id = $this->int('id');
        $plate = $this->ownedOrNew(Plate::class, $id);
        if (!$plate) {
            return $this->missing('/plates', 'plate');
        }
        return $this->form($plate, $id ? Plate::parts($id) : []);
    }

    public function save(): string
    {
        $this->guard();
        $id = $this->int('id');
        $plate = $this->ownedOrNew(Plate::class, $id);
        if (!$plate) {
            return $this->missing('/plates', 'plate');
        }

        $plate->family_id = $this->family();
        $plate->fromForm($_POST);
        $rows = Plate::rowsFromForm($_POST);
        if (!$plate->validate()) {
            $this->setErrors($plate->getErrors());
            return $this->form($plate, $rows);
        }

        // two steps: the plate first ( so a new one has an id ), then its parts
        if ($id) {
            $plate->update();
        } else {
            $id = $plate->create();
        }
        $errors = Plate::saveParts((int) $id, $this->family(), $rows);
        if ($errors) {
            return $this->go('/plate/edit?id=' . $id, null, 'Plate saved, but ' . implode(', ', $errors));
        }
        return $this->go('/plates', 'Saved ' . $plate->name);
    }

    public function favourite(): string
    {
        $this->guard();
        Plate::toggleFavourite($this->family(), $this->int('id'));
        return $this->go('/plates');
    }

    public function delete(): string
    {
        $this->guard();
        Plate::delete(['id' => $this->int('id'), 'family_id' => $this->family()]);
        return $this->go('/plates', 'Plate removed');
    }

    private function form(Plate $plate, array $parts): string
    {
        return $this->render('plates/plate.edit', [
            'plate' => $plate,
            'parts' => array_merge($parts, array_fill(0, self::SPARE_ROWS, ['name' => '', 'quantity' => '', 'unit' => '', 'role' => 'main'])),
            'ingredient_names' => array_column(Ingredient::forFamily($this->family()), 'name'),
        ]);
    }
}
