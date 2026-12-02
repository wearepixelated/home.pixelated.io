<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 15:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/MealPlate.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;

/**
 * The plate a person has for one planned meal ( the child line under the family meal ). The data access for meal_plan_plates and nothing else.
 * plate_id NULL means the person shares the family meal; locked means it was chosen by hand, so a roll leaves it alone.
 */
class MealPlate extends FamilyModel
{
    public int $meal_plan_id = 0;
    public int $person_id = 0;
    public int $family_id = 0;
    public ?int $plate_id = null;
    public int $locked = 0;

    public static function tableName(): string
    {
        return 'meal_plan_plates';
    }

    public function attributes(): array
    {
        return ['meal_plan_id', 'person_id', 'family_id', 'plate_id', 'locked'];
    }

    /**
     * Who has which plate between two dates, inclusive
     *
     * @return     array  "Y-m-d|slot" => [ person id => [ plate_id ( or null: shares the meal ), locked ] ]
     */
    public static function between(int $family_id, string $from, string $to): array
    {
        $rows = self::query($family_id, "SELECT meal_plan.plan_date, meal_plan.slot, meal_plan_plates.person_id, meal_plan_plates.plate_id, meal_plan_plates.locked
                                         FROM meal_plan_plates
                                         JOIN meal_plan ON meal_plan.id = meal_plan_plates.meal_plan_id
                                         WHERE {family} AND meal_plan.plan_date BETWEEN :from_date AND :to_date
                                         LIMIT 2000", ['from_date' => $from, 'to_date' => $to])->fetchAll(\PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $row) {
            $out[$row['plan_date'] . '|' . $row['slot']][(int) $row['person_id']] = ['plate_id' => $row['plate_id'] === null ? null : (int) $row['plate_id'], 'locked' => (int) $row['locked']];
        }
        return $out;
    }

    /**
     * Give a person a plate for a meal ( or null: they share the family meal ). The meal, the person and the plate must all be this family's.
     */
    public static function give(int $family_id, int $meal_plan_id, int $person_id, ?int $plate_id, bool $locked): bool
    {
        // :family_id is the value stored; the plate is only used when it is this family's ( else the row holds null )
        return (bool) self::query($family_id, "INSERT INTO meal_plan_plates (meal_plan_id, person_id, family_id, plate_id, locked)
                                    SELECT meal_plan.id, people.id, :family_id, plates.id, :locked
                                    FROM meal_plan
                                    JOIN people ON people.id = :person_id AND {family:people}
                                    LEFT JOIN plates ON plates.id = :plate_id AND {family:plates}
                                    WHERE meal_plan.id = :meal_plan_id AND {family:meal_plan}
                                    ON DUPLICATE KEY UPDATE plate_id = VALUES(plate_id), locked = VALUES(locked)",
                                  ['family_id' => $family_id, 'locked' => (int) $locked, 'person_id' => $person_id, 'plate_id' => $plate_id, 'meal_plan_id' => $meal_plan_id]);
    }

    /**
     * Take a person's plate off a meal ( so a roll can pick another )
     */
    public static function remove(int $family_id, int $meal_plan_id, int $person_id): bool
    {
        return (bool) self::query($family_id, "DELETE FROM meal_plan_plates WHERE {family} AND meal_plan_id = :meal_plan_id AND person_id = :person_id",
                                  ['meal_plan_id' => $meal_plan_id, 'person_id' => $person_id]);
    }
}
