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
 * The diet CHIPS a page shows ( vegan, gluten free, no garlic, no alliums, low FODMAP ) as a list of keys, and how that list
 * becomes a Diet need. Chips are for filtering and for a week's extras; what each person needs is stored on the person.
 * The labels come from Diet::FLAGS, so there is one list.
 */
final class DietNeeds
{
    public const LABELS = ['vegan' => 'Vegan'] + Diet::FLAGS;

    /**
     * A chip list as a Diet need: "vegan" means vegan recipes, the rest are the flags
     *
     * @param      string[]  $keys  chip keys
     */
    public static function toNeed(array $keys): array
    {
        $keys = self::clean($keys);
        $row = ['eats' => in_array('vegan', $keys, true) ? 'vegan' : 'everything'];
        foreach (array_keys(Diet::FLAGS) as $flag) {
            $row[$flag] = in_array($flag, $keys, true);
        }
        return Diet::make($row);
    }

    /**
     * A Diet need as chips ( the strictest level is "vegan" or nothing: it is the only level that is a chip )
     *
     * @return     string[]
     */
    public static function fromNeed(array $need): array
    {
        $keys = $need['eats'] === 'vegan' ? ['vegan'] : [];
        foreach (array_keys(Diet::FLAGS) as $flag) {
            if (!empty($need[$flag]) || in_array($flag, $need['tags'] ?? [], true)) {
                $keys[] = $flag;
            }
        }
        return $keys;
    }

    /**
     * Only real keys, once each, in the usual order. Takes a list or a comma separated string ( a URL ).
     *
     * @return     string[]
     */
    public static function clean(mixed $needs): array
    {
        $list = is_string($needs) ? explode(',', $needs) : (array) $needs;
        return array_values(array_intersect(array_keys(self::LABELS), array_map('strval', $list)));
    }

    /**
     * A list of keys for a URL: "gluten_free,garlic_free"
     */
    public static function query(array $needs): string
    {
        return implode(',', self::clean($needs));
    }

    /**
     * The same list with one key switched on or off ( what a toggle chip links to )
     */
    public static function toggled(array $needs, string $need): array
    {
        $needs = self::clean($needs);
        return self::clean(in_array($need, $needs, true) ? array_diff($needs, [$need]) : [...$needs, $need]);
    }
}
