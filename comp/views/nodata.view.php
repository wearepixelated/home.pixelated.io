<?php
/*------------------------------------------------------------------------------
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-11-28 01:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/comp/views/nodata.view.php
* @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;

$this->title = 'Nothing here yet';

?>
<div class="empty" style="margin:var(--s7) auto;max-width:640px">
    <h1>Nothing here yet</h1>
    <p><?= Ui::e($message ?? 'There is nothing to show on this page.'); ?></p>
    <a class="btn btn-primary" href="/">Back to Today</a>
</div>
