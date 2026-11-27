<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:20:47
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/login.view.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-07 11:17:47

------------------------------------------------------------------------------*/

use homeadmin\core\form\Form;

?>
<div class="login-wrap">
    <?php $form = Form::begin('', 'post', ['class' => 'login-card']) ?>
        <a class="brand" href="/" aria-label="Home"><img src="/assets/media/favicons/favicon.svg" alt="" width="38" height="38"><b>Home</b></a>
        <h1>Sign in</h1>
        <p class="muted">Welcome home.</p>
        <div class="form-grid">
            <?= $form->field($model, 'email') ?>
            <?= $form->field($model, 'password')->passwordField() ?>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Sign in</button></div>
    <?php Form::end() ?>
    <p class="credit">
        Powered by:
        &nbsp; <a class="link-grow" href="https://pixelated.io/" target="_blank" rel="noopener" title="We are Pixelated, Where Code Meets Canvas">PIXEL/\TED</a>
    </p>
</div>
