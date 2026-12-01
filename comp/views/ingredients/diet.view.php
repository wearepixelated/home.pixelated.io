<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-01 21:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/ingredients/diet.view.php
 * @Project: home.pixelated.io

 * The diet facts of every ingredient: gluten, FODMAP level ( and the amount up to which it is low FODMAP ), allium kind, and whether someone has checked them.
 * A person's diet buttons select ingredients by these, and a recipe's flags come from them. Guidance only, not medical advice.
 * Needs: $ingredients ( rows: id, name, gluten, fodmap, fodmap_limit, fodmap_unit, allium, flag_status, flag_note, recipes ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Ingredient;
use homeadmin\models\planning\Units;

$this->title = 'Diet facts';
$unsure = count(array_filter($ingredients, fn($row) => $row['flag_status'] === 'unsure'));
$number = fn($value) => $value === null || $value === '' ? '' : rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');

?>
<p class="crumb"><a class="link-grow" href="/ingredients">Ingredients</a></p>
<div class="page-head">
    <div>
        <h1>Diet facts</h1>
        <p><?= count($ingredients); ?> ingredients, <?= $unsure; ?> that need checking. Guidance only, not medical advice: check anything that matters.</p>
    </div>
    <div class="actions"><a class="btn" href="/ingredients">Aisles</a></div>
</div>

<div class="list-filter" role="search">
    <label class="visually-hidden" for="ing-q">Find an ingredient</label>
    <input class="field" id="ing-q" type="search" placeholder="Find an ingredient" autocomplete="off" data-filter-text>
    <div class="chips" role="group" aria-label="Show only">
        <button class="chip" type="button" aria-pressed="false" data-filter-flag="unsure">Needs checking</button>
        <button class="chip" type="button" aria-pressed="false" data-filter-flag="hasgluten">Has gluten</button>
        <button class="chip" type="button" aria-pressed="false" data-filter-flag="hasfodmap">FODMAP</button>
        <button class="chip" type="button" aria-pressed="false" data-filter-flag="hasallium">Allium</button>
    </div>
    <p class="muted" data-filter-count aria-live="polite"></p>
</div>
<form method="post" action="/ingredients/diet" class="ingredients-form">
    <?= Ui::csrf(); ?>
    <ul class="rows" data-filter-list>
        <?php foreach ($ingredients as $row) { $id = (int) $row['id']; ?>
            <li class="ing-edit diet-edit" data-name="<?= Ui::e(mb_strtolower($row['name'])); ?>" data-unsure="<?= $row['flag_status'] === 'unsure' ? 1 : 0; ?>"
                data-hasgluten="<?= (int) $row['gluten']; ?>" data-hasfodmap="<?= $row['fodmap'] !== 'low' ? 1 : 0; ?>" data-hasallium="<?= $row['allium'] !== 'none' ? 1 : 0; ?>">
                <span class="name"><?= Ui::e($row['name']); ?>
                    <small class="muted"><?= (int) $row['recipes']; ?> <?= (int) $row['recipes'] === 1 ? 'recipe' : 'recipes'; ?><?= $row['flag_note'] ? ' . ' . Ui::e($row['flag_note']) : ''; ?></small>
                </span>
                <div class="diet-controls">
                    <label class="mini mini-switch"><span>Gluten</span><span class="switch"><input type="checkbox" name="gluten[<?= $id; ?>]" value="1"<?= $row['gluten'] ? ' checked' : ''; ?>><span class="visually-hidden">Has gluten: <?= Ui::e($row['name']); ?></span></span></label>
                    <label class="mini"><span>FODMAP above the limit</span>
                        <select class="field" name="fodmap[<?= $id; ?>]" data-search="off"><?php foreach (Ingredient::FODMAP as $value => $label) { ?><option value="<?= $value; ?>"<?= $row['fodmap'] === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select></label>
                    <span class="mini limit"><span>Low FODMAP up to ( per portion )</span>
                        <span class="limit-pair">
                            <input class="field" name="limit[<?= $id; ?>]" aria-label="Amount, <?= Ui::e($row['name']); ?>" inputmode="decimal" placeholder="any amount" value="<?= Ui::e($number($row['fodmap_limit'])); ?>">
                            <select class="field" name="unit[<?= $id; ?>]" aria-label="Unit, <?= Ui::e($row['name']); ?>" data-search="off"><?php foreach (Units::CHOICES as $unit) { ?><option value="<?= Ui::e($unit); ?>"<?= $row['fodmap_unit'] === $unit ? ' selected' : ''; ?>><?= $unit === '' ? 'each' : Ui::e($unit); ?></option><?php } ?></select>
                        </span></span>
                    <label class="mini"><span>Allium</span>
                        <select class="field" name="allium[<?= $id; ?>]" data-search="off"><?php foreach (Ingredient::ALLIUM as $value => $label) { ?><option value="<?= $value; ?>"<?= $row['allium'] === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select></label>
                    <label class="mini"><span>Status</span>
                        <select class="field" name="status[<?= $id; ?>]" data-search="off"><?php foreach (Ingredient::STATUS as $value => $label) { ?><option value="<?= $value; ?>"<?= $row['flag_status'] === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select></label>
                </div>
            </li>
        <?php } ?>
    </ul>
    <p class="empty" data-filter-none hidden>No ingredient matches.</p>
    <p class="hint">FODMAP above: the level once a portion is over the limit. Low up to: the most per adult portion that is still low FODMAP ( blank: any amount counts ). Garlic and onion have no safe amount, asafetida is low up to a quarter teaspoon. No garlic selects garlic only, no alliums selects every kind. Mark an ingredient Checked once you have confirmed it: the seed never overwrites a checked one.</p>
    <div class="row-actions"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
