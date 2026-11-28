<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/RecipesController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Diet;
use homeadmin\models\DietNeeds;
use homeadmin\models\Family;
use homeadmin\models\Person;
use homeadmin\models\MealPlan;
use homeadmin\models\planning\Plan;
use homeadmin\models\Ingredient;
use homeadmin\models\Recipe;

class RecipesController extends HomeController
{
    /** Blank ingredient rows offered under the ones a recipe has, so a few can be added in one go with no JavaScript */
    private const SPARE_ROWS = 5;

    /** Recipes shown before "Show more" */
    private const PAGE_SIZE = 48;

    public function index(): string
    {
        $term = $this->text('q', 60);
        // toggles that combine: favourites, and any of gluten free / garlic free / low FODMAP ( none = everything )
        $needs = $this->needs('needs', []);
        $favourites = $this->text('fav', 1) === '1';
        $limit = max(self::PAGE_SIZE, min(300, $this->int('n') ?: self::PAGE_SIZE));

        // "Suits us" / "Suits <name>": the chips only show the flags, so who it is for travels as "who" ( us, or a person's id ) and
        // brings what chips cannot say: the ingredients they avoid, and what they eat
        $people = Person::forFamily($this->family());
        $person_needs = Person::needsOf($people);
        $who = $this->text('who', 6);
        $who = ($who === 'us' || (ctype_digit($who) && isset($person_needs[(int) $who]))) ? $who : '';
        $need = DietNeeds::toNeed($needs);
        if ($who !== '') {
            $need = Diet::combine($need, $who === 'us' ? Diet::combine(...array_values($person_needs)) : $person_needs[(int) $who]);
        }
        $all = Recipe::find($this->family(), $term, $need, $favourites);

        $suits = ['us' => ['who' => 'us', 'name' => 'us', 'keys' => DietNeeds::fromNeed(Diet::combine(...array_values($person_needs)))]];
        foreach ($people as $person) {
            $suits[(int) $person['id']] = ['who' => (string) $person['id'], 'name' => $person['name'], 'keys' => DietNeeds::fromNeed($person_needs[(int) $person['id']])];
        }

        return $this->render('recipes/recipes', [
            'recipes' => array_slice($all, 0, $limit),
            'total' => count($all),
            'limit' => $limit,
            'term' => $term,
            'needs' => $needs,
            'who' => $who,
            'favourites' => $favourites,
            'suits' => $suits,
        ]);
    }

    /**
     * The recipe to cook from: photo, ingredients, numbered steps
     */
    public function show(): string
    {
        $recipe = $this->owned(Recipe::class, $this->int('id'));
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }

        $lines = Recipe::lines((int) $recipe->id);

        // who is it cooked for: the people eating ( or the people eating that meal, when opened from a meal ), or a number typed in
        $date = $this->date('date');
        $slot = $this->text('slot', 6);
        $meal = ($date && isset(MealPlan::SLOTS[$slot])) ? [$date, $slot] : null;
        $view = Plan::view($this->family(), $meal[0] ?? date('Y-m-d'), $meal[0] ?? date('Y-m-d'));
        $eating_ids = $meal ? array_keys($view['eating'][$meal[0] . '|' . $meal[1]] ?? []) : array_map(fn($p) => (int) $p['id'], $view['people']);
        $factor = $meal ? array_sum($view['eating'][$meal[0] . '|' . $meal[1]] ?? []) : array_sum(array_column($view['people'], 'serving'));
        $override = (float) str_replace(',', '.', $this->text('portions', 6));
        if ($override > 0) {
            $factor = min(40.0, round($override * 4) / 4);
        }

        return $this->render('recipes/recipe', [
            'recipe' => $recipe,
            'lines' => $lines,
            'steps' => Recipe::steps($recipe->method),
            'has_garlic' => Recipe::hasGarlic($lines),
            'people' => $view['people'],
            'eating_ids' => $eating_ids,
            'factor' => $factor > 0 ? $factor : 1.0,
            'nobody' => $factor <= 0 && $override <= 0,
            'override' => $override > 0,
            'meal' => $meal,
        ]);
    }

    /**
     * Put a recipe in the plan: the next two weeks, lunch and dinner, one tap
     */
    public function plan(): string
    {
        $recipe = $this->owned(Recipe::class, $this->int('id'));
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }

        $today = date('Y-m-d');
        $days = [];
        foreach (range(0, 13) as $offset) {
            $date = date('Y-m-d', strtotime("$today +$offset days"));
            $days[$date] = $date;
        }
        return $this->render('recipes/recipe.plan', [
            'recipe' => $recipe,
            'days' => $days,
            'plan' => \homeadmin\models\MealPlan::between($this->family(), $today, end($days)),
        ]);
    }

    /**
     * The form: a new recipe, or the one in ?id=
     */
    public function edit(): string
    {
        $id = $this->int('id');
        $recipe = $this->ownedOrNew(Recipe::class, $id);
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }

        return $this->form($recipe, $id ? Recipe::lines($id) : []);
    }

    public function save(): string
    {
        $this->guard();
        $id = $this->int('id');
        $recipe = $this->ownedOrNew(Recipe::class, $id);
        if (!$recipe) {
            return $this->missing('/recipes', 'recipe');
        }

        $recipe->family_id = $this->family();
        $recipe->name = $this->text('name', 120);
        $recipe->meal = isset(Recipe::MEALS[$this->text('meal', 6)]) ? $this->text('meal', 6) : 'dinner';
        // one step per line: tidy blank lines and stray spaces, keep the order
        $steps = Recipe::steps(str_replace("\r", '', (string) ($_POST['method'] ?? '')));
        $recipe->method = $steps ? implode("\n", array_map(fn($s) => mb_substr($s, 0, 600), array_slice($steps, 0, 30))) : null;
        $recipe->prep_minutes = $this->minutes('prep_minutes');
        $recipe->cook_minutes = $this->minutes('cook_minutes');
        $recipe->tip = $this->text('tip', 240) ?: null;
        $recipe->source = $this->text('source', 200) ?: null;
        $recipe->diet = isset(Recipe::DIETS[$this->text('diet', 20)]) ? $this->text('diet', 20) : 'vegan';
        $recipe->animal = isset(Diet::ANIMAL[$this->text('animal', 12)]) ? $this->text('animal', 12) : 'vegan';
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
        Recipe::refreshFlags($this->family(), (int) $id);

        if ($errors) {
            return $this->go('/recipe/edit?id=' . $id, null, 'Recipe saved, but ' . implode(', ', $errors));
        }
        return $this->go('/recipe?id=' . $id, 'Saved ' . Recipe::title($recipe->name));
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

    /**
     * Whole minutes from a form field, or null when blank
     */
    private function minutes(string $key): ?int
    {
        $value = $this->text($key, 4);
        return $value === '' ? null : max(0, min(1440, (int) $value));
    }

    private function form(Recipe $recipe, array $lines): string
    {
        return $this->render('recipes/recipe.edit', [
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
