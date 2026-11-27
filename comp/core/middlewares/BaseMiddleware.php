<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:53:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/middlewares/BaseMiddleware.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:19:42

------------------------------------------------------------------------------*/


namespace homeadmin\core\middlewares;


abstract class BaseMiddleware
{
    abstract public function execute();
}