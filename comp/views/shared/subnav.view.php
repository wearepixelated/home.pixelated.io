<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-10-19 19:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/subnav.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;

$segment = explode('/', trim(Application::$app->request->getUrl(), '/'))[0];

?>
<nav class="subnav" aria-label="<?= $subnav_label; ?>">
    <?php foreach ($subnav_tabs as $url => [$label, $items]) { ?>
        <a href="/<?= $url; ?>"<?= ($segment === $url || in_array($segment, $items, true)) ? ' aria-current="page"' : ''; ?>><?= $label; ?></a>
    <?php } ?>
</nav>
