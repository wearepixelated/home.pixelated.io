<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/fourofour/fourofour.nologin.view.php
* @Project: home.pixelated.io

* Not found.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;

$this->title = 'Page not found';

?>
<div class="empty" style="margin:var(--s7) auto;max-width:640px">
    <h1>Page not found</h1>
    <p><?= Ui::e($error ?? 'That page does not exist, or the record has been deleted.'); ?></p>
    <a class="btn btn-primary" href="/">Back to Today</a>
</div>
