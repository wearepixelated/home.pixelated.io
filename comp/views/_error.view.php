<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:58:48
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/_error.view.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2026-10-19 20:00:00

------------------------------------------------------------------------------*/

$this->title = (( $exception->getCode() > 0 ) ? $exception->getCode() : 'Error') . ' - ' . (( $exception->getCode() == 403 ) ? 'No Access' : 'Something went wrong');

?>
<div class="err-page">
    <div class="code"><?= ($exception->getCode() > 0 ) ? $exception->getCode() : 'Error'; ?></div>
    <h1><?= ( $exception->getCode() == 403 ) ? 'No access' : 'Something went wrong'; ?></h1>
    <p class="muted"><?= $exception->getMessage() ?></p>
    <a class="btn" href="/">Back to the dashboard</a>
</div>
