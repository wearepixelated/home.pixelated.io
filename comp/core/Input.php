<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-01 18:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Input.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/**
 * Reading values out of form input. It takes a plain array ( $_POST, or a test's ), never a global, so a model can
 * turn a form into itself without a controller.
 */
final class Input
{
    /**
     * A trimmed text field, cut to $max characters ( blank when missing or not text )
     */
    public static function text(array $source, string $key, int $max = 255): string
    {
        $value = $source[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    /**
     * Whole minutes from a field ( 0 to a day ), or null when blank
     */
    public static function minutes(array $source, string $key): ?int
    {
        $value = self::text($source, $key, 4);
        return $value === '' ? null : max(0, min(1440, (int) $value));
    }
}
