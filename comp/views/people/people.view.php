<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 05:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/people/people.view.php
 * @Project: home.pixelated.io

 * People: who eats, what each person eats and avoids, how much, their picture. And the family: meal times and the repeat gap.
 * Needs: $family, $people ( all, active or not ), $person ( a blank one ), $ingredients, $avoids ( person id => [ ingredient id => name ] ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\Person;

$this->title = 'People';
$csrf = Ui::csrf();

/** One person's fields, the same for the add form and every edit form */
$fields = function (array $p, string $id) {
    $p = array_merge(['name' => '', 'kind' => 'adult', 'serving' => '1.00', 'hue' => 'sage', 'eats' => 'vegan', 'active' => 1, 'photo' => null,
                      'need_gluten_free' => 0, 'need_garlic_free' => 0, 'need_allium_free' => 0, 'need_low_fodmap' => 0], $p);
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
        <p class="lbl" style="margin:var(--s3) 0 0">And needs</p>
        <div class="flags">
            <?php foreach (Diet::FLAGS as $flag => $label) { ?>
                <label class="switch"><input type="checkbox" name="flags[<?= $flag; ?>]" value="1"<?= !empty($p['need_' . $flag]) ? ' checked' : ''; ?>><span><?= Ui::e($label); ?></span></label>
            <?php } ?>
        </div>
        <p class="hint">A meal has to suit everyone eating it, so the strictest of them wins. No alliums includes no garlic.</p>
    </fieldset>
    <label class="switch"><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : ''; ?>><span>Eats with us</span></label>
    <p class="hint">Off removes them from every meal, the amounts in recipes and the shopping list. They stay here.</p>
<?php };

?>
<div class="page-head">
    <div>
        <h1>People</h1>
        <p>Who eats, what each person eats and avoids, and how much. A person is not a login: the child has none.</p>
    </div>
    <div class="actions"><a class="btn" href="/ingredients">Ingredients</a><a class="btn" href="/users">Logins</a></div>
</div>

<details class="fold">
<summary class="fold-head"><span>The family</span><span class="muted"><?= Ui::e($family->name); ?>, lunch <?= Ui::e(substr($family->lunch_time, 0, 5)); ?>, dinner <?= Ui::e(substr($family->dinner_time, 0, 5)); ?>, a recipe repeats after <?= (int) $family->repeat_gap; ?> days, week starts <?= Ui::e(date('l', strtotime('monday +' . ((int) $family->week_start_day - 1) . ' days'))); ?></span></summary>
<form class="person-card" method="post" action="/people/family">
    <?= $csrf; ?>
    <div class="grid-2">
        <div><label class="lbl" for="fam-name">Family name</label><input class="field" id="fam-name" name="name" required maxlength="80" value="<?= Ui::e($family->name); ?>"></div>
        <div><label class="lbl" for="fam-gap">Days before a recipe repeats</label><input class="field" id="fam-gap" name="repeat_gap" type="number" min="0" max="30" value="<?= (int) $family->repeat_gap; ?>">
            <p class="hint">The roll keeps the same recipe at least this far apart.</p></div>
        <div><label class="lbl" for="fam-week">The week starts on</label>
            <select class="field" id="fam-week" name="week_start_day"><?php foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $n => $day) { ?><option value="<?= $n; ?>"<?= (int) $family->week_start_day === $n ? ' selected' : ''; ?>><?= $day; ?></option><?php } ?></select>
            <p class="hint">Runs seven days, so it ends the day before: <?= Ui::e(date('l', strtotime('last ' . [1 => 'sunday', 2 => 'monday', 3 => 'tuesday', 4 => 'wednesday', 5 => 'thursday', 6 => 'friday', 7 => 'saturday'][(int) $family->week_start_day]))); ?>. The planner and the Away grid page by this week.</p></div>
        <div><label class="lbl" for="fam-lunch">Lunch is at</label><input class="field" id="fam-lunch" name="lunch_time" type="time" required value="<?= Ui::e(substr($family->lunch_time, 0, 5)); ?>"></div>
        <div><label class="lbl" for="fam-dinner">Dinner is at</label><input class="field" id="fam-dinner" name="dinner_time" type="time" required value="<?= Ui::e(substr($family->dinner_time, 0, 5)); ?>">
            <p class="hint">A meal is "done" once its time has gone. The roll never touches today.</p></div>
    </div>
    <div class="row-actions"><button class="btn btn-primary" type="submit">Save the family</button></div>
