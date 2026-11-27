<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/planner/planner.view.php
 * @Project: home.pixelated.io

 * The week: a row a day, lunch and dinner as big tiles, who is eating as dots, one lock a day.
 * Needs: $from, $to, $previous, $next, $today, $dates, $people, $plan, $eating, $recipes, $times ( MealTimes ), $now.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\MealPlan;
use homeadmin\models\Recipe;

$this->title = 'Planner';
$csrf = Ui::csrf();
$range = date('j', strtotime($from)) . ' to ' . date('j M', strtotime($to));
$planned = count(array_filter($plan, fn($row) => !empty($row['recipe_id'])));

?>
<div class="page-head">
    <div>
        <h1>The week</h1>
        <p><?= $range; ?>. <?= $planned; ?> of 14 meals planned.</p>
    </div>
    <div class="actions">
        <a class="round" href="/planner?week=<?= $previous; ?>" aria-label="Previous week">&lsaquo;</a>
        <a class="round" href="/planner?week=<?= $next; ?>" aria-label="Next week">&rsaquo;</a>
        <form class="roll-form" method="post" action="/planner/roll">
            <?= $csrf; ?>
            <input type="hidden" name="week" value="<?= $from; ?>">
            <button class="btn" type="submit"><?= Ui::icon('dice'); ?>Roll the week</button>
            <details class="roll-options">
                <summary class="btn btn-quiet">Options</summary>
                <div class="roll-panel">
                    <label class="lbl" for="roll-weeks">How many weeks</label>
                    <select class="field" id="roll-weeks" name="weeks"><?php foreach ([1 => 'This week', 2 => '2 weeks', 3 => '3 weeks', 4 => '4 weeks'] as $weeks => $label) { ?><option value="<?= $weeks; ?>"><?= $label; ?></option><?php } ?></select>
                    <label class="lbl" for="roll-diet">Which recipes</label>
                    <select class="field" id="roll-diet" name="diet"><option value="">Any recipe</option><?php foreach (Recipe::FILTERS as $value => $label) { ?><option value="<?= $value; ?>"><?= Ui::e($label); ?></option><?php } ?></select>
                    <label class="lbl" for="roll-mode">What to do</label>
                    <select class="field" id="roll-mode" name="mode"><option value="fill">Fill the empty meals</option><option value="redo">Deal everything again</option></select>
                    <p class="hint">Rolling starts tomorrow. Today and earlier days are never rolled, and a locked day is left alone.</p>
                </div>
            </details>
        </form>
        <form method="post" action="/shopping/build">
            <?= $csrf; ?><input type="hidden" name="from" value="<?= $from; ?>"><input type="hidden" name="to" value="<?= $to; ?>">
            <button class="btn btn-primary" type="submit"><?= Ui::icon('shopping'); ?>Shop for this week</button>
        </form>
    </div>
</div>

<?php if (!$recipes) { ?>
    <div class="week-empty">No recipes yet. <a href="/recipe/edit">Add the first one</a> and the roll has something to choose from.</div>
<?php } elseif (!$planned) { ?>
    <div class="week-empty">Nothing planned this week. Press <b>Roll the week</b>, or tap a meal to choose one.</div>
<?php } ?>

<div class="week" data-region="week">
    <?php foreach ($dates as $date) {
        $day_rows = array_filter($plan, fn($row) => $row['plan_date'] === $date && !empty($row['recipe_id']));
        $locked = $day_rows && count(array_filter($day_rows, fn($row) => $row['locked'])) === count($day_rows); ?>
        <section class="day<?= $date === $today ? ' today' : ''; ?><?= $date < $today ? ' past' : ''; ?>" id="day-<?= $date; ?>">
            <div class="day-head"><span class="dow"><?= date('D', strtotime($date)); ?></span><span class="dom"><?= date('j M', strtotime($date)); ?></span></div>
            <?php foreach (MealPlan::SLOTS as $slot => $slot_label) {
                $key = $date . '|' . $slot;
                $row = $plan[$key] ?? null;
                $has = !empty($row['recipe_id']);
                $here = $eating[$key] ?? [];
                $dish = $has ? ['id' => $row['recipe_id'], 'name' => $row['recipe_name'], 'image' => $row['recipe_image']] : ['id' => 0, 'name' => '+', 'image' => null]; ?>
                <?php $past = $times->isPast($date, $slot, $now); ?>
                <a class="meal<?= $has ? '' : ' is-empty'; ?><?= $past ? ' is-past' : ''; ?>" href="/planner/change?date=<?= $date; ?>&slot=<?= $slot; ?>" data-act="change" data-key="meal-<?= $key; ?>">
                    <?= Ui::dish($dish); ?>
                    <span class="m-text">
                        <span class="m-label"><?= $slot_label; ?> at <?= $times->at($slot); ?><?= $past ? ', done' : ''; ?></span>
                        <span class="m-name"><?= $has ? Ui::e(Recipe::title($row['recipe_name'])) : 'Choose ' . strtolower($slot_label); ?></span>
                        <span class="pips" aria-label="Eating: <?= Ui::e(implode(', ', array_column(array_filter($people, fn($p) => isset($here[(int) $p['id']])), 'name')) ?: 'nobody'); ?>">
                            <?php foreach ($people as $person) { ?><i class="pip<?= isset($here[(int) $person['id']]) ? '' : ' away'; ?>" data-hue="<?= Ui::e($person['hue']); ?>"></i><?php } ?>
                        </span>
                    </span>
                </a>
            <?php } ?>
            <form method="post" action="/planner/lock">
                <?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>">
                <button class="lock" type="submit" aria-pressed="<?= $locked ? 'true' : 'false'; ?>" aria-label="<?= $locked ? 'Unlock' : 'Lock'; ?> <?= date('l', strtotime($date)); ?>"<?= $day_rows ? '' : ' disabled'; ?>><?= Ui::icon('lockOpen', 'open'); ?><?= Ui::icon('lockShut', 'shut'); ?></button>
            </form>
        </section>
    <?php } ?>
</div>
