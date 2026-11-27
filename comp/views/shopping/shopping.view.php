<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shopping/shopping.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\planning\Units;

$this->title = 'Shopping';
$page_title = 'Shopping';
$page_sub = 'Built from the plan, scaled by who is eating each meal. Staples are left off.';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Application::$app->controller->csrfField();
$to_buy = array_filter($items, fn($item) => !$item['ticked']);
$in_trolley = array_filter($items, fn($item) => $item['ticked']);
$by_aisle = [];
foreach ($to_buy as $item) {
    $by_aisle[$item['aisle']][] = $item;
}

// one list row: a tick button, the amount and name, and a remove for extras
$row = function (array $item) use ($csrf) { ?>
    <li class="shop-item<?= $item['ticked'] ? ' is-ticked' : ''; ?>">
        <form method="post" action="/shopping/tick">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
            <button class="tick" type="submit" aria-pressed="<?= $item['ticked'] ? 'true' : 'false'; ?>" aria-label="<?= $item['ticked'] ? 'Put back' : 'Tick off'; ?> <?= Tools::e($item['name']); ?>"></button>
        </form>
        <span class="shop-name"><?= Tools::e($item['name']); ?></span>
        <?php if ((float) $item['quantity'] > 0) { ?><span class="shop-qty"><?= Tools::e(Units::display((float) $item['quantity'], $item['unit'])); ?></span><?php } ?>
        <?php if ($item['source'] === 'manual') { ?><span class="pill sky">extra</span><?php } ?>
        <form class="shop-remove" method="post" action="/shopping/remove">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $item['id']; ?>">
            <button class="btn ghost small" type="submit" aria-label="Remove <?= Tools::e($item['name']); ?>">Remove</button>
        </form>
    </li>
<?php };

?>
<div class="layout-2">
    <div>
        <?php if (!$items) { ?>
            <div class="panel"><p class="muted">Nothing on the list yet. Pick the days to shop for and build it from the plan, or add an extra.</p></div>
        <?php } ?>

        <?php foreach ($by_aisle as $aisle => $aisle_items) { ?>
            <section class="panel shop-aisle" aria-labelledby="aisle-<?= Tools::slug($aisle); ?>">
                <h2 id="aisle-<?= Tools::slug($aisle); ?>"><?= Tools::e($aisle); ?></h2>
                <ul class="shop-list"><?php foreach ($aisle_items as $item) { $row($item); } ?></ul>
            </section>
        <?php } ?>

        <?php if ($in_trolley) { ?>
            <section class="panel shop-aisle shop-done" aria-labelledby="trolley">
                <h2 id="trolley">In the trolley</h2>
                <ul class="shop-list"><?php foreach ($in_trolley as $item) { $row($item); } ?></ul>
                <form method="post" action="/shopping/clear"><?= $csrf; ?><input type="hidden" name="what" value="ticked"><button class="btn soft" type="submit">Clear what is ticked</button></form>
            </section>
        <?php } ?>
    </div>

    <aside>
        <form class="panel side-card" method="post" action="/shopping/build">
            <?= $csrf; ?>
            <h3>Build from the plan</h3>
            <div class="field"><label class="lbl" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= Tools::e($from); ?>"></div>
            <div class="field"><label class="lbl" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= Tools::e($to); ?>"></div>
            <p class="hint">Rebuilding keeps what you have already ticked. Up to 31 days.</p>
            <div class="form-actions"><button class="btn" type="submit">Build the list</button></div>
        </form>

        <form class="panel side-card" method="post" action="/shopping/add">
            <?= $csrf; ?>
            <h3>Add an extra</h3>
            <div class="field"><label class="lbl" for="x-name">What</label><input class="input" id="x-name" name="name" maxlength="100" required></div>
            <div class="field-row">
                <div class="field"><label class="lbl" for="x-qty">Qty</label><input class="input" id="x-qty" name="quantity" inputmode="decimal"></div>
                <div class="field"><label class="lbl" for="x-unit">Unit</label><input class="input" id="x-unit" name="unit" maxlength="12" list="x-units"></div>
            </div>
            <datalist id="x-units"><?php foreach (Units::CHOICES as $unit) { if ($unit !== '') { ?><option value="<?= $unit; ?>"><?php } } ?></datalist>
            <div class="field">
                <label class="lbl" for="x-aisle">Aisle</label>
                <select class="input" id="x-aisle" name="aisle"><?php foreach ($aisles as $aisle) { ?><option<?= $aisle === 'Other' ? ' selected' : ''; ?>><?= Tools::e($aisle); ?></option><?php } ?></select>
            </div>
            <div class="form-actions"><button class="btn soft" type="submit">Add</button></div>
        </form>

        <?php if ($items) { ?>
            <form class="side-card" method="post" action="/shopping/clear" onsubmit="return confirm('Remove everything that was built from the plan? Your extras stay.');">
                <?= $csrf; ?><input type="hidden" name="what" value="all">
                <button class="btn ghost" type="submit">Clear the built list</button>
            </form>
        <?php } ?>
    </aside>
</div>
