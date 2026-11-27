<?php 

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-15 21:30:48
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/exception/ForbiddenException.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:19:41

------------------------------------------------------------------------------*/


namespace homeadmin\core\exception;


class ForbiddenException extends \Exception
{
    public function __construct(string $message = 'You don\'t have permission to access this page')
    {
        parent::__construct($message, 403);
    }
}