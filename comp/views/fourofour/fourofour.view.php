<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:00:19
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/fourofour/fourofour.view.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2022-01-18 11:49:57

------------------------------------------------------------------------------*/

$this->title = '404 - Page Not Found';

?>
<div class="err-page">
    <div class="code"><?= ( isset($status_code) ) ? $status_code : '404'; ?></div>
    <h1>Page not found</h1>
    <p class="muted"><?= ( isset($error) ) ? $error : 'That page does not exist, or the record has been deleted.'; ?></p>
    <a class="btn" href="/">Back to the dashboard</a>
</div>
