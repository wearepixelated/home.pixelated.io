<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/ProfileController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\User;

/**
 * You, changing your own password. Every user can; the admin sets anyone else's on the Users page.
 */
class ProfileController extends HomeController
{
    public function index(): string
    {
        return $this->render('profile/profile', ['user' => Application::$app->user]);
    }

    public function password(): string
    {
        $this->guard();
        $user = Application::$app->user;

        if (!password_verify((string) ($_POST['current'] ?? ''), $user->password)) {
            return $this->go('/profile', null, 'Your current password is not right');
        }
        $password = (string) ($_POST['password'] ?? '');
        if (strlen($password) < 8 || $password !== (string) ($_POST['passwordConfirm'] ?? '')) {
            return $this->go('/profile', null, 'The new password needs 8 characters and to match its confirmation');
        }

        User::setPassword((int) $user->id, Tools::genPassword($password));
        return $this->go('/profile', 'Password changed');
    }
}
