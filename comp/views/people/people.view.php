<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/people/people.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\Person;

$this->title = 'People';
$page_title = 'People';
$page_sub = 'The family, and who eats. A person is not a login: the child has none.';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Application::$app->controller->csrfField();

// one person's fields, shared by the add form and every edit form
$fields = function (Person|array $p, string $id) { $p = (object) (is_array($p) ? $p : get_object_vars($p)); ?>
    <div class="form-grid">
        <div class="field"><label class="lbl" for="name-<?= $id; ?>">Name</label><input class="input" id="name-<?= $id; ?>" name="name" required maxlength="60" value="<?= Tools::e($p->name); ?>"></div>
        <div class="field">
            <label class="lbl" for="kind-<?= $id; ?>">Adult or child</label>
            <select class="input" id="kind-<?= $id; ?>" name="kind"><?php foreach (Person::KINDS as $value => $label) { ?><option value="<?= $value; ?>"<?= $p->kind === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select>
        </div>
        <div class="field">
            <label class="lbl" for="serving-<?= $id; ?>">Serving</label>
            <input class="input" id="serving-<?= $id; ?>" name="serving" inputmode="decimal" value="<?= Tools::e($p->serving); ?>">
            <p class="hint">1 is a full adult, 0.5 half.</p>
        </div>
        <div class="field">
            <label class="lbl" for="hue-<?= $id; ?>">Colour</label>
            <select class="input" id="hue-<?= $id; ?>" name="hue"><?php foreach (Person::HUES as $value => $label) { ?><option value="<?= $value; ?>"<?= $p->hue === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select>
        </div>
        <div class="field"><label class="switch"><input type="checkbox" name="active" value="1"<?= $p->active ? ' checked' : ''; ?>><span><b>Eats with us</b></span></label></div>
    </div>
<?php };

?>
<form class="panel form-card" method="post" action="/people/family">
    <?= $csrf; ?>
    <h3>The family</h3>
    <div class="form-grid">
        <div class="field"><label class="lbl" for="fam-name">Family name</label><input class="input" id="fam-name" name="name" required maxlength="80" value="<?= Tools::e($family->name); ?>"></div>
        <div class="field">
            <label class="lbl" for="fam-gap">Days before a recipe repeats</label>
            <input class="input" id="fam-gap" name="repeat_gap" type="number" min="0" max="30" value="<?= (int) $family->repeat_gap; ?>">
            <p class="hint">The roll keeps the same recipe at least this far apart when it can.</p>
        </div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Save</button></div>
</form>

<?php foreach ($people as $p) { ?>
    <form class="panel form-card person-card" method="post" action="/person">
        <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $p['id']; ?>">
        <h3><span class="pill <?= Tools::e($p['hue']); ?>"><?= Tools::e($p['name']); ?></span></h3>
        <?php $fields($p, (string) $p['id']); ?>
        <div class="form-actions">
            <button class="btn" type="submit">Save</button>
            <span class="push"></span>
            <button class="btn danger" type="submit" form="del-<?= (int) $p['id']; ?>" onclick="return confirm('Remove <?= Tools::e($p['name']); ?> and their absences?');">Remove</button>
        </div>
    </form>
    <form id="del-<?= (int) $p['id']; ?>" method="post" action="/person/delete"><?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $p['id']; ?>"></form>
<?php } ?>

<form class="panel form-card" method="post" action="/person">
    <?= $csrf; ?>
    <h3>Add a person</h3>
    <?php $fields($person, 'new'); ?>
    <div class="form-actions"><button class="btn soft" type="submit">Add</button></div>
</form>
