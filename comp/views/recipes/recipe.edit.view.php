<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipe.edit.view.php
 * @Project: home.pixelated.io

 * Add or change a recipe: the dish, its ingredients ( for one adult ), the method, and the details.
 * Needs: $recipe, $lines ( ingredient rows, with spare blank ones ), $ingredient_names, $has_garlic.

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\planning\Units;
use homeadmin\models\Recipe;

$is_new = !$recipe->id;
$this->title = $is_new ? 'New recipe' : 'Edit ' . Recipe::title($recipe->name);
$csrf = Ui::csrf();
$controller = Application::$app->controller;
$back = $is_new ? '/recipes' : '/recipe?id=' . (int) $recipe->id;
$number = fn($value) => $value === '' || $value === null ? '' : rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');

/** One ingredient row: the same markup for every row and for the blank one the "Add" button copies */
$row = function (array $line, int $i) use ($number) { ?>
    <div class="ing-line" data-ing-row>
        <label class="visually-hidden" for="ing-name-<?= $i; ?>">Ingredient <?= $i + 1; ?></label>
        <input class="field" id="ing-name-<?= $i; ?>" name="ing_name[]" list="ingredient-names" maxlength="100" placeholder="Ingredient" autocomplete="off" value="<?= Ui::e($line['name']); ?>">
        <label class="visually-hidden" for="ing-qty-<?= $i; ?>">Quantity for ingredient <?= $i + 1; ?></label>
        <input class="field" id="ing-qty-<?= $i; ?>" name="ing_qty[]" inputmode="decimal" placeholder="Qty" value="<?= Ui::e($number($line['quantity'])); ?>">
        <label class="visually-hidden" for="ing-unit-<?= $i; ?>">Unit for ingredient <?= $i + 1; ?></label>
        <select class="field" id="ing-unit-<?= $i; ?>" name="ing_unit[]" data-search="off">
            <?php $units = Units::CHOICES; if ($line['unit'] !== '' && !in_array($line['unit'], $units, true)) { $units[] = $line['unit']; }
            foreach ($units as $unit) { ?>
                <option value="<?= Ui::e($unit); ?>"<?= $line['unit'] === $unit ? ' selected' : ''; ?>><?= $unit === '' ? 'each' : Ui::e($unit); ?></option>
            <?php } ?>
        </select>
        <button class="ing-clear" type="button" data-ing-clear aria-label="Clear this ingredient"><?= Ui::icon('close'); ?></button>
    </div>
<?php };

?>
<p class="crumb"><a class="link-grow" href="/recipes">Recipes</a> / <?= $is_new ? 'New' : '<a class="link-grow" href="' . $back . '">' . Ui::e(Recipe::title($recipe->name)) . '</a>'; ?></p>

<div class="page-head">
    <div>
        <h1><?= $is_new ? 'New recipe' : 'Edit recipe'; ?></h1>
        <p>Quantities are for one adult. The planner and the shopping list scale them to who is eating.</p>
    </div>
    <div class="actions">
        <a class="btn" href="<?= $back; ?>">Cancel</a>
        <button class="btn btn-primary" type="submit" form="recipe-form">Save</button>
    </div>
</div>

<datalist id="ingredient-names">
    <?php foreach ($ingredient_names as $name) { ?><option value="<?= Ui::e($name); ?>"><?php } ?>
</datalist>

