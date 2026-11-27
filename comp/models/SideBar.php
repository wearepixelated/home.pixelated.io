<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:59:17
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/SideBar.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;

/**
 * The navigation. A fixed list: it is one household, so there is nothing to look up.
 * Four everyday tabs always show, everything else lives under More ( the Admin group for admins only ).
 */
final class SideBar
{
    /** [ label, url, other first url segments that belong to it ] */
    private const PRIMARY = [
        ['Today', '', []],
        ['Planner', 'planner', []],
        ['Recipes', 'recipes', ['recipe']],
        ['Shopping', 'shopping', []],
    ];

    private const MORE = [
        ['header' => 'Household', 'admin' => false, 'pages' => [['Away', 'absences', []], ['Ingredients', 'ingredients', []]]],
        ['header' => 'Admin', 'admin' => true, 'pages' => [['People', 'people', []], ['Users', 'users', ['user']]]],
        ['header' => 'You', 'admin' => false, 'pages' => [['Profile', 'profile', []], ['Sign out', 'logout', []]]],
    ];

    /**
     * @return     array  [ 'primary' => pages, 'more' => groups of [ header, pages ] this user may see ]
     */
    public static function menu(): array
    {
        $is_admin = Application::$app->user?->role === 'admin';
        return [
            'primary' => self::PRIMARY,
            'more' => array_values(array_filter(self::MORE, fn($group) => !$group['admin'] || $is_admin)),
        ];
    }
}
