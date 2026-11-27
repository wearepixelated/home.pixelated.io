<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/users/UsersController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont\users;

use homeadmin\cont\HomeController;
use homeadmin\core\Application;
use homeadmin\core\middlewares\AdminMiddleware;
use homeadmin\core\Tools;
use homeadmin\models\User;

/**
 * Logins ( admin only ). A login is not a person who eats: link one on the People page if you want to.
 * The last active admin can never be demoted, switched off or deleted.
 */
class UsersController extends HomeController
{
    public function __construct()
    {
        $this->registerMiddleware(new AdminMiddleware());
    }

    public function index(): string
    {
        return $this->render('users/users', ['users' => User::forFamily($this->family())]);
    }

    public function get(): string
    {
        $user = User::get(['id' => $this->int('id'), 'family_id' => $this->family()]);
        if (!$user) {
            return $this->go('/users', null, 'That user could not be found');
        }
        return $this->render('users/user', ['user' => $user]);
    }

    public function getCreate(): string
    {
        return $this->render('users/user.create', ['user' => new User()]);
    }

    public function create(): string
    {
        $this->guard();

        $user = new User();
        $user->family_id = $this->family();
        $user->firstname = $this->text('firstname', 60);
        $user->lastname = $this->text('lastname', 60);
        $user->email = $this->text('email', 190);
        $user->role = $this->role();
        $user->password = (string) ($_POST['password'] ?? '');
        $user->passwordConfirm = (string) ($_POST['passwordConfirm'] ?? '');

        if (!$user->validate()) {
            $this->setErrors($user->getErrors());
            $user->password = $user->passwordConfirm = '';
            return $this->render('users/user.create', ['user' => $user]);
        }

        $user->password = Tools::genPassword($user->password);
        $id = $user->create();
        return $this->go('/user?id=' . $id, 'User created');
    }

    public function update(): string
    {
        $this->guard();
        $user = User::get(['id' => $this->int('id'), 'family_id' => $this->family()]);
        if (!$user) {
            return $this->go('/users', null, 'That user could not be found');
        }

        $user->firstname = $this->text('firstname', 60);
        $user->lastname = $this->text('lastname', 60);
        $user->email = $this->text('email', 190);
        $user->role = $this->role();
        $user->active = (int) isset($_POST['active']);

        if ($user->firstname === '' || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return $this->go('/user?id=' . $user->id, null, 'A first name and a real email address are needed');
        }

        $taken = User::get(['email' => $user->email]);
        if ($taken && (int) $taken->id !== (int) $user->id) {
            return $this->go('/user?id=' . $user->id, null, 'That email address is already used');
        }

        $was = User::get(['id' => $user->id]);
        $loses_admin = $was->role === 'admin' && $was->active && ($user->role !== 'admin' || !$user->active);
        if ($loses_admin && User::activeAdmins($this->family()) < 2) {
            return $this->go('/user?id=' . $user->id, null, 'There must always be one active admin');
        }
        if ((int) $user->id === (int) Application::$app->user->id && !$user->active) {
            return $this->go('/user?id=' . $user->id, null, 'You cannot switch yourself off');
        }

        $user->saveDetails();
        return $this->go('/user?id=' . $user->id, 'User saved');
    }

    public function password(): string
    {
        $this->guard();
        $user = User::get(['id' => $this->int('id'), 'family_id' => $this->family()]);
        if (!$user) {
            return $this->go('/users', null, 'That user could not be found');
        }

        $password = (string) ($_POST['password'] ?? '');
        if (strlen($password) < 8 || $password !== (string) ($_POST['passwordConfirm'] ?? '')) {
            return $this->go('/user?id=' . $user->id, null, 'The password needs 8 characters and to match its confirmation');
        }

        User::setPassword((int) $user->id, Tools::genPassword($password));
        return $this->go('/user?id=' . $user->id, 'Password changed');
    }

    public function delete(): string
    {
        $this->guard();
        $user = User::get(['id' => $this->int('id'), 'family_id' => $this->family()]);
        if (!$user) {
            return $this->go('/users', null, 'That user could not be found');
        }
        if ((int) $user->id === (int) Application::$app->user->id) {
            return $this->go('/user?id=' . $user->id, null, 'You cannot delete yourself');
        }
        if ($user->role === 'admin' && $user->active && User::activeAdmins($this->family()) < 2) {
            return $this->go('/user?id=' . $user->id, null, 'There must always be one active admin');
        }

        User::delete(['id' => $user->id, 'family_id' => $this->family()]);
        return $this->go('/users', 'User removed');
    }

    private function role(): string
    {
        return isset(User::ROLES[$this->text('role', 5)]) ? $this->text('role', 5) : 'user';
    }
}
