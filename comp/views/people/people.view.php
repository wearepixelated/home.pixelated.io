<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:40:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/people/people.view.php
 * @Project: home.pixelated.io

 * People: a short list, one summary card per person. A card opens that person's own page ( /person ). The family settings and Add a person are here.
 * Needs: $family, $people, $presets ( person id => preset => [ selected, of ] ), $avoids ( person id => ingredient id => row ), $away ( person id => [ start_date, end_date ] ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\DietPresets;
use homeadmin\models\Person;

$this->title = 'People';
$csrf = Ui::csrf();
$today = date('Y-m-d');
/** The diet buttons a person has fully on, as the diet's name ( the moderate ones are part of low FODMAP ) */
$diets = function (int $id) use ($presets) {
    $out = [];
    foreach (DietPresets::PRESETS as $preset => $def) {
        [$selected, $total] = $presets[$id][$preset] ?? [0, 0];
        if ($total > 0 && $selected >= $total) {
            $out[$def['flag']] = Diet::FLAGS[$def['flag']];
        }
    }
    return $out;
};

?>
<div class="page-head">
    <div>
        <h1>People</h1>
        <p>Who eats, and what each person eats and avoids. Open a person for everything about them.</p>
    </div>
    <div class="actions"><a class="btn" href="/ingredients">Ingredients</a><a class="btn" href="/users">Logins</a></div>
</div>

<div class="people-cards">
    <?php foreach ($people as $p) { $id = (int) $p['id']; $mine = $avoids[$id] ?? []; $gone = $away[$id] ?? null; ?>
        <a class="pcard" href="/person?id=<?= $id; ?>" data-hue="<?= Ui::e($p['hue']); ?>">
            <span class="pcard-top">
                <?= Ui::badge($p); ?>
                <span><h2><?= Ui::e($p['name']); ?></h2><span class="sub"><?= Ui::e(Person::KINDS[$p['kind']] ?? ''); ?>, <?= Ui::e(rtrim(rtrim((string) $p['serving'], '0'), '.') ?: '1'); ?> <?= (float) $p['serving'] === 1.0 ? 'serving' : 'servings'; ?><?= $p['active'] ? '' : ', not eating with us'; ?></span></span>
            </span>
            <span class="chips"><span class="pill"><?= Ui::e(Diet::LEVELS[$p['eats']] ?? ''); ?></span><?php foreach ($diets($id) as $label) { ?><span class="pill"><?= Ui::e($label); ?></span><?php } ?></span>
            <span class="stat">
                <span><?= count($mine) ? count($mine) . ' ' . (count($mine) === 1 ? 'ingredient' : 'ingredients') . ' avoided' : 'Nothing avoided'; ?></span>
                <?php if ($gone) { ?><span class="headsup"><?= Ui::icon('alert'); ?><?= $gone['start_date'] <= $today ? 'Away until ' . Ui::e(Ui::nice($gone['end_date'])) : 'Away from ' . Ui::e(Ui::nice($gone['start_date'])); ?></span><?php } else { ?><span>Eating with us</span><?php } ?>
            </span>
        </a>
    <?php } ?>
    <div class="pcard add">
    <details class="fold-add">
        <summary><?= Ui::icon('plus'); ?><b>Add a person</b><span class="sub">A name, adult or child, and how much they eat</span></summary>
        <form class="person-card" method="post" action="/person" enctype="multipart/form-data">
            <?= $csrf; ?>
            <div class="form"><?php $p = []; $id = 'new'; include __DIR__ . '/person.fields.view.php'; ?>
                <div class="row-actions"><button class="btn btn-primary" type="submit">Add</button></div>
            </div>
        </form>
    </details>
    </div>
</div>

<details class="fold">
<summary class="fold-head"><span>The family</span><span class="muted"><?= Ui::e($family->name); ?>, lunch <?= Ui::e(substr($family->lunch_time, 0, 5)); ?>, dinner <?= Ui::e(substr($family->dinner_time, 0, 5)); ?>, a recipe repeats after <?= (int) $family->repeat_gap; ?> days, week starts <?= Ui::e(date('l', strtotime('monday +' . ((int) $family->week_start_day - 1) . ' days'))); ?></span></summary>
<form class="person-card" method="post" action="/people/family">
    <?= $csrf; ?>
    <div class="grid-2">
        <div><label class="lbl" for="fam-name">Family name</label><input class="field" id="fam-name" name="name" required maxlength="80" value="<?= Ui::e($family->name); ?>"></div>
        <div><label class="lbl" for="fam-gap">Days before a recipe repeats</label><input class="field" id="fam-gap" name="repeat_gap" type="number" min="0" max="30" value="<?= (int) $family->repeat_gap; ?>">
            <p class="hint">The roll keeps the same recipe at least this far apart.</p></div>
        <div><label class="lbl" for="fam-plate">Most times a plate is served in a week</label><input class="field" id="fam-plate" name="plate_max_per_week" type="number" min="1" max="14" value="<?= (int) $family->plate_max_per_week; ?>">
            <p class="hint">The roll spreads plates out and never serves the same one more often than this.</p></div>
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