</form>
</details>

<div class="people-grid">
    <?php foreach ($people as $p) {
        $mine = $avoids[(int) $p['id']] ?? []; ?>
        <article class="person-card" id="person-<?= (int) $p['id']; ?>" data-hue="<?= Ui::e($p['hue']); ?>">
            <h2><?= Ui::e($p['name']); ?><?= $p['active'] ? '' : ' <span class="pill">Not eating with us</span>'; ?></h2>
            <form class="form" method="post" action="/person" enctype="multipart/form-data">
                <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $p['id']; ?>">
                <?php $fields($p, (string) $p['id']); ?>
                <div class="row-actions">
                    <button class="btn btn-primary" type="submit">Save <?= Ui::e($p['name']); ?></button>
                    <span class="push"></span>
                    <button class="btn" type="submit" form="del-<?= (int) $p['id']; ?>" onclick="return confirm('Remove <?= Ui::e($p['name']); ?> and their absences?');">Remove</button>
                </div>
            </form>
            <form id="del-<?= (int) $p['id']; ?>" method="post" action="/person/delete"><?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $p['id']; ?>"></form>

            <div class="avoid-set">
                <h3>Avoids these ingredients</h3>
                <div class="chips">
                    <?php foreach ($mine as $ingredient_id => $ingredient_name) { ?>
                        <form method="post" action="/person/avoid/remove" class="inline">
                            <?= $csrf; ?><input type="hidden" name="person_id" value="<?= (int) $p['id']; ?>"><input type="hidden" name="ingredient_id" value="<?= (int) $ingredient_id; ?>">
                            <button class="chip" type="submit" aria-label="Stop avoiding <?= Ui::e($ingredient_name); ?>" title="Tap to remove"><?= Ui::e($ingredient_name); ?> <?= Ui::icon('close'); ?></button>
                        </form>
                    <?php } ?>
                    <?php if (!$mine) { ?><p class="muted">Nothing in particular.</p><?php } ?>
                </div>
                <form class="avoid-add" method="post" action="/person/avoid">
                    <?= $csrf; ?><input type="hidden" name="person_id" value="<?= (int) $p['id']; ?>">
                    <label class="visually-hidden" for="avoid-<?= (int) $p['id']; ?>">Add an ingredient <?= Ui::e($p['name']); ?> avoids</label>
                    <select class="field" id="avoid-<?= (int) $p['id']; ?>" name="ingredient_id" required>
                        <option value="">Choose...</option>
                        <?php foreach ($ingredients as $ingredient) { if (isset($mine[(int) $ingredient['id']])) { continue; } ?><option value="<?= (int) $ingredient['id']; ?>"><?= Ui::e($ingredient['name']); ?></option><?php } ?>
                    </select>
                    <button class="btn" type="submit"><?= Ui::icon('plus'); ?>Add</button>
                </form>
                <p class="hint">A recipe that has one of these does not suit <?= Ui::e($p['name']); ?>, so it does not suit any meal they are eating.</p>
            </div>
        </article>
    <?php } ?>

</div>

<details class="fold fold-add">
    <summary class="btn"><?= Ui::icon('plus'); ?>Add a person</summary>
    <form class="person-card" method="post" action="/person" enctype="multipart/form-data">
        <?= $csrf; ?>
        <div class="form"><?php $fields([], 'new'); ?>
            <div class="row-actions"><button class="btn btn-primary" type="submit">Add</button></div>
        </div>
    </form>
</details>
