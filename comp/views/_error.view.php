<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/_error.view.php
* @Project: home.pixelated.io

* Something went wrong. The message is shown only on DEV and TEST, where it helps; live shows a plain sentence.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;

$code = (int) $exception->getCode();
$this->title = $code === 403 ? 'No access' : 'Something went wrong';
$detail = in_array($_ENV['ENV'] ?? '', ['DEV', 'TEST'], true);

?>
<div class="empty" style="margin:var(--s7) auto;max-width:640px">
    <h1><?= $code === 403 ? 'No access' : 'Something went wrong'; ?></h1>
    <p><?= $code === 403 ? Ui::e($exception->getMessage() ?: 'Only an admin can do that.') : ($detail ? Ui::e($exception->getMessage()) : 'That did not work. Try again, or go back to Today.'); ?></p>
    <a class="btn btn-primary" href="/">Back to Today</a>
</div>
