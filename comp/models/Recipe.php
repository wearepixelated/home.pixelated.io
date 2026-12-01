<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Recipe.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\FamilyModel;
use homeadmin\core\Input;

class Recipe extends FamilyModel
{
    public const MEALS = ['dinner' => 'Dinner', 'lunch' => 'Lunch', 'both' => 'Lunch or dinner'];

    /** The diet label a recipe is given when it is written ( vegan, plus gluten free, plus low FODMAP ). Gluten free and low FODMAP as separate facts are the flags below. */
    public const DIETS = ['vegan' => 'Vegan', 'vegan_gf' => 'Vegan, gluten free', 'vegan_gf_fodmap' => 'Vegan, gluten free, low FODMAP'];


    /** A garlic-free swap for a recipe that has garlic: garlic-infused oil is low FODMAP, the flavour is in the oil not the garlic */
    public const GARLIC_SWAP = 'Use garlic-infused olive oil instead of the garlic, about 1 teaspoon for each clove, and add it with the other oil.';

    public int $id = 0;
    public int $family_id = 0;
    public string $name = '';
    public string $meal = 'dinner';
    public string $diet = 'vegan';
    public int $favourite = 0;
    public string $animal = 'vegan';
    public int $gluten_free = 0;
    public int $garlic_free = 0;
    public int $allium_free = 0;
    public int $low_fodmap = 0;
    public ?string $image = null;
    public ?string $image_credit = null;
    public ?string $image_source = null;
    public ?int $prep_minutes = null;
    public ?int $cook_minutes = null;
    public ?string $tip = null;
    public ?string $source = null;
    public ?int $variant_of = null;
    public ?string $method = null;
    public int $active = 1;

    public static function tableName(): string
    {
        return 'recipes';
    }

