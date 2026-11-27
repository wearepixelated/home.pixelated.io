<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 02:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/DietNeeds.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

/**
 * What someone needs from a recipe, as independent choices that combine: gluten free, garlic free, low FODMAP.
 * ( Every recipe is vegan, so that is not a choice. ) A "need" is the key of a recipe's flag column and of a family's
 * need_* column: the three lists must stay in step. Also: setup_db.sql recipes.* and families.need_*, Recipe::flagsFor().
 */
final class DietNeeds
{
    public const LABELS = ['gluten_free' => 'Gluten free', 'garlic_free' => 'Garlic free', 'low_fodmap' => 'Low FODMAP'];

    /**
     * Only real needs, once each, in the usual order. Takes a list or a comma separated string ( a URL ).
     *
     * @return     string[]
     */
    public static function clean(mixed $needs): array
    {
        $list = is_string($needs) ? explode(',', $needs) : (array) $needs;
        return array_values(array_intersect(array_keys(self::LABELS), array_map('strval', $list)));
    }

    /**
     * The SQL that keeps only recipes meeting every need. Keys come from LABELS, never from the request.
     */
    public static function sql(array $needs, string $table = 'recipes'): string
    {
        $sql = '';
        foreach (self::clean($needs) as $need) {
            $sql .= " AND $table.$need = 1";
        }
        return $sql;
    }

    /**
     * A list of needs for a URL: "gluten_free,garlic_free"
     */
    public static function query(array $needs): string
    {
        return implode(',', self::clean($needs));
    }

    /**
     * The same list with one need switched on or off ( what a toggle chip links to )
     */
    public static function toggled(array $needs, string $need): array
    {
        $needs = self::clean($needs);
        return self::clean(in_array($need, $needs, true) ? array_diff($needs, [$need]) : [...$needs, $need]);
    }
}
