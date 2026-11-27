<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-11-23 12:46:16
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/layouts/flash.banner.layout.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2023-03-24 13:07:01

------------------------------------------------------------------------------*/

use homeadmin\core\Application;

?>
<div id="flash-banner" class="flash-content">
    <?php if (Application::$app->session->getFlash('success')){ ?>
        <div class="flash" role="status"><?= Application::$app->session->getFlash('success') ?><a class="flash-close" href="#" aria-label="Dismiss">&times;</a></div>
    <?php } elseif(Application::$app->session->getFlash('fail')) { ?>
        <div class="flash fail" role="status"><?= Application::$app->session->getFlash('fail') ?><a class="flash-close" href="#" aria-label="Dismiss">&times;</a></div>
    <?php } ?>
</div>
