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
use homeadmin\core\db\DbModel;

class Recipe extends DbModel
{
    public const MEALS = ['dinner' => 'Dinner', 'lunch' => 'Lunch', 'both' => 'Lunch or dinner'];

    /** Strictest last. A recipe of one tier also meets every tier before it ( see DIET_RANK ). */
    public const DIETS = ['vegan' => 'Vegan', 'vegan_gf' => 'Vegan, gluten free', 'vegan_gf_fodmap' => 'Vegan, gluten free, low FODMAP'];
    public const DIET_RANK = ['vegan' => 1, 'vegan_gf' => 2, 'vegan_gf_fodmap' => 3];

    /** What the filters on the recipe list and the roll offer: a recipe's own diets, and gluten free with no garlic in it at all */
    public const FILTERS = ['vegan_gf' => 'Gluten free or stricter', 'vegan_gf_nogarlic' => 'Gluten free, no garlic', 'vegan_gf_fodmap' => 'Low FODMAP only'];

    /** A garlic-free swap for a recipe that has garlic: garlic-infused oil is low FODMAP, the flavour is in the oil not the garlic */
    public const GARLIC_SWAP = 'Use garlic-infused olive oil instead of the garlic, about 1 teaspoon for each clove, and add it with the other oil.';

    public int $id = 0;
    public int $family_id = 0;
    public string $name = '';
    public string $meal = 'dinner';
    public string $diet = 'vegan';
    public int $favourite = 0;
    public ?string $image = null;
    public ?string $image_credit = null;
    public ?string $image_source = null;
    public ?string $method = null;
    public int $active = 1;

    public static function tableName(): string
    {
        return 'recipes';
    }

