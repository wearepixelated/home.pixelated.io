<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipe.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\planning\Units;
use homeadmin\models\Recipe;
use homeadmin\core\Ui;

$is_new = !$recipe->id;
$this->title = $is_new ? 'New recipe' : 'Edit ' . Recipe::title($recipe->name);
$page_title = $is_new ? 'New recipe' : 'Edit recipe';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Ui::csrf();
$controller = Application::$app->controller;

?>
<p class="crumb"><a class="link-grow" href="/recipes">Recipes</a> / <?= $is_new ? 'New' : '<a class="link-grow" href="/recipe?id=' . (int) $recipe->id . '">' . Tools::e(Recipe::title($recipe->name)) . '</a>'; ?></p>

<datalist id="ingredient-names">
    <?php foreach ($ingredient_names as $name) { ?><option value="<?= Tools::e($name); ?>"><?php } ?>
</datalist>

<form class="panel form-card" method="post" action="/recipe">
    <?= $csrf; ?>
    <input type="hidden" name="id" value="<?= (int) $recipe->id; ?>">
    <div class="form-grid">
        <div class="field">
            <label class="lbl" for="name">Name</label>
            <input class="input" id="name" name="name" required maxlength="120" value="<?= Tools::e($recipe->name); ?>">
            <?= $controller->getError('name'); ?>
        </div>
        <div class="field">
            <label class="lbl" for="meal">Suits</label>
            <select class="input" id="meal" name="meal">
                <?php foreach (Recipe::MEALS as $value => $label) { ?>
                    <option value="<?= $value; ?>"<?= $recipe->meal === $value ? ' selected' : ''; ?>><?= $label; ?></option>
                <?php } ?>
            </select>
            <p class="hint">The roll only puts it in a matching meal.</p>
        </div>
        <div class="field">
            <label class="lbl" for="diet">Diet</label>
            <select class="input" id="diet" name="diet">
                <?php foreach (Recipe::DIETS as $value => $label) { ?>
                    <option value="<?= $value; ?>"<?= $recipe->diet === $value ? ' selected' : ''; ?>><?= Tools::e($label); ?></option>
                <?php } ?>
            </select>
            <p class="hint">Each level also meets the ones before it, so low FODMAP is vegan and gluten free too.</p>
        </div>
        <div class="field">
            <label class="switch"><input type="checkbox" name="favourite" value="1"<?= $recipe->favourite ? ' checked' : ''; ?>><span><b>Favourite</b></span></label>
            <p class="hint">The roll picks favourites about three times as often.</p>
        </div>
        <div class="field">
            <label class="switch">
                <input type="checkbox" name="active" value="1"<?= $recipe->active || $is_new ? ' checked' : ''; ?>>
                <span><b>In the roll</b></span>
            </label>
            <p class="hint">Untick to pause it without losing it.</p>
        </div>
    </div>

    <h3>Ingredients <small class="muted">for one adult</small></h3>
    <?php if ($has_garlic) { ?>
        <p class="note"><b>Has garlic.</b> <?= Tools::e(Recipe::GARLIC_SWAP); ?></p>
    <?php } ?>
    <p class="hint">Quantities are for one adult portion. The planner scales them by who is eating: a child counts as the portion you set on the People page.</p>
    <div class="ing-rows">
        <?php foreach ($lines as $i => $line) { ?>
            <div class="ing-row">
                <label class="sr" for="ing-name-<?= $i; ?>">Ingredient <?= $i + 1; ?></label>
                <input class="input" id="ing-name-<?= $i; ?>" name="ing_name[]" list="ingredient-names" maxlength="100" placeholder="Ingredient" value="<?= Tools::e($line['name']); ?>">
                <label class="sr" for="ing-qty-<?= $i; ?>">Quantity</label>
                <input class="input" id="ing-qty-<?= $i; ?>" name="ing_qty[]" inputmode="decimal" placeholder="Qty" value="<?= $line['quantity'] === '' ? '' : Tools::e(rtrim(rtrim(number_format((float) $line['quantity'], 3, '.', ''), '0'), '.')); ?>">
                <label class="sr" for="ing-unit-<?= $i; ?>">Unit</label>
                <select class="input" id="ing-unit-<?= $i; ?>" name="ing_unit[]">
                    <?php $units = Units::CHOICES; if ($line['unit'] !== '' && !in_array($line['unit'], $units, true)) { $units[] = $line['unit']; }
                    foreach ($units as $unit) { ?>
                        <option value="<?= Tools::e($unit); ?>"<?= $line['unit'] === $unit ? ' selected' : ''; ?>><?= $unit === '' ? 'each' : Tools::e($unit); ?></option>
                    <?php } ?>
                </select>
            </div>
        <?php } ?>
    </div>
    <p class="hint">Blank rows are ignored. Save to get more.</p>

    <div class="field">
        <label class="lbl" for="method">Method</label>
        <textarea class="input" id="method" name="method" rows="10" maxlength="12000"><?= Tools::e(implode("\n", Recipe::steps($recipe->method))); ?></textarea>
        <p class="hint">One step to a line. Say how hot, how long, and how you know it is done.</p>
    </div>
    <div class="form-grid">
        <div class="field"><label class="lbl" for="prep_minutes">Prep, minutes</label><input class="input" id="prep_minutes" name="prep_minutes" type="number" min="0" max="1440" value="<?= Tools::e($recipe->prep_minutes); ?>"></div>
        <div class="field"><label class="lbl" for="cook_minutes">Cook, minutes</label><input class="input" id="cook_minutes" name="cook_minutes" type="number" min="0" max="1440" value="<?= Tools::e($recipe->cook_minutes); ?>"></div>
        <div class="field"><label class="lbl" for="source">Where it is from</label><input class="input" id="source" name="source" maxlength="200" placeholder="A book and page, or a link" value="<?= Tools::e($recipe->source); ?>"></div>
    </div>
    <div class="field">
        <label class="lbl" for="tip">A tip</label>
        <input class="input" id="tip" name="tip" maxlength="240" placeholder="Make ahead, storage, a safe swap" value="<?= Tools::e($recipe->tip); ?>">
    </div>

    <div class="form-actions">
        <button class="btn" type="submit">Save</button>
        <a class="btn ghost" href="/recipe?id=<?= (int) $recipe->id; ?>">Cancel</a>
        <?php if (!$is_new) { ?>
            <span class="push"></span>
            <button class="btn danger" type="submit" form="recipe-delete" onclick="return confirm('Delete this recipe? It is taken out of the plan.');">Delete</button>
        <?php } ?>
    </div>
</form>
<?php if (!$is_new) { ?>
    <form id="recipe-delete" method="post" action="/recipe/delete"><?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $recipe->id; ?>"></form>
<?php } ?>
