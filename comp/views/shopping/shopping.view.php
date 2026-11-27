<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shopping/shopping.view.php
 * @Project: home.pixelated.io

 * The shopping list: big tap targets, by aisle, what is left first and what is in the trolley below.
 * Needs: $items, $from, $to, $aisles.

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
<div class="page-head">
    <div>
        <h1>Shopping</h1>
        <p><?= $items ? count($to_get) . ' to get, ' . count($in_trolley) . ' in the trolley.' : 'Nothing on the list yet. Build it from the plan.'; ?></p>
    </div>
    <div class="actions">
        <details class="roll-options">
            <summary class="btn btn-primary"><?= Ui::icon('planner'); ?>Build from the plan</summary>
            <form class="roll-panel" method="post" action="/shopping/build">
                <?= $csrf; ?>
                <label class="lbl" for="b-from">From</label><input class="field" type="date" id="b-from" name="from" value="<?= Ui::e($from); ?>">
                <label class="lbl" for="b-to">To</label><input class="field" type="date" id="b-to" name="to" value="<?= Ui::e($to); ?>">
                <p class="hint">Scaled for who is eating each meal, staples left off. Rebuilding keeps what you have ticked. Up to 31 days.</p>
                <button class="btn btn-primary" type="submit">Build the list</button>
            </form>
        </details>
        <?php if ($in_trolley) { ?>
            <form method="post" action="/shopping/clear"><?= $csrf; ?><input type="hidden" name="what" value="ticked"><button class="btn" type="submit">Clear what is ticked</button></form>
        <?php } ?>
    </div>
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