    public function attributes(): array
    {
        return ['family_id', 'name', 'meal', 'diet', 'favourite', 'image', 'image_credit', 'image_source', 'method', 'active'];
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
     * @return     array  rows ( id, name, meal, diet, favourite, active, ingredient_count ) for the family: name matches, favourites first
     */
    public static function find(int $family_id, string $term = '', ?string $diet = null, bool $favourites = false): array
    {
        $statement = self::prepare("SELECT recipes.id, recipes.name, recipes.meal, recipes.diet, recipes.favourite, recipes.active, recipes.image,
                                           (SELECT COUNT(*) FROM recipe_ingredients WHERE recipe_ingredients.recipe_id = recipes.id) AS ingredient_count
                                    FROM recipes
                                    WHERE recipes.family_id = :family_id AND recipes.name LIKE :term
                                    AND " . self::dietSql($diet) . ($favourites ? ' AND recipes.favourite = 1' : '') . "
                                    ORDER BY recipes.active DESC, recipes.favourite DESC, recipes.name ASC LIMIT 300");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':term', '%' . $term . '%');
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * The active recipes the roll may choose from
     *
     * @param      string|null  $diet  only recipes at least this strict ( vegan_gf, vegan_gf_fodmap ), null for every recipe
     *
     * @return     array  rows ( id, meal, favourite )
     */
    public static function rollable(int $family_id, ?string $diet = null): array
    {
        $statement = self::prepare("SELECT id, meal, favourite FROM recipes
                                    WHERE family_id = :family_id AND active = 1 AND " . self::dietSql($diet) . " LIMIT 1000");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * The SQL condition for a diet filter on the recipes table. The values only ever come from our own constants.
     * 'vegan_gf_nogarlic' is gluten free or stricter AND no ingredient with garlic in its name ( garlic-infused oil is fine ).
     */
    private static function dietSql(?string $diet): string
    {
        if ($diet === 'vegan_gf_nogarlic') {
            return "recipes.diet IN (" . self::tiersAtLeast('vegan_gf') . ") AND NOT EXISTS (
                        SELECT 1 FROM recipe_ingredients gi JOIN ingredients gn ON gn.id = gi.ingredient_id
                        WHERE gi.recipe_id = recipes.id AND gn.name LIKE '%garlic%' AND gn.name NOT LIKE '%infused%')";
        }
        return "recipes.diet IN (" . self::tiersAtLeast($diet) . ")";
    }

    /**
     * A recipe's name as people read it. The tier is part of a stored name only to keep two versions of one dish apart
     * ( "Red lentil soup, gluten free" ), the diet chip already says it, so it is not shown twice.
     */
    public static function title(?string $name): string
    {
        return preg_replace('/,\s*(gluten free|low FODMAP)$/i', '', (string) $name);
    }

    /**
     * The web path of a recipe's photo, or null when it has none
     */
    public static function imageUrl(?string $file): ?string
    {
        return $file ? '/assets/media/recipes/' . rawurlencode($file) : null;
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
     * The quoted diet tiers that meet a requirement, for an IN list ( the values are our own constants, never user input )
     */
    private static function tiersAtLeast(?string $diet): string
    {
        $need = self::DIET_RANK[$diet] ?? 1;
        return implode(',', array_map(fn($tier) => "'$tier'", array_keys(array_filter(self::DIET_RANK, fn($rank) => $rank >= $need))));
    }

    /**
     * Flip a recipe's favourite flag
     */
    public static function toggleFavourite(int $family_id, int $id): bool
    {
        $statement = self::prepare("UPDATE recipes SET favourite = 1 - favourite WHERE id = :id AND family_id = :family_id");
        $statement->bindValue(':id', $id);
        $statement->bindValue(':family_id', $family_id);
        return $statement->execute();
    }

    /**
     * The ingredient lines of one recipe, for its form
     *
     * @return     array  rows ( name, quantity, unit )
     */
    public static function lines(int $recipe_id): array
    {
        $statement = self::prepare("SELECT ingredients.name, recipe_ingredients.quantity, recipe_ingredients.unit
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
                                           ingredients.staple, recipe_ingredients.quantity, recipe_ingredients.unit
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
     * Replace a recipe's ingredient lines with what the form sent. A blank name is skipped, an ingredient named twice
     * with the same unit is added up, with different units it is refused.
     *
     * @param      int    $recipe_id  recipe
     * @param      int    $family_id  family
     * @param      array  $rows       rows of [ name, quantity, unit ]
     *
     * @return     array  error messages, empty when saved
     */
    public static function saveLines(int $recipe_id, int $family_id, array $rows): array
    {
        $errors = [];
        $lines = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $quantity = max(0.0, (float) ($row['quantity'] ?? 0));
            $unit = substr(trim((string) ($row['unit'] ?? '')), 0, 12);
            $key = mb_strtolower($name);

            if (!isset($lines[$key])) {
                $lines[$key] = ['name' => $name, 'quantity' => $quantity, 'unit' => $unit];
            } elseif ($lines[$key]['unit'] === $unit) {
                $lines[$key]['quantity'] += $quantity;
            } else {
                $errors[] = $name . ' is listed twice with different units';
            }
        }

        if ($errors) {
            return $errors;
        }

        Application::$app->db->transaction(function () use ($recipe_id, $family_id, $lines) {
            $delete = self::prepare("DELETE FROM recipe_ingredients WHERE recipe_id = :recipe_id");
            $delete->bindValue(':recipe_id', $recipe_id);
            $delete->execute();

            $insert = self::prepare("INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit)
                                     VALUES (:recipe_id, :ingredient_id, :quantity, :unit)
                                     ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), unit = VALUES(unit)");
            foreach ($lines as $line) {
                $insert->bindValue(':recipe_id', $recipe_id);
                $insert->bindValue(':ingredient_id', Ingredient::findOrCreate($family_id, $line['name']));
                $insert->bindValue(':quantity', $line['quantity']);
                $insert->bindValue(':unit', $line['unit']);
                $insert->execute();
            }
        });

        return [];
    }
}
