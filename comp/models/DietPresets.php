<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-01 22:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/DietPresets.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\db\FamilyModel;

/**
 * The diet buttons on a person ( gluten free, no garlic, no alliums, low FODMAP ): what each one selects, and pressing it.
 * A button does not store a rule. It puts every ingredient it selects into the person's avoid list ( person_avoids ) with its own reason,
 * so the person can take any one back out ( red onion ) and what they avoid is always a plain, visible list. Pressing it again clears only its own reason.
 * Also: person_avoids.reasons in setup_db.sql, and Person::need() which turns the rows into a Diet need.
 */
final class DietPresets extends FamilyModel
{
    /**
     * preset => label, the reason it stores, the ingredients it selects ( a condition on the ingredients table, as i ), the diet flag it shows as
     * The FODMAP ones are dose based ( see Diet::avoidEntry ), the others count at any amount.
     */
    public const PRESETS = [
        'gluten_free' => ['label' => 'Gluten free', 'reason' => 'gluten', 'where' => 'i.gluten = 1', 'flag' => 'gluten_free'],
        'garlic_free' => ['label' => 'No garlic', 'reason' => 'garlic', 'where' => "i.allium = 'garlic'", 'flag' => 'garlic_free'],
        'allium_free' => ['label' => 'No alliums', 'reason' => 'allium', 'where' => "i.allium <> 'none'", 'flag' => 'allium_free'],
        'fodmap_high' => ['label' => 'Low FODMAP', 'reason' => 'fodmap', 'where' => "i.fodmap = 'high'", 'flag' => 'low_fodmap'],
        'fodmap_moderate' => ['label' => 'and the moderate ones', 'reason' => 'fodmap_mod', 'where' => "i.fodmap = 'moderate'", 'flag' => 'low_fodmap'],
    ];

    /** Every reason a row can have, in the column's order ( a SET is stored as bits in this order ). Also: person_avoids.reasons. */
    public const REASONS = ['manual', 'gluten', 'garlic', 'allium', 'fodmap', 'fodmap_mod'];

    /** The fix flag ( ingredient_fixes.flag ) each reason is cured by. A hand picked one has none. */
    public const FIX_FLAG = ['gluten' => 'gluten', 'garlic' => 'garlic', 'allium' => 'allium', 'fodmap' => 'fodmap', 'fodmap_mod' => 'fodmap'];

    public static function tableName(): string
    {
        return 'person_avoids';
    }

    public function attributes(): array
    {
        return [];
    }

    public function assigners(): array
    {
        return [];
    }

    /**
     * Put every ingredient a preset selects into a person's avoid list, with the preset's reason ( one already there just gains the reason )
     *
     * @return     int  ingredients now carrying the reason
     */
    public static function apply(int $family_id, int $person_id, string $preset): int
    {
        if (!isset(self::PRESETS[$preset])) {
            return 0;
        }
        $p = self::PRESETS[$preset];
        self::query($family_id, "INSERT INTO person_avoids (person_id, ingredient_id, reasons)
                                 SELECT people.id, i.id, :reason FROM people JOIN ingredients i ON i.family_id = people.family_id
                                 WHERE people.id = :person_id AND {family:people} AND {$p['where']}
                                 ON DUPLICATE KEY UPDATE reasons = reasons | VALUES(reasons)", ['reason' => $p['reason'], 'person_id' => $person_id]);
        return self::count($family_id, $person_id, $p['reason']);
    }

    /**
     * Take a preset's reason off every ingredient of a person, and drop the ones with no reason left
     */
    public static function clear(int $family_id, int $person_id, string $preset): void
    {
        if (!isset(self::PRESETS[$preset])) {
            return;
        }
        $bit = 1 << array_search(self::PRESETS[$preset]['reason'], self::REASONS, true);
        self::query($family_id, "UPDATE person_avoids pa JOIN people ON people.id = pa.person_id
                                 SET pa.reasons = pa.reasons & ~:bit WHERE pa.person_id = :person_id AND {family:people}", ['bit' => $bit, 'person_id' => $person_id]);
        self::query($family_id, "DELETE pa FROM person_avoids pa JOIN people ON people.id = pa.person_id
                                 WHERE pa.person_id = :person_id AND pa.reasons = 0 AND {family:people}", ['person_id' => $person_id]);
    }

    /**
     * How many of each preset's ingredients each person has selected
     *
     * @param      int[]  $person_ids
     *
     * @return     array  person id => preset => [ selected, of ]
     */
    public static function state(int $family_id, array $person_ids): array
    {
        $out = [];
        $total = [];
        foreach (self::PRESETS as $preset => $p) {
            $total[$preset] = (int) self::query($family_id, "SELECT COUNT(*) FROM ingredients i WHERE {family:i} AND {$p['where']}")->fetch(\PDO::FETCH_COLUMN);
        }
        foreach ($person_ids as $person_id) {
            foreach (self::PRESETS as $preset => $p) {
                $out[(int) $person_id][$preset] = [self::count($family_id, (int) $person_id, $p['reason'], $p['where']), $total[$preset]];
            }
        }
        return $out;
    }

    /**
     * Ingredients in a person's list with a reason ( and, when $where is given, that a preset selects )
     */
    private static function count(int $family_id, int $person_id, string $reason, ?string $where = null): int
    {
        return (int) self::query($family_id, "SELECT COUNT(*) FROM person_avoids pa JOIN people ON people.id = pa.person_id JOIN ingredients i ON i.id = pa.ingredient_id
                                              WHERE pa.person_id = :person_id AND {family:people} AND FIND_IN_SET(:reason, pa.reasons)" . ($where ? " AND $where" : ''),
                                         ['person_id' => $person_id, 'reason' => $reason])->fetch(\PDO::FETCH_COLUMN);
    }
}
