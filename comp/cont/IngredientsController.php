<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/IngredientsController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Ingredient;

/**
 * Every ingredient the family has used: its shopping aisle, and whether it is a staple ( always in, never listed )
 */
class IngredientsController extends HomeController
{
    public function index(): string
    {
        return $this->render('ingredients/ingredients', ['ingredients' => Ingredient::forFamily($this->family())]);
    }

    public function save(): string
    {
        $this->guard();
        $aisles = $this->list('aisle');
        $staples = $this->list('staple');
        $wholes = $this->list('whole');

        foreach ($aisles as $id => $aisle) {
            Ingredient::classify($this->family(), (int) $id, (string) $aisle, isset($staples[$id]), isset($wholes[$id]));
        }
        return $this->go('/ingredients', 'Saved');
    }

    /**
     * The diet facts of every ingredient: gluten, FODMAP level and limit, allium kind, and whether a person has checked them
     */
    public function diet(): string
    {
        return $this->render('ingredients/diet', ['ingredients' => Ingredient::dietRows($this->family())]);
    }

    public function saveDiet(): string
    {
        $this->guard();
        $fodmap = $this->list('fodmap');
        foreach ($fodmap as $id => $level) {
            Ingredient::setDiet($this->family(), (int) $id, isset($this->list('gluten')[$id]), (string) $level, (string) ($this->list('limit')[$id] ?? ''),
                                (string) ($this->list('unit')[$id] ?? ''), (string) ($this->list('allium')[$id] ?? 'none'), (string) ($this->list('status')[$id] ?? 'draft'));
        }
        return $this->go('/ingredients/diet', 'Saved');
    }
}
