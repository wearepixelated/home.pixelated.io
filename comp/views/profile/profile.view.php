<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/profile/profile.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\User;

$this->title = 'Profile';
$page_title = 'Profile';
$page_sub = Tools::e($user->fullName()) . ', ' . Tools::e(strtolower(User::ROLES[$user->role])) . '.';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

?>
<form class="panel form-card" method="post" action="/profile/password">
    <?= Application::$app->controller->csrfField(); ?>
    <h3>Change your password</h3>
    <div class="form-grid">
        <div class="field"><label class="lbl" for="current">Current password</label><input class="input" id="current" name="current" type="password" autocomplete="current-password" required></div>
        <div class="field"><label class="lbl" for="password">New password</label><input class="input" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><p class="hint">At least 8 characters.</p></div>
        <div class="field"><label class="lbl" for="passwordConfirm">Confirm new password</label><input class="input" id="passwordConfirm" name="passwordConfirm" type="password" minlength="8" autocomplete="new-password" required></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Change password</button></div>
</form>
