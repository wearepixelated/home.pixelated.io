<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/User.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\UserModel;

/** @package homeadmin\models */
class User extends UserModel
{
    public const ROLES = ['admin' => 'Admin', 'user' => 'User'];

    public int $id = 0;
    public int $family_id = 0;
    public string $firstname = '';
    public string $lastname = '';
    public string $email = '';
    public string $password = '';
    public string $passwordConfirm = '';
    public string $role = 'user';
    public int $active = 1;
    public string|null $session_id = null;

    public mixed $last_login = null;
    public mixed $registered = null;

    public static function tableName(): string
    {
        return 'users';
    }

    /**
     * Columns written by create(). Editing a user goes through saveDetails() so a blank password never overwrites one.
     */
    public function attributes(): array
    {
        return ['family_id', 'firstname', 'lastname', 'email', 'password', 'role', 'active', 'session_id'];
    }

    public function labels(): array
    {
        return [
            'firstname' => 'First name',
            'lastname' => 'Last name',
            'email' => 'Email',
            'password' => 'Password',
            'passwordConfirm' => 'Password confirm',
        ];
    }

    public function rules()
    {
        return [
            'firstname' => [self::RULE_REQUIRED],
            'email' => [self::RULE_REQUIRED, self::RULE_EMAIL, [self::RULE_UNIQUE, 'class' => self::class]],
            'password' => [self::RULE_REQUIRED, [self::RULE_MIN, 'min' => 8]],
            'passwordConfirm' => [[self::RULE_MATCH, 'match' => 'password']],
        ];
    }

    public function assigners(): array
    {
        return ['id'];
    }

    public function getFirstName(): string
    {
        return $this->firstname !== '' ? $this->firstname : 'Guest';
    }

    public function fullName(): string
    {
        return trim($this->firstname . ' ' . $this->lastname);
    }

    /**
     * Everyone who can sign in to this family, admins first
     *
     * @return     array  user rows, 100 at most ( a household )
     */
    public static function forFamily(int $family_id): array
    {
        $statement = self::prepare("SELECT * FROM users WHERE family_id = :family_id ORDER BY role ASC, firstname ASC LIMIT 100");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return $statement->fetchAll(\PDO::FETCH_OBJ);
    }

    /**
     * Save the editable details of a user, never the password
     *
     * @return     bool  saved
     */
    public function saveDetails(): bool
    {
        $statement = self::prepare("UPDATE users SET firstname = :firstname, lastname = :lastname, email = :email, role = :role, active = :active
                                    WHERE id = :id AND family_id = :family_id");
        foreach (['firstname', 'lastname', 'email', 'role', 'active', 'id', 'family_id'] as $field) {
            $statement->bindValue(":$field", $this->{$field});
        }
        return $statement->execute();
    }

    /**
     * Store a new password hash for a user
     */
    public static function setPassword(int $id, string $hash): bool
    {
        $statement = self::prepare("UPDATE users SET password = :password WHERE id = :id");
        $statement->bindValue(':password', $hash);
        $statement->bindValue(':id', $id);
        return $statement->execute();
    }

    /**
     * How many active admins are there. The last one can never be demoted, switched off or deleted.
     */
    public static function activeAdmins(int $family_id): int
    {
        $statement = self::prepare("SELECT COUNT(*) FROM users WHERE family_id = :family_id AND role = 'admin' AND active = 1");
        $statement->bindValue(':family_id', $family_id);
        $statement->execute();
        return (int) $statement->fetch(\PDO::FETCH_COLUMN);
    }

    /**
     * Record a login: stamp last_login and the session
     */
    public function updateSessionId(): int
    {
        $statement = self::prepare("UPDATE users SET session_id = :session_id, last_login = NOW() WHERE id = :id");
        $statement->bindValue(':session_id', session_id());
        $statement->bindValue(':id', $this->id);
        $statement->execute();
        $this->session_id = session_id();
        return $statement->rowCount();
    }
}
