<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-10-19 19:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/pagination/pagination.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;

$current_url = (isset($default_pagination_url)) ? $default_pagination_url : ( ( isset($_REQUEST['id']) ) ? Application::$app->request->getUrl() . '?id=' . $_REQUEST['id'] : Application::$app->request->getUrl() );

$delim = ( str_contains($current_url, '?') ) ? '&' : '?';

// lists that share a page can page on their own parameter and jump back to their own heading
$pager_param = $pager_param ?? 'p';
$pager_anchor = $pager_anchor ?? '';

if ( isset($pagination) && $pagination->full_count > $pagination->limit ){

    $page = (int) $pagination->page_current;
    $total = (int) $pagination->total_pages;
    $from = ($page - 1) * $pagination->limit + 1;
    $to = min($page * $pagination->limit, $pagination->full_count);

    // first, last and the page either side of this one, with a gap marked between them
    $numbers = array_unique(array_filter([1, $page - 1, $page, $page + 1, $total], fn($n) => $n >= 1 && $n <= $total));
    sort($numbers);
    ?>
    <div class="pager">
        <span role="status" aria-live="polite">Showing <?= $from; ?> to <?= $to; ?> of <?= $pagination->full_count; ?></span>
        <nav aria-label="Pages">
            <a class="<?= ($page <= 1) ? 'off' : ''; ?>" href="<?= $current_url . $delim . $pager_param . '=' . max($page - 1, 1) . $pager_anchor; ?>" aria-label="Previous page"><svg class="i"><use href="#i-chev-left"/></svg></a>
            <?php $prev = 0; foreach ($numbers as $n) {
                if ($n - $prev > 1) { ?><span class="gap" aria-hidden="true">&hellip;</span><?php } ?>
                <a href="<?= $current_url . $delim . $pager_param . '=' . $n . $pager_anchor; ?>"<?= ($n === $page) ? ' aria-current="page"' : ''; ?>><?= $n; ?></a>
            <?php $prev = $n; } ?>
            <a class="<?= ($page >= $total) ? 'off' : ''; ?>" href="<?= $current_url . $delim . $pager_param . '=' . min($page + 1, $total) . $pager_anchor; ?>" aria-label="Next page"><svg class="i"><use href="#i-chev-right"/></svg></a>
        </nav>
    </div>
<?php } ?>
