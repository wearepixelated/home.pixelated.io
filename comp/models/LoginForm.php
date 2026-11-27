<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:58:48
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/LoginForm.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-04-08 07:29:59

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\Model;

/** @package homeadmin\models */
class LoginForm extends Model
{
    public string $email = '';
    public ?string $password = '';

    /**
     * Set the table column rules
     *
     * @return     array  Matching allowed
     */
    public function rules(): array
    {
        return [
            'email' => [self::RULE_REQUIRED],
            'password' => [self::RULE_REQUIRED],
        ];
    }

    /**
     * Set the form labels
     *
     * @return     array  labels list
     */
    public function labels(): array
    {
        return [
            'email' => 'Your Email address',
            'password' => 'Password'
        ];
    }

    /**
     * Log a user in
     *
     * @return     bool  login success
     */
    public function login(): bool
    {
        $user = User::get(['email' => $this->email, 'active' => 1]);
        if (!$user) {
            $this->addError('email', 'Username or Password is incorrect.');
            return false;
        }

        if (!password_verify($this->password, $user->password)) {
            $this->addError('email', 'Username or Password is incorrect.');
            return false;
        }

        return Application::$app->login($user);
    }
}