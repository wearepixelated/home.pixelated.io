<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:56:59
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/UserModel.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2022-08-12 10:08:23

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use homeadmin\core\db\DbModel;

/** @package homeadmin\core */
abstract class UserModel extends DbModel
{
    abstract public function updateSessionId(): int;
}