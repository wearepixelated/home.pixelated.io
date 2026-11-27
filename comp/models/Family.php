<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/Family.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\db\DbModel;

/**
 * The household. A signed in user belongs to one family and every query is scoped to it.
 */
class Family extends DbModel
{
    public int $id = 0;
    public string $name = '';
    public int $repeat_gap = 7;
    public int $need_gluten_free = 1;
    public int $need_garlic_free = 1;
    public int $need_low_fodmap = 0;
    public string $lunch_time = '12:00:00';
    public string $dinner_time = '17:00:00';

    public static function tableName(): string
    {
        return 'families';
    }

    public function attributes(): array
    {
        return ['name', 'repeat_gap', 'need_gluten_free', 'need_garlic_free', 'need_low_fodmap', 'lunch_time', 'dinner_time'];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function labels(): array
    {
        return ['name' => 'Family name', 'repeat_gap' => 'Days before a recipe repeats'];
    }

    public function rules()
    {
        return [
            'name' => [self::RULE_REQUIRED, [self::RULE_MAX, 'max' => 80]],
        ];
    }

    /**
     * What this household needs from its recipes ( DietNeeds keys ), the default for the roll and for "Suits us"
     *
     * @return     string[]
     */
    public function needs(): array
    {
        return DietNeeds::clean(array_keys(array_filter(array_combine(array_keys(DietNeeds::LABELS), array_map(fn($need) => $this->{'need_' . $need}, array_keys(DietNeeds::LABELS))))));
    }

    /**
     * The meal times as the pure class wants them ( \"HH:MM\" by slot )
     */
    public function mealTimes(): \homeadmin\models\planning\MealTimes
    {
        return new \homeadmin\models\planning\MealTimes(['lunch' => $this->lunch_time, 'dinner' => $this->dinner_time]);
    }

    /**
     * The signed in user's family id, the scope for every other query
     */
    public static function id(): int
    {
        return (int) Application::$app->user->family_id;
    }

    /**
     * The signed in user's family, loaded once per request
     */
    public static function current(): ?self
    {
        static $family = null;
        return $family ??= self::get(['id' => self::id()]) ?: null;
    }
}
