<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 09:00:19
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/nodata.view.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2021-07-09 11:05:30

------------------------------------------------------------------------------*/

$this->title = 'Nothing here yet';

?>
<div class="err-page">
    <h1>Nothing here yet</h1>
    <p class="muted"><?= ( isset($message) && $message ) ? $message : 'There is nothing to show on this page.'; ?></p>
    <a class="btn" href="/">Back to the dashboard</a>
</div>
