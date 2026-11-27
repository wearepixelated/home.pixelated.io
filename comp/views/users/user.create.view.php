<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/users/user.create.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\User;

$this->title = 'New user';
$page_title = 'New user';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$controller = Application::$app->controller;

?>
<p class="crumb"><a class="link-grow" href="/users">Users</a> / New user</p>

<form class="panel form-card" method="post" action="/user/create">
    <?= $controller->csrfField(); ?>
    <div class="form-grid">
        <div class="field"><label class="lbl" for="firstname">First name</label><input class="input" id="firstname" name="firstname" required value="<?= Tools::e($user->firstname); ?>"><?= $controller->getError('firstname'); ?></div>
        <div class="field"><label class="lbl" for="lastname">Last name</label><input class="input" id="lastname" name="lastname" value="<?= Tools::e($user->lastname); ?>"></div>
        <div class="field"><label class="lbl" for="email">Email address</label><input class="input" id="email" name="email" type="email" required value="<?= Tools::e($user->email); ?>"><?= $controller->getError('email'); ?></div>
        <div class="field">
            <label class="lbl" for="role">Role</label>
            <select class="input" id="role" name="role"><?php foreach (User::ROLES as $value => $label) { ?><option value="<?= $value; ?>"<?= $user->role === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select>
        </div>
        <div class="field"><label class="lbl" for="password">Password</label><input class="input" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><?= $controller->getError('password'); ?><p class="hint">At least 8 characters.</p></div>
        <div class="field"><label class="lbl" for="passwordConfirm">Confirm password</label><input class="input" id="passwordConfirm" name="passwordConfirm" type="password" minlength="8" autocomplete="new-password" required><?= $controller->getError('passwordConfirm'); ?></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Create</button><a class="btn ghost" href="/users">Cancel</a></div>
</form>
