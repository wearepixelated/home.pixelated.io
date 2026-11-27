<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 18:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/middlewares/AdminMiddleware.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core\middlewares;

use homeadmin\core\Application;
use homeadmin\core\exception\ForbiddenException;

/**
 * Keep a controller for admins only. The only two roles are admin and user, a user can do
 * everything in the household except manage users and the family itself.
 */
class AdminMiddleware extends BaseMiddleware
{
    /**
     * @throws     ForbiddenException  not an admin
     */
    public function execute()
    {
        if (Application::isGuest()) {
            header('Location: /login');
            exit();
        }

        if (Application::$app->user->role !== 'admin') {
            if (Application::$app->request->isJson()) {
                http_response_code(403);
                echo json_encode(['fail', 'Only an admin can do that']);
                exit();
            }
            throw new ForbiddenException('Only an admin can do that');
        }
    }
}
