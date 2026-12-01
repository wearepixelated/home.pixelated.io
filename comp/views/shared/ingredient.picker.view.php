<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/ingredient.picker.view.php
 * @Project: home.pixelated.io

 * The ingredient selector: every ingredient a diet cares about, in groups, each with a three way state ( Avoid, Some, OK ) for one person.
 * Search, filter and the groups work without JavaScript; the script ( data-picker in 97_home.script.js ) makes a tap instant and adds Undo.
 * Needs: $person_id, $groups ( DietPicker::rows ), $csrf.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\DietPicker;
use homeadmin\models\planning\Units;

$total = ['avoid' => 0, 'some' => 0, 'ok' => 0];
foreach ($groups as $rows) {
    foreach ($rows as $r) {
        $total[$r['state']]++;
    }
}
$fraction = fn(?float $n) => $n === null ? '' : rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
$limit_text = fn(array $r) => $r['default'] !== null ? 'low up to ' . $fraction($r['default']) . ' ' . ($r['fodmap_unit'] ?: 'each') : '';

?>
<section class="picker" data-picker data-person="<?= (int) $person_id; ?>" aria-label="Ingredients">
    <div class="picker-tools">
        <label class="visually-hidden" for="picker-q">Find an ingredient</label>
        <input class="field" id="picker-q" type="search" placeholder="Find an ingredient: onion, pasta, chickpeas..." autocomplete="off" data-picker-search>
        <div class="chips" role="group" aria-label="Show">
            <button class="chip" type="button" data-picker-filter="all" aria-pressed="true">Everything</button>
            <button class="chip" type="button" data-picker-filter="avoid" aria-pressed="false">Avoid <b data-picker-count="avoid"><?= $total['avoid']; ?></b></button>
            <button class="chip" type="button" data-picker-filter="some" aria-pressed="false">Some <b data-picker-count="some"><?= $total['some']; ?></b></button>
            <button class="chip" type="button" data-picker-filter="ok" aria-pressed="false">OK <b data-picker-count="ok"><?= $total['ok']; ?></b></button>
        </div>
        <p class="legend"><span><i class="dot high"></i>High FODMAP</span><span><i class="dot moderate"></i>Moderate: fine in a small amount</span><span><b>Avoid</b> any amount counts</span><span><b>Some</b> up to the amount</span><span><b>OK</b> all of it</span></p>
    </div>

    <?php foreach ($groups as $group => $rows) { $n = count($rows); ?>
        <details class="group" data-group="<?= Ui::e($group); ?>">
            <summary>
                <span><h3><?= Ui::e($group); ?></h3><span class="gsub" data-group-sub></span></span>
                <span class="muted"><?= $n; ?> <?= $n === 1 ? 'ingredient' : 'ingredients'; ?></span>
                <span class="bar" aria-hidden="true"><i class="a"></i><i class="s"></i></span>
            </summary>
            <div class="gtools">
                <?php foreach (['avoid' => 'Avoid all', 'ok' => 'All OK'] as $state => $label) { ?>
                    <form method="post" action="/person/group" data-group-form>
                        <?= $csrf; ?><input type="hidden" name="person_id" value="<?= (int) $person_id; ?>"><input type="hidden" name="group" value="<?= Ui::e($group); ?>">
                        <button class="btn" type="submit" name="state" value="<?= $state; ?>"><?= $label; ?></button>
                    </form>
                <?php } ?>
            </div>
            <ul class="irows">
                <?php foreach ($rows as $r) { $id = (int) $r['id']; ?>
                    <li class="irow" id="i-<?= $id; ?>" data-name="<?= Ui::e(mb_strtolower($r['name'])); ?>" data-state="<?= $r['state']; ?>" data-reasons="<?= Ui::e($r['reasons_list']); ?>" data-level="<?= Ui::e($r['fodmap']); ?>"
                        data-own-quantity="<?= $r['own'] ? Ui::e($fraction($r['quantity'])) : ''; ?>" data-own-unit="<?= $r['own'] ? Ui::e($r['unit']) : ''; ?>">
                        <div class="iinfo">
                            <div class="iname"><?= Ui::e($r['name']); ?></div>
                            <div class="imeta">
                                <?php if ($r['fodmap'] !== 'low') { ?><span><i class="dot <?= $r['fodmap']; ?>"></i><?= ucfirst($r['fodmap']); ?> FODMAP</span><?php } ?>
                                <?php if ($limit_text($r)) { ?><span><?= Ui::e($limit_text($r)); ?></span><?php } ?>
                                <?php if ($r['gluten']) { ?><span class="badge-r">Gluten</span><?php } ?>
                                <?php if ($r['allium'] !== 'none') { ?><span class="badge-r">Allium</span><?php } ?>
                                <?php if ($r['recipes']) { ?><span class="muted"><?= (int) $r['recipes']; ?> <?= (int) $r['recipes'] === 1 ? 'recipe' : 'recipes'; ?></span><?php } ?>
                            </div>
                        </div>
                        <form class="ipick" method="post" action="/person/ingredient" data-pick data-name="<?= Ui::e($r['name']); ?>">
                            <?= $csrf; ?><input type="hidden" name="person_id" value="<?= (int) $person_id; ?>"><input type="hidden" name="ingredient_id" value="<?= $id; ?>">
                            <div class="seg" role="group" aria-label="<?= Ui::e($r['name']); ?>">
                                <button type="submit" name="state" value="avoid" aria-pressed="<?= $r['state'] === 'avoid' ? 'true' : 'false'; ?>">Avoid</button>
                                <?php if ($r['can_some']) { ?><button type="submit" name="state" value="some" aria-pressed="<?= $r['state'] === 'some' ? 'true' : 'false'; ?>">Some</button><?php } ?>
                                <button type="submit" name="state" value="ok" aria-pressed="<?= $r['state'] === 'ok' ? 'true' : 'false'; ?>">OK</button>
                            </div>
                            <?php if ($r['can_some']) { ?>
                                <div class="some-amount">
                                    <label for="q-<?= $id; ?>">Up to</label>
                                    <input class="field" id="q-<?= $id; ?>" name="quantity" inputmode="decimal" placeholder="<?= Ui::e($fraction($r['default']) ?: 'amount'); ?>" value="<?= $r['own'] ? Ui::e($fraction($r['quantity'])) : ''; ?>">
                                    <select class="field" name="unit" aria-label="Unit for <?= Ui::e($r['name']); ?>" data-search="off"><?php foreach (Units::CHOICES as $unit) { ?><option value="<?= Ui::e($unit); ?>"<?= ($r['own'] ? $r['unit'] : $r['fodmap_unit']) === $unit ? ' selected' : ''; ?>><?= $unit === '' ? 'each' : Ui::e($unit); ?></option><?php } ?></select>
                                    <button class="btn" type="submit" name="state" value="some">Set</button>
                                    <span class="hint">in one serving<?= $limit_text($r) ? '. Its own limit is ' . Ui::e($fraction($r['default'])) . ' ' . Ui::e($r['fodmap_unit'] ?: 'each') . '.' : '.'; ?></span>
                                </div>
                            <?php } ?>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        </details>
    <?php } ?>
    <p class="empty" data-picker-none hidden>No ingredient matches.</p>
</section>
