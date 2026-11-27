<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/RecipesController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Ingredient;
use homeadmin\models\Recipe;

class RecipesController extends HomeController
{
    /** Blank ingredient rows offered under the ones a recipe has, so a few can be added in one go with no JavaScript */
    private const SPARE_ROWS = 5;

    public function index(): string
    {
        $term = $this->text('q', 60);
        $diet = isset(Recipe::FILTERS[$this->text('diet', 20)]) ? $this->text('diet', 20) : null;
        $favourites = $this->text('fav', 1) === '1';
        return $this->render('recipes/recipes', [
            'recipes' => Recipe::find($this->family(), $term, $diet, $favourites),
            'term' => $term,
            'diet' => $diet,
            'favourites' => $favourites,
        ]);
    }

    public function get(): string
    {
        $id = $this->int('id');
        $recipe = $id ? Recipe::get(['id' => $id, 'family_id' => $this->family()]) : new Recipe();
        if (!$recipe) {
            return $this->go('/recipes', null, 'That recipe could not be found');
        }

        return $this->form($recipe, $id ? Recipe::lines($id) : []);
    }

    public function save(): string
    {
        $this->guard();
        $id = $this->int('id');
        $recipe = $id ? Recipe::get(['id' => $id, 'family_id' => $this->family()]) : new Recipe();
        if (!$recipe) {
            return $this->go('/recipes', null, 'That recipe could not be found');
        }

        $recipe->family_id = $this->family();
        $recipe->name = $this->text('name', 120);
        $recipe->meal = isset(Recipe::MEALS[$this->text('meal', 6)]) ? $this->text('meal', 6) : 'dinner';
        $recipe->method = $this->text('method', 8000) ?: null;
        $recipe->diet = isset(Recipe::DIETS[$this->text('diet', 20)]) ? $this->text('diet', 20) : 'vegan';
        $recipe->favourite = (int) isset($_POST['favourite']);
        $recipe->active = (int) isset($_POST['active']);

        $rows = $this->ingredientRows();
        if (!$recipe->validate()) {
            $this->setErrors($recipe->getErrors());
            return $this->form($recipe, $rows);
        }

        // saved in two steps: the recipe first ( so a new one has an id ), then its lines
        if ($id) {
            $recipe->update();
        } else {
            $id = $recipe->create();
        }
        $errors = Recipe::saveLines((int) $id, $this->family(), $rows);

        if ($errors) {
            return $this->go('/recipe?id=' . $id, null, 'Recipe saved, but ' . implode(', ', $errors));
        }
        return $this->go('/recipe?id=' . $id, 'Saved ' . $recipe->name);
    }

    public function favourite(): string
    {
        $this->guard();
        Recipe::toggleFavourite($this->family(), $this->int('id'));
        // back to the page the heart was on ( the list keeps its search and filters )
        $back = $_SERVER['HTTP_REFERER'] ?? '';
        $path = (string) parse_url($back, PHP_URL_PATH);
        $query = (string) parse_url($back, PHP_URL_QUERY);
        return $this->go(in_array($path, ['/recipes', '/recipe'], true) ? $path . ($query !== '' ? '?' . $query : '') : '/recipes');
    }

    public function delete(): string
    {
        $this->guard();
        Recipe::delete(['id' => $this->int('id'), 'family_id' => $this->family()]);
        return $this->go('/recipes', 'Recipe removed');
    }

    private function form(Recipe $recipe, array $lines): string
    {
        return $this->render('recipes/recipe', [
            'recipe' => $recipe,
            'lines' => array_merge($lines, array_fill(0, self::SPARE_ROWS, ['name' => '', 'quantity' => '', 'unit' => ''])),
            'ingredient_names' => array_column(Ingredient::forFamily($this->family()), 'name'),
            'has_garlic' => Recipe::hasGarlic($lines),
        ]);
    }

    /**
     * The ingredient rows the form sent, as [ name, quantity, unit ]
     */
    private function ingredientRows(): array
    {
        $names = $this->list('ing_name');
        $quantities = $this->list('ing_qty');
        $units = $this->list('ing_unit');

        $rows = [];
        foreach ($names as $i => $name) {
            $rows[] = ['name' => is_string($name) ? $name : '', 'quantity' => $quantities[$i] ?? '', 'unit' => $units[$i] ?? ''];
        }
        return $rows;
    }
}
