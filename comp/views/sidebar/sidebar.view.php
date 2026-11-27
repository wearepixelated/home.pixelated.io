<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-03-03 07:50:23
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/sidebar/sidebar.view.php
 * @Project: home.pixelated.io

 * The tabs: on a computer they sit in the top bar, on a phone they become the bar along the bottom.
 * More is a <details>, so it opens and closes with no JavaScript ( 97_home.script.js only closes it on an outside click ).

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;

$segment = explode('/', trim(Application::$app->request->getUrl(), '/'))[0];
$here = fn(array $page) => in_array($segment, [$page[1], ...$page[2]], true) ? ' aria-current="page"' : '';
$more_open = false;
foreach ($sidebar_menu['more'] as $group) {
    foreach ($group['pages'] as $page) {
        $more_open = $more_open || in_array($segment, [$page[1], ...$page[2]], true);
    }
}

?>
<nav class="tabs" aria-label="Main">
    <?php foreach ($sidebar_menu['primary'] as $page) { ?>
        <a class="tab" href="/<?= $page[1]; ?>"<?= $here($page); ?>><?= Tools::e($page[0]); ?></a>
    <?php } ?>
    <details class="more">
        <summary class="tab"<?= $more_open ? ' aria-current="page"' : ''; ?>>More</summary>
        <div class="more-sheet">
            <?php foreach ($sidebar_menu['more'] as $group) { ?>
                <p class="grp"><?= Tools::e($group['header']); ?></p>
                <?php foreach ($group['pages'] as $page) { ?>
                    <a href="/<?= $page[1]; ?>"<?= $here($page); ?>><?= Tools::e($page[0]); ?></a>
                <?php } ?>
            <?php } ?>
        </div>
    </details>
</nav>
