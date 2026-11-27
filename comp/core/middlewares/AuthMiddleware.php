<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:52:21
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/middlewares/AuthMiddleware.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2023-09-01 08:58:05

------------------------------------------------------------------------------*/

namespace homeadmin\core\middlewares;


use homeadmin\core\Application;
use homeadmin\core\exception\ForbiddenException;


class AuthMiddleware extends BaseMiddleware
{
    protected array $actions = [];


    public function __construct($actions = [])
    {
        $this->actions = $actions;
    }

    public function execute()
    {
        if (Application::isGuest() && Application::$app->controller->action != 'login' ) {
            header('Location: /login');
            exit();
        }elseif (empty($this->actions) || in_array(Application::$app->controller->action, $this->actions)) {
            throw new ForbiddenException();
        }
    }
}
