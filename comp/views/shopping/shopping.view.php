<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shopping/shopping.view.php
 * @Project: home.pixelated.io

 * The shopping list: big tap targets, by aisle, what is left first and what is in the trolley below.
 * Needs: $shop ( the open Shop ), $last ( the last finished one, or null ), $meals, $stale ( the plan has changed since the list was built ), $items, $weeks, $aisles.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\planning\Units;

$this->title = 'Shopping';
$csrf = Ui::csrf();
$to_get = array_filter($items, fn($item) => !$item['ticked']);
$in_trolley = array_filter($items, fn($item) => $item['ticked']);
$by_aisle = [];
foreach ($to_get as $item) {
    $by_aisle[$item['aisle']][] = $item;
}
$percent = $items ? (int) round(100 * count($in_trolley) / count($items)) : 0;

/** One row: the whole row ticks it, a small x removes it */
$row = function (array $item) use ($csrf) { ?>
    <li class="item<?= $item['ticked'] ? ' done' : ''; ?>">
        <form method="post" action="/shopping/tick" class="tick-form">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
            <button type="submit" aria-pressed="<?= $item['ticked'] ? 'true' : 'false'; ?>">
                <span class="box"><?= Ui::icon('check'); ?></span>
                <span class="nm"><?= Ui::e($item['name']); ?></span>
                <?php if ((float) $item['quantity'] > 0) { ?><span class="qty"><?= Ui::e(Units::display((float) $item['quantity'], $item['unit'])); ?></span><?php } ?>
            </button>
        </form>
        <form method="post" action="/shopping/remove" class="rm-form">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
            <button class="rm" type="submit" aria-label="Remove <?= Ui::e($item['name']); ?>"><?= Ui::icon('close'); ?></button>
        </form>
    </li>
<?php };

?>
<?php
$label = $shop->rangeLabel();
$all_done = $items && !$to_get;
?>
<div class="page-head">
    <div>
        <h1>Shopping</h1>
        <?php if ($label) { ?>
            <p class="shop-for"><b>For <?= Ui::e($label); ?>.</b> <?= $shop->days(); ?> <?= $shop->days() === 1 ? 'day' : 'days'; ?>, <?= (int) $meals; ?> <?= $meals === 1 ? 'meal' : 'meals'; ?> planned.</p>
        <?php } else { ?>
            <p class="shop-for"><b>Not built from the plan yet.</b> Choose how long this shop is for.</p>
        <?php } ?>
        <?php if ($items) { ?><p class="muted"><?= count($to_get); ?> to get, <?= count($in_trolley); ?> in the trolley.</p><?php } ?>
        <?php if ($last && $last->rangeLabel()) { ?><p class="muted">Last shop: <?= Ui::e($last->rangeLabel()); ?>, finished <?= date('D j M', strtotime($last->completed)); ?>.</p><?php } ?>
    </div>
    <div class="actions">
        <details class="roll-options">
            <summary class="btn<?= $label ? '' : ' btn-primary'; ?>"><?= Ui::icon('planner'); ?><?= $label ? 'Change the days' : 'Build from the plan'; ?></summary>
            <form class="roll-panel" method="post" action="/shopping/build">
                <?= $csrf; ?>
                <label class="lbl" for="b-weeks">How long is this shop for</label>
                <select class="field" id="b-weeks" name="weeks">
                    <?php foreach ($weeks as $w) { ?><option value="<?= $w; ?>"><?= $w === 1 ? '1 week' : $w . ' weeks'; ?>, from today</option><?php } ?>
                </select>
                <p class="lbl" style="margin-bottom:0">Or exact days</p>
                <div class="grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--s3)">
                    <input class="field" type="date" name="from" aria-label="From" value="<?= Ui::e($shop->date_from ?? ''); ?>">
                    <input class="field" type="date" name="to" aria-label="To" value="<?= Ui::e($shop->date_to ?? ''); ?>">
                </div>
                <p class="hint">Scaled for who is eating each meal, staples left off. Meals already eaten add nothing. Rebuilding keeps what you have ticked.</p>
                <button class="btn btn-primary" type="submit">Build the list</button>
            </form>
        </details>
        <?php if ($in_trolley) { ?>
            <form method="post" action="/shopping/clear"><?= $csrf; ?><input type="hidden" name="what" value="ticked"><button class="btn btn-quiet" type="submit">Clear what is ticked</button></form>
        <?php } ?>
        <?php if ($items) { ?>
            <form method="post" action="/shopping/finish"><?= $csrf; ?><button class="btn<?= $all_done ? ' btn-primary' : ''; ?>" type="submit"><?= Ui::icon('check'); ?>Finish this shop</button></form>
        <?php } ?>
    </div>
</div>
<?php // one fixed-height row: the plan changed since the list was built, else the note about finishing. It is always there so nothing below it moves ?>
<div class="shop-note<?= $stale ? ' is-stale' : ''; ?>">
    <?php if ($stale) { ?>
        <p><?= Ui::icon('alert'); ?>The plan has changed since this list was built. Rebuild it to match.</p>
        <form method="post" action="/shopping/build"><?= $csrf; ?><input type="hidden" name="from" value="<?= Ui::e($shop->date_from); ?>"><input type="hidden" name="to" value="<?= Ui::e($shop->date_to); ?>"><button class="btn btn-primary" type="submit">Rebuild the list</button></form>
    <?php } elseif ($items) { ?>
        <p class="hint finish-hint">Finish this shop when you are back: what you ticked is done, and anything you did not get carries over to the next one. The meals you bought for are locked.</p>
    <?php } ?>
</div>

<?php if ($items) { ?><div class="progress" role="progressbar" aria-valuenow="<?= $percent; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="In the trolley"><i style="width:<?= $percent; ?>%"></i></div><?php } ?>

<form class="add" method="post" action="/shopping/add">
    <?= $csrf; ?>
    <label class="visually-hidden" for="add-name">Add something</label>
    <input class="field" id="add-name" name="name" maxlength="100" placeholder="Add something" required>
    <button class="btn btn-primary" type="submit"><?= Ui::icon('plus'); ?>Add</button>
</form>

<div data-region="list">
    <?php if ($items && !$to_get) { ?><p class="all-done show">Everything is in the trolley.</p><?php } ?>
    <div class="aisles">
        <?php foreach ($by_aisle as $aisle => $aisle_items) { ?>
            <section class="aisle"><h2><?= Ui::e($aisle); ?></h2><ul class="items"><?php foreach ($aisle_items as $item) { $row($item); } ?></ul></section>
        <?php } ?>
    </div>
    <?php if ($in_trolley) { ?>
        <section class="trolley"><h2 class="count">In the trolley</h2><ul class="items"><?php foreach ($in_trolley as $item) { $row($item); } ?></ul></section>
    <?php } ?>
</div>
