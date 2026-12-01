<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/people/person.fields.view.php
 * @Project: home.pixelated.io

 * One person's profile fields, the same for the Add form and the Profile tab. Included by the page, which sets $p ( the person as an array ) and $id ( a string for the field ids ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\Person;

$p = array_merge(['name' => '', 'kind' => 'adult', 'serving' => '1.00', 'hue' => 'sage', 'eats' => 'vegan', 'active' => 1, 'plates' => 0, 'photo' => null], $p);
?>
    <div class="person-top">
    <div class="photo-edit">
        <?= Ui::badge($p); ?>
        <?php // the file chooser lives behind the camera: tapping it opens the browse dialog, no field is shown ?>
        <label class="photo-btn" title="<?= empty($p['photo']) ? 'Add a picture' : 'Change the picture'; ?>">
            <?= Ui::icon('camera'); ?><span class="visually-hidden"><?= empty($p['photo']) ? 'Add a picture' : 'Change the picture'; ?></span>
            <input class="visually-hidden" id="photo-<?= $id; ?>" name="photo" type="file" accept="image/*" data-photo-preview>
        </label>
    </div>
    <div class="photo-note">
        <p class="muted" data-photo-note><?= empty($p['photo']) ? 'No picture yet' : 'Tap the camera to change it'; ?></p>
        <?php if (!empty($p['photo'])) { ?><label class="switch"><input type="checkbox" name="remove_photo" value="1"><span>Remove the picture</span></label><?php } ?>
    </div>
</div>
<div class="grid-2">
    <div><label class="lbl" for="name-<?= $id; ?>">Name</label><input class="field" id="name-<?= $id; ?>" name="name" required maxlength="60" value="<?= Ui::e($p['name']); ?>"></div>
    <div><label class="lbl" for="kind-<?= $id; ?>">Adult or child</label>
        <select class="field" id="kind-<?= $id; ?>" name="kind"><?php foreach (Person::KINDS as $value => $label) { ?><option value="<?= $value; ?>"<?= $p['kind'] === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select></div>
    <div><label class="lbl" for="serving-<?= $id; ?>">Serving</label>
        <input class="field" id="serving-<?= $id; ?>" name="serving" type="number" min="0.25" max="3" step="0.25" inputmode="decimal" value="<?= Ui::e(rtrim(rtrim((string) $p['serving'], '0'), '.') ?: '1'); ?>">
        <p class="hint">In quarters of an adult: 1 is a full adult, 0.5 half, 0.25 a small child.</p></div>
    <div><label class="lbl" for="hue-<?= $id; ?>">Colour</label>
        <select class="field" id="hue-<?= $id; ?>" name="hue"><?php foreach (Person::HUES as $value => $label) { ?><option value="<?= $value; ?>"<?= $p['hue'] === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?></select></div>
</div>
<fieldset class="needs-set">
    <legend class="lbl">What they eat</legend>
    <select class="field" name="eats" aria-label="What they eat"><?php foreach (Diet::LEVELS as $value => $label) { ?><option value="<?= $value; ?>"<?= $p['eats'] === $value ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select>
    <p class="hint">A meal has to suit everyone eating it, so the strictest of them wins. What they avoid is below ( the diet buttons ), once they are saved.</p>
</fieldset>
<label class="switch"><input type="checkbox" name="plates" value="1"<?= $p['plates'] ? ' checked' : ''; ?>><span>Given plates</span></label>
<p class="hint">Instead of the family recipe, a meal is a plate of parts the roll picks ( see Plates ). The family meal can still be chosen for a day.</p>
<label class="switch"><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : ''; ?>><span>Eats with us</span></label>
<p class="hint">Off removes them from every meal, the amounts in recipes and the shopping list. They stay here.</p>