<form id="recipe-form" class="recipe-form" method="post" action="/recipe">
    <?= $csrf; ?>
    <input type="hidden" name="id" value="<?= (int) $recipe->id; ?>">

    <section class="person-card">
        <h2>The dish</h2>
        <div class="form">
            <div>
                <label class="lbl" for="name">Name</label>
                <input class="field" id="name" name="name" required maxlength="120" value="<?= Ui::e($recipe->name); ?>" placeholder="Red lentil dal with spinach">
                <?= $controller->getError('name'); ?>
            </div>
            <div class="grid-3">
                <div>
                    <label class="lbl" for="meal">Suits</label>
                    <select class="field" id="meal" name="meal" data-search="off"><?php foreach (Recipe::MEALS as $value => $label) { ?><option value="<?= $value; ?>"<?= $recipe->meal === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select>
                    <p class="hint">The roll only puts it in a matching meal.</p>
                </div>
                <div>
                    <label class="lbl" for="animal">What it is</label>
                    <select class="field" id="animal" name="animal" data-search="off"><?php foreach (Diet::ANIMAL as $value => $label) { ?><option value="<?= $value; ?>"<?= $recipe->animal === $value ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select>
                    <p class="hint">A vegan person only gets vegan dishes.</p>
                </div>
                <div>
                    <label class="lbl" for="diet">Free from</label>
                    <select class="field" id="diet" name="diet" data-search="off"><?php foreach (Recipe::DIETS as $value => $label) { ?><option value="<?= $value; ?>"<?= $recipe->diet === $value ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select>
                    <p class="hint">Each level includes the one before. Garlic and onion are worked out from the ingredients.</p>
                </div>
            </div>
            <div class="switches">
                <label class="switch"><input type="checkbox" name="favourite" value="1"<?= $recipe->favourite ? ' checked' : ''; ?>><span>Favourite <small class="muted">( picked about three times as often )</small></span></label>
                <label class="switch"><input type="checkbox" name="active" value="1"<?= $recipe->active || $is_new ? ' checked' : ''; ?>><span>In the roll <small class="muted">( untick to pause it )</small></span></label>
            </div>
        </div>
    </section>

    <section class="person-card">
        <h2>Ingredients <small class="muted">for one adult</small></h2>
        <?php if ($has_garlic) { ?><p class="note"><b>Has garlic.</b> <?= Ui::e(Recipe::GARLIC_SWAP); ?></p><?php } ?>
        <div class="ing-head" aria-hidden="true"><span>Ingredient</span><span>Quantity</span><span>Unit</span><span></span></div>
        <div class="ing-lines" data-ing-lines>
            <?php foreach ($lines as $i => $line) { $row($line, $i); } ?>
        </div>
        <template data-ing-template><?php $row(['name' => '', 'quantity' => '', 'unit' => ''], 9999); ?></template>
        <div class="row-actions"><button class="btn" type="button" data-ing-add><?= Ui::icon('plus'); ?>Add an ingredient</button></div>
        <p class="hint">Start typing to pick one you have used before, or type a new one. Empty rows are ignored.</p>
    </section>

    <section class="person-card">
        <h2>Method</h2>
        <div class="form">
            <div>
                <label class="lbl" for="method">One step to a line</label>
                <textarea class="field" id="method" name="method" rows="12" maxlength="12000" data-step-count="#step-count" placeholder="Heat the oil in a wide pan over a medium heat..."><?= Ui::e(implode("\n", Recipe::steps($recipe->method))); ?></textarea>
                <p class="hint"><span id="step-count"></span> Say how hot, how long, and how you know it is done.</p>
            </div>
        </div>
    </section>

    <section class="person-card">
        <h2>Details</h2>
        <div class="form">
            <div class="grid-2">
                <div><label class="lbl" for="prep_minutes">Prep, minutes</label><input class="field" id="prep_minutes" name="prep_minutes" type="number" min="0" max="1440" step="5" inputmode="numeric" value="<?= Ui::e($recipe->prep_minutes); ?>"></div>
                <div><label class="lbl" for="cook_minutes">Cook, minutes</label><input class="field" id="cook_minutes" name="cook_minutes" type="number" min="0" max="1440" step="5" inputmode="numeric" value="<?= Ui::e($recipe->cook_minutes); ?>"></div>
            </div>
            <div><label class="lbl" for="source">Where it is from</label><input class="field" id="source" name="source" maxlength="200" placeholder="A book and page, or a link" value="<?= Ui::e($recipe->source); ?>"></div>
            <div><label class="lbl" for="tip">A tip</label><input class="field" id="tip" name="tip" maxlength="240" placeholder="Make ahead, storage, a safe swap" value="<?= Ui::e($recipe->tip); ?>"></div>
        </div>
    </section>

    <div class="recipe-actions">
        <button class="btn btn-primary" type="submit">Save the recipe</button>
        <a class="btn" href="<?= $back; ?>">Cancel</a>
    </div>
</form>

<?php if (!$is_new) { ?>
    <details class="fold danger-zone">
        <summary class="fold-head"><span>Delete this recipe</span><span class="muted">It is taken out of the plan too</span></summary>
        <form class="person-card" method="post" action="/recipe/delete">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $recipe->id; ?>">
            <p>This removes <b><?= Ui::e(Recipe::title($recipe->name)); ?></b> and any meal that uses it. It cannot be undone.</p>
            <div class="row-actions"><button class="btn btn-danger" type="submit">Yes, delete it</button></div>
        </form>
    </details>
<?php } ?>
