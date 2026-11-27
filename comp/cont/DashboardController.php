<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/DashboardController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\models\Absence;
use homeadmin\models\ShoppingItem;
use homeadmin\models\planning\Plan;

class DashboardController extends HomeController
{
    /** Days after today that are shown: tomorrow, then the seven after it */
    private const AHEAD = 8;

    public function index(): string
    {
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        // tomorrow and the seven days after it, shown below today
        $last = date('Y-m-d', strtotime('+' . self::AHEAD . ' days'));

        return $this->render('dashboard/dashboard', Plan::view($this->family(), $today, $last) + [
            'today' => $today,
            'tomorrow' => $tomorrow,
            'upcoming' => Plan::dates($tomorrow, $last),
            // not 'absences': Plan::view() already returns that key ( rows without names ) and the left side of + wins
            'away' => Absence::upcoming($this->family()),
            'shop' => ShoppingItem::counts($this->family()),
            'times' => \homeadmin\models\Family::current()->mealTimes(),
            'now' => new \DateTimeImmutable('now'),
        ]);
    }
}
