<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/plates/plate.edit.view.php
 * @Project: home.pixelated.io

 * Add or change a plate: its name, who it is for, and its parts ( ingredients for one adult serving, each with a role ).
 * Needs: $plate, $parts ( rows, with spare blank ones ), $ingredient_names.

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\Plate;

$is_new = !$plate->id;
$this->title = $is_new ? 'New plate' : $plate->name;
$csrf = Ui::csrf();
$controller = Application::$app->controller;

/** One part row ( shared/ingredient.line.view.php ): the same markup for every row and for the blank one the "Add" button copies */
$row = function (array $line, int $i) {
    $prefix = 'part';
    $last = 'role';
    include Application::$ROOT_DIR . '/comp/views/shared/ingredient.line.view.php';
};

?>
<p class="crumb"><a class="link-grow" href="/plates">Plates</a> / <?= $is_new ? 'New' : Ui::e($plate->name); ?></p>

<h1><?= $is_new ? 'New plate' : 'Edit plate'; ?></h1>

<datalist id="ingredient-names">
    <?php foreach ($ingredient_names as $name) { ?><option value="<?= Ui::e($name); ?>"><?php } ?>
</datalist>

<form id="plate-form" class="recipe-form" method="post" action="/plate">
    <?= $csrf; ?>
    <input type="hidden" name="id" value="<?= (int) $plate->id; ?>">

    <section class="person-card">
        <h2>The plate</h2>
        <div class="form">
            <div>
                <label class="lbl" for="name">Name</label>
                <input class="field" id="name" name="name" required maxlength="80" value="<?= Ui::e($plate->name); ?>" placeholder="Fish finger plate">
                <?= $controller->getError('name'); ?>
            </div>
            <div>
                <label class="lbl" for="audience">For</label>
                <select class="field" id="audience" name="audience" data-search="off"><?php foreach (Plate::AUDIENCES as $value => $label) { ?><option value="<?= $value; ?>"<?= $plate->audience === $value ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select>
                <p class="hint">The roll only gives it to people who are given plates and match.</p>
            </div>
            <div>
                <label class="lbl" for="animal">Contains</label>
                <select class="field" id="animal" name="animal" data-search="off"><?php foreach (Diet::ANIMAL as $value => $label) { ?><option value="<?= $value; ?>"<?= $plate->animal === $value ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select>
                <p class="hint">The most meat or fish in it. A fish plate is never given to a vegetarian or vegan.</p>
            </div>
            <div class="switches">
                <label class="switch"><input type="checkbox" name="favourite" value="1"<?= $plate->favourite ? ' checked' : ''; ?>><span>Favourite <small class="muted">( picked more often )</small></span></label>
                <label class="switch"><input type="checkbox" name="active" value="1"<?= $plate->active || $is_new ? ' checked' : ''; ?>><span>In the roll <small class="muted">( untick to pause it )</small></span></label>
            </div>
        </div>
    </section>

    <section class="person-card">
        <h2>Parts <small class="muted">for one adult</small></h2>
        <div class="ing-head" aria-hidden="true"><span>Ingredient</span><span>Quantity</span><span>Unit</span><span>Role</span><span></span></div>
        <div class="ing-lines" data-ing-lines>
            <?php foreach ($parts as $i => $line) { $row($line, $i); } ?>
        </div>
        <template data-ing-template><?php $row(['name' => '', 'quantity' => '', 'unit' => '', 'role' => 'main'], 9999); ?></template>
        <div class="row-actions"><button class="btn" type="button" data-ing-add><?= Ui::icon('plus'); ?>Add a part</button></div>
        <p class="hint">Start typing to pick one you have used before, or type a new one. A child's amount is scaled from their serving. Empty rows are ignored.</p>
    </section>

    <div class="recipe-actions">
        <button class="btn btn-primary" type="submit">Save the plate</button>
        <a class="btn" href="/plates">Cancel</a>
    </div>
</form>

<?php if (!$is_new) { ?>
    <details class="fold danger-zone">
        <summary class="fold-head"><span>Delete this plate</span><span class="muted">It is taken out of the plan too</span></summary>
        <form class="person-card" method="post" action="/plate/delete">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $plate->id; ?>">
            <p>This removes <b><?= Ui::e($plate->name); ?></b>. It cannot be undone.</p>
            <div class="row-actions"><button class="btn btn-danger" type="submit">Yes, delete it</button></div>
        </form>
    </details>
<?php } ?>
