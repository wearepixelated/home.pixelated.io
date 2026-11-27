<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 03:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/PlanWeek.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\DbModel;

/**
 * What a week asks for ON TOP of what the people eating each meal need: "this week is also low FODMAP", "everyone eats vegan".
 * No row means no extra. A week is named by its first day ( Plan::weekStart ). The roll and the meal picker for any day in the week use it.
 * Extras are chip keys ( DietNeeds ): vegan, and the Diet flags.
 */
class PlanWeek extends DbModel
{
    public int $family_id = 0;
    public string $week_start = '';
    public string $eats = 'everything';
    public int $need_gluten_free = 0;
    public int $need_garlic_free = 0;
    public int $need_allium_free = 0;
    public int $need_low_fodmap = 0;

    public static function tableName(): string
    {
        return 'plan_weeks';
    }

    public function attributes(): array
    {
        return ['family_id', 'week_start', 'eats', 'need_gluten_free', 'need_garlic_free', 'need_allium_free', 'need_low_fodmap'];
    }

    public function assigners(): array
    {
        return ['family_id', 'week_start'];
    }

    /**
     * The extras of a week, as chip keys ( none when the week has no row )
     *
     * @return     string[]
     */
    public static function extras(int $family_id, string $week_start): array
    {
        $row = self::get(['family_id' => $family_id, 'week_start' => $week_start]);
        if (!$row) {
            return [];
        }
        $keys = $row->eats === 'vegan' ? ['vegan'] : [];
        foreach (array_keys(Diet::FLAGS) as $flag) {
            if ((int) $row->{'need_' . $flag} === 1) {
                $keys[] = $flag;
            }
        }
        return $keys;
    }

    /**
     * Switch one extra on or off for a week
     */
    public static function toggle(int $family_id, string $week_start, string $key): void
    {
        if (!isset(DietNeeds::LABELS[$key])) {
            return;
        }
        $now = DietNeeds::toggled(self::extras($family_id, $week_start), $key);
        $need = DietNeeds::toNeed($now);

        $statement = self::prepare("INSERT INTO plan_weeks (family_id, week_start, eats, need_gluten_free, need_garlic_free, need_allium_free, need_low_fodmap)
                                    VALUES (:family_id, :week_start, :eats, :need_gluten_free, :need_garlic_free, :need_allium_free, :need_low_fodmap)
                                    ON DUPLICATE KEY UPDATE eats = VALUES(eats), need_gluten_free = VALUES(need_gluten_free), need_garlic_free = VALUES(need_garlic_free),
                                                            need_allium_free = VALUES(need_allium_free), need_low_fodmap = VALUES(need_low_fodmap)");
        $statement->bindValue(':family_id', $family_id);
        $statement->bindValue(':week_start', $week_start);
        $statement->bindValue(':eats', $need['eats']);
        foreach (array_keys(Diet::FLAGS) as $flag) {
            $statement->bindValue(':need_' . $flag, (int) $need[$flag]);
        }
        $statement->execute();
    }

    /**
     * Take a week's extras away
     */
    public static function reset(int $family_id, string $week_start): void
    {
        self::delete(['family_id' => $family_id, 'week_start' => $week_start]);
    }
}
