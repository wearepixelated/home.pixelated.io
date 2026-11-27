<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/users/user.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Dates;
use homeadmin\core\Tools;
use homeadmin\models\User;
use homeadmin\core\Ui;

$this->title = 'User';
$page_title = 'User';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Ui::csrf();
$me = (int) Application::$app->user->id === (int) $user->id;

?>
<p class="crumb"><a class="link-grow" href="/users">Users</a> / <?= Tools::e($user->fullName()); ?></p>

<div class="layout-2">
    <form class="panel form-card" method="post" action="/user">
        <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $user->id; ?>">
        <div class="form-grid">
            <div class="field"><label class="lbl" for="firstname">First name</label><input class="input" id="firstname" name="firstname" required value="<?= Tools::e($user->firstname); ?>"></div>
            <div class="field"><label class="lbl" for="lastname">Last name</label><input class="input" id="lastname" name="lastname" value="<?= Tools::e($user->lastname); ?>"></div>
            <div class="field"><label class="lbl" for="email">Email address</label><input class="input" id="email" name="email" type="email" required value="<?= Tools::e($user->email); ?>"></div>
            <div class="field">
                <label class="lbl" for="role">Role</label>
                <select class="input" id="role" name="role"><?php foreach (User::ROLES as $value => $label) { ?><option value="<?= $value; ?>"<?= $user->role === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select>
                <p class="hint">There must always be one active admin.</p>
            </div>
            <div class="field">
                <label class="switch"><input type="checkbox" name="active" value="1"<?= $user->active ? ' checked' : ''; ?>><span><b>Can sign in</b></span></label>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Save</button>
            <a class="btn ghost" href="/users">Cancel</a>
            <?php if (!$me) { ?>
                <span class="push"></span>
                <button class="btn danger" type="submit" form="user-delete" onclick="return confirm('Delete this user?');">Delete</button>
            <?php } ?>
        </div>
    </form>
    <?php if (!$me) { ?>
        <form id="user-delete" method="post" action="/user/delete"><?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $user->id; ?>"></form>
    <?php } ?>

    <div>
        <form class="panel side-card" method="post" action="/user/password">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $user->id; ?>">
            <h3>Set a new password</h3>
            <div class="field"><label class="lbl" for="pw">New password</label><input class="input" id="pw" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="field"><label class="lbl" for="pw2">Confirm</label><input class="input" id="pw2" name="passwordConfirm" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="form-actions"><button class="btn soft" type="submit">Change password</button></div>
        </form>
        <dl class="kv side-card">
            <dt>Member since</dt><dd><?= Dates::format($user->registered); ?></dd>
            <dt>Last sign in</dt><dd><?= $user->last_login ? Dates::format($user->last_login, true) : 'Never'; ?></dd>
        </dl>
    </div>
</div>