    public function attributes(): array
    {
        return ['family_id', 'name', 'meal', 'diet', 'favourite', 'animal', 'gluten_free', 'garlic_free', 'allium_free', 'low_fodmap', 'image', 'image_credit', 'image_source', 'prep_minutes', 'cook_minutes', 'tip', 'source', 'variant_of', 'method', 'active'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['name' => 'Recipe name', 'meal' => 'Suits', 'diet' => 'Diet', 'method' => 'Method'];
    }

    public function rules()
    {
        return [
            'name' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 120]],
        ];
    }

    /**
     * @param      array        $need   keep only recipes that suit this Diet need ( none: all )
     * @param      string|null  $slot   only recipes that suit this slot ( lunch or dinner, or either )
     *
     * @return     array  rows ( id, name, meal, diet, favourite, active, ingredient_count ) for the family: name matches, favourites first
     */
    public static function find(int $family_id, string $term = '', ?array $need = null, bool $favourites = false, ?string $slot = null): array
    {
        $params = ['term' => '%' . $term . '%'];
        if ($slot) {
            $params['slot'] = $slot;
        }
        $statement = self::query($family_id, "SELECT recipes.id, recipes.variant_of, recipes.name, recipes.meal, recipes.diet, recipes.favourite, recipes.animal, recipes.gluten_free, recipes.garlic_free, recipes.allium_free, recipes.low_fodmap, recipes.active, recipes.image,
                                           (SELECT COUNT(*) FROM recipe_ingredients WHERE recipe_ingredients.recipe_id = recipes.id) AS ingredient_count
                                    FROM recipes
                                    WHERE {family} AND recipes.name LIKE :term
                                    AND 1 = 1" . Diet::sql($need ?? Diet::none()) . ($favourites ? ' AND recipes.favourite = 1' : '') . ($slot ? " AND recipes.meal IN ('both', :slot)" : '') . "
                                    ORDER BY recipes.active DESC, recipes.favourite DESC, recipes.name ASC LIMIT 300", $params);
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * One row per dish. The versions of one dish ( a gluten free way, a low FODMAP way: see variant_of ) that are in $rows come together
     * under the plainest of them, which gets "versions": the others, to show as "also gluten free".
     *
     * @param      array  $rows  from find(), in the order wanted
     *
     * @return     array  the rows that stand for a dish, each with "versions", in the order their dish first came
     */
    public static function dishes(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['variant_of'] ?? $row['id']][] = $row;
        }
        $rank = array_flip(array_keys(self::DIETS));
        $dishes = [];
        foreach ($groups as $group) {
            usort($group, fn($a, $b) => $rank[$a['diet']] <=> $rank[$b['diet']] ?: $a['id'] <=> $b['id']);
            $first = array_shift($group);
            $first['versions'] = $group;
            $dishes[] = $first;
        }
        return $dishes;
    }

    /**
     * Every way a dish is made, the plainest first
     *
     * @param      int       $id          any one of them
     * @param      int|null  $variant_of  that recipe's variant_of
     *
     * @return     array  rows ( id, name, diet, gluten_free, low_fodmap ), or none when the dish is made only one way
     */
    public static function versions(int $family_id, int $id, ?int $variant_of): array
    {
        $base = $variant_of ?: $id;
        $rows = self::query($family_id, "SELECT id, name, diet, gluten_free, low_fodmap FROM recipes
                                         WHERE {family} AND (id = :base OR variant_of = :base_too) ORDER BY diet + 0 ASC, id ASC LIMIT 12",
                            ['base' => $base, 'base_too' => $base])->fetchAll(\PDO::FETCH_ASSOC);
        return count($rows) > 1 ? $rows : [];
    }

    /**
     * What to call one way of making a dish: "Standard", "Gluten free", "Low FODMAP"
     *
     * @param      array  $row  anything with gluten_free and low_fodmap
     */
    public static function versionLabel(array $row): string
    {
        return $row['low_fodmap'] ? Diet::FLAGS['low_fodmap'] : ($row['gluten_free'] ? Diet::FLAGS['gluten_free'] : 'Standard');
    }

    /**
     * The plain recipes this one could be a version of: not itself, not a version of something else, and none at all when it has versions of its own ( one level only )
     *
     * @param      int  $id  this recipe, 0 for a new one
     *
     * @return     array  rows ( id, name )
     */
    public static function basesFor(int $family_id, int $id): array
    {
        if ($id && self::query($family_id, "SELECT 1 FROM recipes WHERE {family} AND variant_of = :id LIMIT 1", ['id' => $id])->fetchColumn()) {
            return [];
        }
        return self::query($family_id, "SELECT id, name FROM recipes WHERE {family} AND variant_of IS NULL AND id <> :id ORDER BY name ASC LIMIT 1000", ['id' => $id])->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Make this recipe a version of another, if that is allowed ( see basesFor ), or of none
     *
     * @param      int  $wanted  the plain recipe's id, 0 for none
     */
    public function chooseBase(int $family_id, int $wanted): void
    {
        $allowed = array_map('intval', array_column(self::basesFor($family_id, (int) $this->id), 'id'));
        $this->variant_of = ($wanted > 0 && in_array($wanted, $allowed, true)) ? $wanted : null;
    }

    /**
     * The active recipes the roll may choose from
     *
     * @param      array  $need  keep only recipes that suit this Diet need
     *
     * @return     array  rows ( id, meal, favourite )
     */
    public static function rollable(int $family_id, ?array $need = null): array
    {
        $statement = self::query($family_id, "SELECT id, meal, favourite FROM recipes
                                    WHERE {family} AND recipes.active = 1" . Diet::sql($need ?? Diet::none()) . " LIMIT 1000");
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * A recipe's name as people read it. The tier is part of a stored name only to keep two versions of one dish apart
     * ( "Red lentil soup, gluten free" ), the flags already say it, so it is not shown twice.
     */
    /**
     * Fill this recipe from a submitted form ( its own fields only: the family and the ingredient rows are not here )
     *
     * @param      array  $input  the form, as $_POST
     */
    public function fromForm(array $input): void
    {
        $this->name = Input::text($input, 'name', 120);
        $this->meal = isset(self::MEALS[Input::text($input, 'meal', 6)]) ? Input::text($input, 'meal', 6) : 'dinner';
        // one step per line: tidy blank lines and stray spaces, keep the order
        $steps = self::steps(str_replace("\r", '', (string) ($input['method'] ?? '')));
        $this->method = $steps ? implode("\n", array_map(fn($s) => mb_substr($s, 0, 600), array_slice($steps, 0, 30))) : null;
        $this->prep_minutes = Input::minutes($input, 'prep_minutes');
        $this->cook_minutes = Input::minutes($input, 'cook_minutes');
        $this->tip = Input::text($input, 'tip', 240) ?: null;
        $this->source = Input::text($input, 'source', 200) ?: null;
        $this->diet = isset(self::DIETS[Input::text($input, 'diet', 20)]) ? Input::text($input, 'diet', 20) : 'vegan';
        $this->animal = isset(Diet::ANIMAL[Input::text($input, 'animal', 12)]) ? Input::text($input, 'animal', 12) : 'vegan';
        $this->favourite = (int) isset($input['favourite']);
        $this->active = (int) isset($input['active']);
    }

    /**
     * The ingredient rows a recipe form sent, as [ name, quantity, unit ]
     *
     * @param      array  $input  the form, as $_POST
     */
    public static function rowsFromForm(array $input): array
    {
        $column = fn(string $key): array => is_array($input[$key] ?? null) ? $input[$key] : [];
        $quantities = $column('ing_qty');
        $units = $column('ing_unit');
        $essential = $column('ing_essential');

        $rows = [];
        foreach ($column('ing_name') as $i => $name) {
            $rows[] = ['name' => is_string($name) ? $name : '', 'quantity' => $quantities[$i] ?? '', 'unit' => $units[$i] ?? '', 'essential' => (int) (($essential[$i] ?? '') === '1')];
        }
        return $rows;
    }

    public static function title(?string $name): string
    {
        return preg_replace('/,\s*(gluten free|low FODMAP)$/i', '', (string) $name);
    }

    /**
     * The method as a list of steps: one per line, or ( for an older recipe stored as a paragraph ) one per sentence
     *
     * @return     string[]  steps
     */
    public static function steps(?string $method): array
    {
        $method = trim((string) $method);
        if ($method === '') {
            return [];
        }
        $parts = str_contains($method, "\n") ? preg_split('/\R+/', $method) : preg_split('/(?<=[.!?])\s+(?=[A-Z])/', $method);
        return array_values(array_filter(array_map('trim', $parts), fn($step) => $step !== ''));
    }

    /**
     * Prep and cook time as one phrase for a person: "25 min", "1 h 10 min", or null when neither is known
     */
    public function timeLabel(): ?string
    {
        $total = (int) $this->prep_minutes + (int) $this->cook_minutes;
        if ($total <= 0) {
            return null;
        }
        return $total >= 60 ? intdiv($total, 60) . ' h' . ($total % 60 ? ' ' . ($total % 60) . ' min' : '') : $total . ' min';
    }

    /**
     * Recompute and store the flags of one recipe, from its ingredients. Call after its ingredients change. The rule is dev/SQL/refresh_flags.sql ( the same statements
     * as for every recipe at once, limited to this one ): there is no second copy of it here.
     */
    public static function refreshFlags(int $family_id, int $id): void
    {
        $file = file_get_contents(Application::$ROOT_DIR . '/dev/SQL/refresh_flags.sql');
        foreach (array_filter(array_map('trim', explode(";\n", preg_replace('/^--.*$/m', '', $file)))) as $statement) {
            if (str_contains($statement, '/*ONE*/')) {
                self::query($family_id, str_replace('/*ONE*/', 'AND r.id = :id AND {family:r}', $statement), ['id' => $id]);
            }
        }
    }

    /**
     * Does a list of ingredient lines have garlic in it ( not counting garlic-infused oil )
     */
    public static function hasGarlic(array $lines): bool
    {
        foreach ($lines as $line) {
            $name = mb_strtolower((string) $line['name']);
            if (str_contains($name, 'garlic') && !str_contains($name, 'infused')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Flip a recipe's favourite flag
     */
    public static function toggleFavourite(int $family_id, int $id): bool
    {
        return (bool) self::query($family_id, "UPDATE recipes SET favourite = 1 - favourite WHERE id = :id AND {family}", ['id' => $id]);
    }

    /**
     * The ingredient lines of one recipe, for its form
     *
     * @return     array  rows ( name, quantity, unit )
     */
    public static function lines(int $recipe_id): array
    {
        $statement = self::prepare("SELECT ingredients.id AS ingredient_id, ingredients.name, ingredients.whole, recipe_ingredients.quantity, recipe_ingredients.unit, recipe_ingredients.essential
                                    FROM recipe_ingredients
                                    JOIN ingredients ON ingredients.id = recipe_ingredients.ingredient_id
                                    WHERE recipe_ingredients.recipe_id = :recipe_id
                                    ORDER BY ingredients.name ASC LIMIT 200");
        $statement->bindValue(':recipe_id', $recipe_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ingredient lines for several recipes at once, for the shopping list. One query however many recipes.
     *
     * @param      int[]  $recipe_ids  recipe ids
     *
     * @return     array  recipe id => rows ( ingredient_id, name, aisle, staple, quantity, unit )
     */
    public static function linesFor(array $recipe_ids): array
    {
        $recipe_ids = array_values(array_unique(array_map('intval', $recipe_ids)));
        if (!$recipe_ids) {
            return [];
        }

        $statement = self::prepare("SELECT recipe_ingredients.recipe_id, ingredients.id AS ingredient_id, ingredients.name, ingredients.aisle,
                                           ingredients.staple, recipe_ingredients.quantity, recipe_ingredients.unit, recipe_ingredients.essential
                                    FROM recipe_ingredients
                                    JOIN ingredients ON ingredients.id = recipe_ingredients.ingredient_id
                                    WHERE recipe_ingredients.recipe_id IN (" . implode(',', $recipe_ids) . ")");
        $statement->execute();

        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['recipe_id']][] = $row;
        }
        return $out;
    }

    /**
     * Replace a recipe's ingredient lines with what the form sent ( see IngredientLines::save )
     *
     * @param      array  $rows  rows of [ name, quantity, unit, essential ]
     *
     * @return     array  error messages, empty when saved
     */
    public static function saveLines(int $recipe_id, int $family_id, array $rows): array
    {
        return IngredientLines::save('recipe_ingredients', 'recipe_id', $recipe_id, $family_id, 'essential', 0, $rows);
    }
}
