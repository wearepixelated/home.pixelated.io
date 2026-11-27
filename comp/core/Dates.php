<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-23 09:20:42
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Dates.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2024-10-11 08:50:11

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use homeadmin\models\users\UserSubs;

/** @package homeadmin\core */
class Dates
{

    /**
     * Formats a date
     *
     * @param      string  $date   The date
     * @param      bool    $time   The time
     *
     * @return     string  formatted date string
     */
    public static function format($date, $time = false): string
    {

        if($date && ( $date != '0000-00-00 00:00:00') ){
            if($time){
                return date('jS M y H:i:s', strtotime($date));
            }else{
                return date('D jS M Y', strtotime($date));
            }
        } 

        return '-';

    }

}