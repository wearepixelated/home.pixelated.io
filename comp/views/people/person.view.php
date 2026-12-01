<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:55:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/people/person.view.php
 * @Project: home.pixelated.io

 * One person: a large header, then the tabs Profile, Diet and Away. Each tab is its own address.
 * Needs: $person ( a Person ), $tab, $groups ( the ingredient selector's rows, Diet tab only ), $presets ( preset => [ selected, of ] ), $avoiding, $some, $absences, $family.

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\DietPresets;
use homeadmin\models\Person;

$pid = (int) $person->id;
$me = ['id' => $pid, 'name' => $person->name, 'hue' => $person->hue, 'photo' => $person->photo, 'kind' => $person->kind, 'serving' => $person->serving, 'eats' => $person->eats, 'active' => $person->active, 'plates' => $person->plates];
$this->title = $person->name;
$csrf = Ui::csrf();
$today = date('Y-m-d');
$diets = [];
foreach (DietPresets::PRESETS as $preset => $def) {
    [$selected, $total] = $presets[$preset] ?? [0, 0];
    if ($total > 0 && $selected >= $total) {
        $diets[$def['flag']] = Diet::FLAGS[$def['flag']];
    }
}
$here = fn(string $t) => '/person?id=' . $pid . '&tab=' . $t;
$range = fn(array $a) => $a['start_date'] === $a['end_date'] ? Ui::nice($a['start_date']) : Ui::nice($a['start_date']) . ' to ' . Ui::nice($a['end_date']);

?>
<p class="crumb"><a class="link-grow" href="/people">People</a> / <?= Ui::e($person->name); ?></p>

<header class="phead" data-hue="<?= Ui::e($person->hue); ?>">
    <?= Ui::badge($me); ?>
    <div>
        <h1><?= Ui::e($person->name); ?></h1>
        <div class="meta">
            <span class="pill"><?= Ui::e(Diet::LEVELS[$person->eats] ?? ''); ?></span>
            <span class="pill"><?= Ui::e(Person::KINDS[$person->kind] ?? ''); ?></span>
            <span class="pill"><?= Ui::e(rtrim(rtrim((string) $person->serving, '0'), '.') ?: '1'); ?> <?= (float) $person->serving === 1.0 ? 'serving' : 'servings'; ?></span>
            <?php foreach ($diets as $label) { ?><span class="pill"><?= Ui::e($label); ?></span><?php } ?>
            <?php if (!$person->active) { ?><span class="pill">Not eating with us</span><?php } ?>
        </div>
        <p class="line">Avoids <b data-picker-count="avoid"><?= (int) $avoiding; ?></b> <?= $avoiding === 1 ? 'ingredient' : 'ingredients'; ?><?= $some ? ', can have some of <b data-picker-count="some">' . (int) $some . '</b>' : ''; ?>.
            <?php if ($absences) { $next = $absences[0]; ?><span class="headsup"><?= Ui::icon('alert'); ?><?= $next['start_date'] <= $today ? 'Away until ' . Ui::e(Ui::nice($next['end_date'])) : 'Away from ' . Ui::e(Ui::nice($next['start_date'])); ?></span><?php } ?></p>
    </div>
    <div class="actions"><a class="btn" href="<?= $here('away'); ?>#mark"><?= Ui::icon('planner'); ?>Mark away</a></div>
</header>

<nav class="tabs" aria-label="<?= Ui::e($person->name); ?>">
    <a href="<?= $here('profile'); ?>"<?= $tab === 'profile' ? ' aria-selected="true"' : ''; ?>>Profile</a>
    <a href="<?= $here('diet'); ?>"<?= $tab === 'diet' ? ' aria-selected="true"' : ''; ?>>Diet <span class="count"><b data-picker-count="avoid"><?= (int) $avoiding; ?></b> avoided</span></a>
    <a href="<?= $here('away'); ?>"<?= $tab === 'away' ? ' aria-selected="true"' : ''; ?>>Away<?= $absences ? ' <span class="count">' . count($absences) . '</span>' : ''; ?></a>
    <span class="soon" title="For child recipes, later">Meals ( later )</span>
</nav>

<?php if ($tab === 'profile') { ?>
    <form class="person-card" method="post" action="/person" enctype="multipart/form-data">
        <?= $csrf; ?><input type="hidden" name="id" value="<?= $pid; ?>">
        <div class="form"><?php $p = $me; $id = (string) $pid; include __DIR__ . '/person.fields.view.php'; ?>
            <div class="row-actions"><button class="btn btn-primary" type="submit">Save <?= Ui::e($person->name); ?></button></div>
        </div>
    </form>
    <details class="fold danger-zone">
        <summary class="fold-head"><span>Remove <?= Ui::e($person->name); ?></span><span class="muted">And their absences. Their meals stay.</span></summary>
        <form class="person-card" method="post" action="/person/delete">
            <?= $csrf; ?><input type="hidden" name="id" value="<?= $pid; ?>">
            <p>This removes <b><?= Ui::e($person->name); ?></b>, what they avoid and their time away. It cannot be undone.</p>
            <div class="row-actions"><button class="btn btn-danger" type="submit">Yes, remove them</button></div>
        </form>
    </details>
<?php } elseif ($tab === 'diet') { ?>
    <section class="person-card presets">
        <h2>Diet buttons</h2>
        <p class="muted">A button picks every ingredient it covers. Tap it again to clear it. Then fine-tune below: brown onion, no; red onion, a spoonful is fine.</p>
        <div class="chips" role="group" aria-label="Diet buttons for <?= Ui::e($person->name); ?>">
            <?php foreach (DietPresets::PRESETS as $preset => $def) { [$selected, $total] = $presets[$preset] ?? [0, 0]; $full = $total > 0 && $selected >= $total; ?>
                <form method="post" action="/person/diet" class="inline" data-diet-form>
                    <?= $csrf; ?><input type="hidden" name="person_id" value="<?= $pid; ?>"><input type="hidden" name="preset" value="<?= $preset; ?>">
                    <button class="chip" type="submit" aria-pressed="<?= $full ? 'true' : 'false'; ?>" data-part="<?= $selected > 0 && !$full ? 'some' : 'none'; ?>"
                            title="<?= $full ? 'Tap to clear all ' . $total : 'Tap to select all ' . $total . ' of these'; ?>"><?= Ui::e($def['label']); ?> <span class="cnt"><?= $selected; ?>/<?= $total; ?></span></button>
                </form>
            <?php } ?>
        </div>
    </section>
    <?php $person_id = $pid; include Application::$ROOT_DIR . '/comp/views/shared/ingredient.picker.view.php'; ?>
<?php } else { ?>
    <section class="person-card" id="mark">
        <h2>Away</h2>
        <p class="muted">Meals <?= Ui::e($person->name); ?> is not eating. The planner and the shopping list leave them out.</p>
        <?php foreach ($absences as $a) { ?>
            <form class="absence" method="post" action="/absence/delete">
                <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $a['id']; ?>"><input type="hidden" name="back" value="<?= Ui::e($here('away')); ?>">
                <span><b><?= Ui::e($range($a)); ?></b><span class="muted"><?= $a['slot'] === 'both' ? 'Lunch and dinner' : ucfirst($a['slot']); ?><?= $a['note'] ? ' . ' . Ui::e($a['note']) : ''; ?></span></span>
                <button class="btn" type="submit">Remove</button>
            </form>
        <?php } ?>
        <?php if (!$absences) { ?><p class="hint">Nothing booked. Mark <?= Ui::e($person->name); ?> away for a fast or a trip.</p><?php } ?>
        <form class="form away-add" method="post" action="/absence">
            <?= $csrf; ?><input type="hidden" name="person_id" value="<?= $pid; ?>"><input type="hidden" name="back" value="<?= Ui::e($here('away')); ?>">
            <h3>Mark <?= Ui::e($person->name); ?> away</h3>
            <div class="grid-2">
                <div><label class="lbl" for="away-from">From</label><input class="field" id="away-from" name="start_date" type="date" required value="<?= $today; ?>"></div>
                <div><label class="lbl" for="away-to">To</label><input class="field" id="away-to" name="end_date" type="date" required value="<?= $today; ?>"></div>
                <div><label class="lbl" for="away-meals">Meals</label><select class="field" id="away-meals" name="slot" data-search="off"><option value="both">Lunch and dinner</option><option value="lunch">Lunch only</option><option value="dinner">Dinner only</option></select></div>
                <div><label class="lbl" for="away-note">A note</label><input class="field" id="away-note" name="note" maxlength="120" placeholder="A trip, a fast"></div>
            </div>
            <div class="row-actions"><button class="btn btn-primary" type="submit"><?= Ui::icon('plus'); ?>Save</button><a class="link-grow" href="/absences">Away for everyone</a></div>
        </form>
    </section>
<?php } ?>
