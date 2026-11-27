<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 20:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/MealPlan.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\DbModel;

/**
 * Two meals a day, lunch and dinner. One row per date and slot.
 */
class MealPlan extends DbModel
{
    public const SLOTS = ['lunch' => 'Lunch', 'dinner' => 'Dinner'];

    public int $id = 0;
    public int $family_id = 0;
    public string $plan_date = '';
    public string $slot = 'dinner';
    public ?int $recipe_id = null;
    public int $locked = 0;

    public static function tableName(): string
    {
        return 'meal_plan';
    }

    public function attributes(): array
    {
        return ['family_id', 'plan_date', 'slot', 'recipe_id', 'locked'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    /**
     * The plan between two dates, inclusive
     *
     * @return     array  "Y-m-d|slot" => row ( id, plan_date, slot, recipe_id, locked, recipe_name )
     */
    public static function between(int $family_id, string $from, string $to): array
    {
        $statement = self::prepare("SELECT meal_plan.id, meal_plan.plan_date, meal_plan.slot, meal_plan.recipe_id, meal_plan.locked, recipes.name AS recipe_name, recipes.image AS recipe_image, recipes.image_credit AS recipe_credit, recipes.diet AS recipe_diet,
                                           recipes.animal AS recipe_animal, recipes.gluten_free AS recipe_gluten_free, recipes.garlic_free AS recipe_garlic_free, recipes.allium_free AS recipe_allium_free, recipes.low_fodmap AS recipe_low_fodmap
                                    FROM meal_plan
                                    LEFT JOIN recipes ON recipes.id = meal_plan.recipe_id
                                    WHERE meal_plan.family_id = :family_id AND meal_plan.plan_date BETWEEN :from_date AND :to_date
                                    LIMIT 800");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':from_date', $from);
        $statement->bindValue(':to_date', $to);
        $statement->execute();

        $out = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $out[$row['plan_date'] . '|' . $row['slot']] = $row;
        }
        return $out;
    }

    /**
     * Put a recipe in a slot ( or clear it with null ), keeping or setting its lock. Checks the recipe is this family's.
     */
    public static function place(int $family_id, string $date, string $slot, ?int $recipe_id, bool $locked): bool
    {
        if (!isset(self::SLOTS[$slot])) {
            return false;
        }

        $statement = self::prepare("INSERT INTO meal_plan (family_id, plan_date, slot, recipe_id, locked)
                                    SELECT :family_id, :plan_date, :slot, recipes.id, :locked
                                    FROM (SELECT :recipe_id AS id) AS wanted
                                    LEFT JOIN recipes ON recipes.id = wanted.id AND recipes.family_id = :recipe_family_id
                                    ON DUPLICATE KEY UPDATE recipe_id = VALUES(recipe_id), locked = VALUES(locked)");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':plan_date', $date);
        $statement->bindValue(':slot', $slot);
        $statement->bindValue(':locked', (int) $locked);
        $statement->bindValue(':recipe_id', $recipe_id, $recipe_id === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':recipe_family_id', $family_id);
        return $statement->execute();
    }

    /**
     * Lock a day's meals, or unlock them if they are all locked already. Only a slot that holds a recipe can be locked.
     *
     * @return     bool  true when the day ended up locked
     */
    public static function toggleDayLock(int $family_id, string $date): bool
    {
        $statement = self::prepare("SELECT COUNT(*) AS planned, COALESCE(SUM(locked), 0) AS locked_count FROM meal_plan
                                    WHERE family_id = :family_id AND plan_date = :plan_date AND recipe_id IS NOT NULL");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':plan_date', $date);
        $statement->execute();
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        $lock = (int) $row['planned'] > 0 && (int) $row['locked_count'] < (int) $row['planned'];

        $update = self::prepare("UPDATE meal_plan SET locked = :locked
                                 WHERE family_id = :family_id AND plan_date = :plan_date AND recipe_id IS NOT NULL");
        $update->bindValue(':locked', (int) $lock);
        $update->bindValue(':family_id', $family_id);
        $update->bindValue(':plan_date', $date);
        $update->execute();
        return $lock;
    }

    /**
     * Empty every unlocked slot in a range
     *
     * @return     int  slots cleared
     */
    public static function clearRange(int $family_id, string $from, string $to): int
    {
        $statement = self::prepare("DELETE FROM meal_plan WHERE family_id = :family_id AND plan_date BETWEEN :from_date AND :to_date AND locked = 0");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':from_date', $from);
        $statement->bindValue(':to_date', $to);
        $statement->execute();
        return $statement->rowCount();
    }

    /**
     * Lock every planned meal in a range ( what a finished shop has bought for ), so a roll leaves them alone
     *
     * @return     int  meals locked
     */
    public static function lockRange(int $family_id, string $from, string $to): int
    {
        $statement = self::prepare("UPDATE meal_plan SET locked = 1 WHERE family_id = :family_id AND plan_date BETWEEN :from_date AND :to_date AND recipe_id IS NOT NULL AND locked = 0");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':from_date', $from);
        $statement->bindValue(':to_date', $to);
        $statement->execute();
        return $statement->rowCount();
    }

    /**
     * Recipes already in the plan in a window, so the roll can keep its gap across the edges of the range
     *
     * @return     array  rows ( date, recipe_id )
     */
    public static function recipesBetween(int $family_id, string $from, string $to): array
    {
        $statement = self::prepare("SELECT plan_date AS date, recipe_id FROM meal_plan
                                    WHERE family_id = :family_id AND plan_date BETWEEN :from_date AND :to_date AND recipe_id IS NOT NULL LIMIT 800");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':from_date', $from);
        $statement->bindValue(':to_date', $to);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }
}
