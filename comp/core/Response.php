<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:55:51
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Response.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-08 21:30:34

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/** @package homeadmin\core */
class Response
{
    public function statusCode(int $code)
    {
        http_response_code($code);
    }

    public function redirect($url)
    {
        header("Location: $url");
    }
}