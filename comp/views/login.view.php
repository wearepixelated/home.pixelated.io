<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/login.view.php
* @Project: home.pixelated.io

* Sign in. Needs $model ( LoginForm ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;

$this->title = 'Sign in';
$problem = $model->hasError('email') ? $model->getFirstError('email') : ($model->hasError('password') ? $model->getFirstError('password') : '');

?>
<div class="login-card">
    <div class="trio-big" aria-hidden="true"><span class="badge" data-hue="rose">H</span><span class="badge" data-hue="teal">S</span><span class="badge" data-hue="sun">B</span></div>
    <h1>Home</h1>
    <form class="form" method="post" action="">
        <?php if ($problem) { ?><p class="err" role="alert"><?= Ui::e($problem); ?></p><?php } ?>
        <div><label class="lbl" for="email">Email</label><input class="field" id="email" name="email" type="email" autocomplete="username" required autofocus value="<?= Ui::e($model->email); ?>"></div>
        <div><label class="lbl" for="password">Password</label><input class="field" id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn-primary btn-wide" type="submit">Sign in</button>
    </form>
    <p class="credit powered">Powered by: &nbsp; <a class="link-grow" href="https://pixelated.io/" target="_blank" rel="noopener">PIXEL/\TED</a></p>
</div>
