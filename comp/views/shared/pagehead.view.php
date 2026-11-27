<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-10-19 19:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/pagehead.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

?>
<div class="page-head">
    <div class="page-title">
        <h1><?= $page_title; ?></h1>
        <?php if (!empty($page_sub)) { ?><p class="sub"><?= $page_sub; ?></p><?php } ?>
    </div>
    <?php if (!empty($page_actions)) { ?><div class="page-actions"><?= $page_actions; ?></div><?php } ?>
</div>
