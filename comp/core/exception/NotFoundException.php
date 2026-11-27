<?php 

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-15 21:30:48
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/exception/NotFoundException.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:19:41

------------------------------------------------------------------------------*/


namespace homeadmin\core\exception;


class NotFoundException extends \Exception
{
    protected $message = 'Page not found';
    protected $code = 404;
}