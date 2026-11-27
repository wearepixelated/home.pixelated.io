<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/profile/profile.view.php
 * @Project: home.pixelated.io

 * You: who you are here, how the app looks for you, and your password.
 * Needs: $user, $person ( the household member this login is, or null ).

------------------------------------------------------------------------------*/

use homeadmin\core\Tools;
use homeadmin\core\Ui;
use homeadmin\models\User;

$this->title = 'Profile';
$csrf = Ui::csrf();

?>
<div class="page-head">
    <div>
        <h1>You</h1>
        <p>Your login, how the app looks for you, and your password.</p>
    </div>
</div>

<div class="profile-grid">
    <section class="person-card" <?= $person ? 'data-hue="' . Ui::e($person['hue']) . '"' : ''; ?>>
        <h2>Who you are</h2>
        <div class="who">
            <?php if ($person) { echo Ui::badge($person); } else { echo Ui::badge(['name' => $user->firstname, 'hue' => 'teal', 'photo' => null]); } ?>
            <div class="who-text">
                <p class="who-name"><?= Tools::e($user->fullName()); ?></p>
                <p class="muted"><?= Tools::e($user->email); ?></p>
                <p><span class="pill"><?= Tools::e(User::ROLES[$user->role]); ?></span></p>
            </div>
        </div>
        <?php if ($person) { ?>
            <p class="hint">At the table you are <b><?= Ui::e($person['name']); ?></b>. Your picture, what you eat and what you avoid are on the People page.</p>
            <div class="row-actions"><a class="btn" href="/people#person-<?= (int) $person['id']; ?>">Edit on People</a></div>
        <?php } else { ?>
            <p class="hint">This login is not linked to anyone at the table yet. Ask an admin to link it on the Users page.</p>
        <?php } ?>
    </section>

    <section class="person-card">
        <h2>How it looks</h2>
        <div class="chips" role="group" aria-label="Colour scheme">
            <button class="chip" type="button" data-set-theme="dark" aria-pressed="false"><?= Ui::icon('theme'); ?>Dark</button>
            <button class="chip" type="button" data-set-theme="light" aria-pressed="false">Light</button>
        </div>
        <p class="hint">Kept in this browser, so your phone and your laptop can differ. The moon button in the top bar does the same.</p>
    </section>

    <form class="person-card" method="post" action="/profile/password">
        <?= $csrf; ?>
        <h2>Change your password</h2>
        <div class="form">
            <div><label class="lbl" for="current">Current password</label><input class="field" id="current" name="current" type="password" autocomplete="current-password" required></div>
            <div><label class="lbl" for="password">New password</label><input class="field" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                <p class="hint">At least 8 characters.</p></div>
            <div><label class="lbl" for="passwordConfirm">Confirm the new password</label><input class="field" id="passwordConfirm" name="passwordConfirm" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="row-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
        </div>
    </form>
</div>
