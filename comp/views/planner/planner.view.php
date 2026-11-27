<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/planner/planner.view.php
 * @Project: home.pixelated.io

 * The week: a row a day, lunch and dinner as big tiles, who is eating as dots, one lock a day.
 * Needs: $from, $to, $previous, $next, $today, $dates, $people, $plan, $eating, $recipes, $times ( MealTimes ), $now, $extras ( this week's extra chips ), $week_need ( what the whole table needs this week ), $needs ( "date|slot" => what that meal must suit ), $shop_stale ( the open shop's list for this week no longer matches the plan ), $person_needs ( person id => their Diet need ), $ingredients ( planned recipe id => [ ingredient id => name ] ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\DietNeeds;
use homeadmin\models\MealPlan;
use homeadmin\models\Recipe;

$this->title = 'Planner';
$csrf = Ui::csrf();
$range = Ui::nice($from) . ' to ' . Ui::nice($to);
$planned = count(array_filter($plan, fn($row) => !empty($row['recipe_id'])));

?>
<div class="page-head">
    <div>
        <h1>The week</h1>
        <p><b class="range"><?= Ui::e($range); ?></b>. <?= $planned; ?> of 14 meals planned.</p>
    </div>
    <div class="actions">
        <?= Ui::stepper('/planner?week=' . $previous, '/planner?week=' . $next); ?>
    </div>
</div>

<?php // the controls: two fixed rows, so nothing about them can change size and push the week down ?>
<div class="week-controls">
    <form class="diet-bar" method="post" action="/planner/needs">
        <?= $csrf; ?><input type="hidden" name="week" value="<?= $from; ?>">
        <p class="diet-label">This week also</p>
        <div class="chips" role="group" aria-label="Extra requirements for this week">
            <?php foreach (DietNeeds::LABELS as $key => $label) { ?>
                <button class="chip" type="submit" name="toggle" value="<?= $key; ?>" aria-pressed="<?= in_array($key, $extras, true) ? 'true' : 'false'; ?>"><?= Ui::e($label); ?></button>
            <?php } ?>
        </div>
        <div class="diet-source">
            <?php if ($extras) { ?>
                <button class="btn btn-quiet" type="submit" name="reset" value="1">Clear the extras</button>
            <?php } else { ?>
                <span class="pill" title="Each meal already suits whoever is eating it. Tap a chip to ask for more, for just this week.">Everyone's own needs</span>
            <?php } ?>
        </div>
    </form>

    <div class="week-actions">
        <form class="roll-form" method="post" action="/planner/roll">
            <?= $csrf; ?>
            <input type="hidden" name="week" value="<?= $from; ?>">
            <button class="btn btn-primary roll-btn" type="submit" data-die-roll title="With everyone at the table: <?= Ui::e(Diet::sentence($week_need)); ?>. A meal someone is away for does not carry their needs."><?= Ui::die(); ?><span>Roll the week<small>when all eating: <?= Ui::e(Diet::sentence($week_need)); ?></small></span></button>
            <details class="roll-options">
                <summary class="btn btn-quiet">Options</summary>
                <div class="roll-panel">
                    <label class="lbl" for="roll-weeks">How many weeks</label>
                    <select class="field" id="roll-weeks" name="weeks"><?php foreach ([1 => 'This week', 2 => '2 weeks', 3 => '3 weeks', 4 => '4 weeks'] as $weeks => $label) { ?><option value="<?= $weeks; ?>"><?= $label; ?></option><?php } ?></select>
                    <label class="lbl" for="roll-mode">What to do</label>
                    <select class="field" id="roll-mode" name="mode"><option value="redo">Deal the unlocked meals again</option><option value="fill">Only fill the empty meals</option></select>
                    <p class="hint">Each meal is rolled for whoever is eating it, plus this week's extras. Rolling starts tomorrow. Press it again to deal a new set: a locked day, and any meal you picked by hand, stays. Today and earlier days are never rolled.</p>
                </div>
            </details>
        </form>
        <?php // always in the row, so the week does not move when it is filled or emptied ?>
        <p class="week-hint muted"><?php if (!$recipes) { ?>No recipes yet. Add the first one and the roll has something to choose from.<?php } elseif (!$planned) { ?>Nothing planned yet. Roll the week, or tap a meal to choose one.<?php } elseif ($shop_stale) { ?><span class="stale"><?= Ui::icon('alert'); ?>The shopping list is out of date. <a class="link-grow" href="/shopping">Rebuild it</a></span><?php } ?></p>
        <form method="post" action="/shopping/build">
            <?= $csrf; ?><input type="hidden" name="from" value="<?= $from; ?>"><input type="hidden" name="to" value="<?= $to; ?>">
            <button class="btn" type="submit"><?= Ui::icon('shopping'); ?>Shop for this week</button>
        </form>
    </div>
</div>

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
                <?php
                $past = $times->isPast($date, $slot, $now);
                // who is eating can be changed ( a tap on their picture ) for a later day only: not today, not the past
                $editable = $date > $today;
                $facts = $has ? ['animal' => $row['recipe_animal'], 'gluten_free' => $row['recipe_gluten_free'], 'garlic_free' => $row['recipe_garlic_free'], 'allium_free' => $row['recipe_allium_free'], 'low_fodmap' => $row['recipe_low_fodmap'], 'ingredients' => $ingredients[(int) $row['recipe_id']] ?? []] : [];
                // what does not suit: red for someone eating it, orange for someone away from it ( no problem for the table, but worth knowing ).
                // The card shows a short line ( at most 3 items, then "+N" ); the hover has all of it in full
                $problems = $has ? Diet::unmet($needs[$key], $facts) : [];
                $lines = $problems ? [['lead' => "Doesn't suit:", 'items' => Diet::unmetShort($needs[$key], $facts)]] : [];
                $heads_up = [];
                if ($has) {
                    foreach ($people as $person) {
                        if (!isset($here[(int) $person['id']]) && ($missed = Diet::unmet($person_needs[(int) $person['id']], $facts))) {
                            $heads_up[] = $person['name'] . ' is away, so that is fine. It would not suit them: ' . implode(', ', array_map('lcfirst', $missed));
                            $lines[] = ['lead' => $person['name'] . ' away, OK:', 'items' => Diet::unmetShort($person_needs[(int) $person['id']], $facts)];
                        }
                    }
                }
                $notes = array_merge($problems ? ['Does not suit who is eating: ' . implode(', ', array_map('lcfirst', $problems))] : [], $heads_up);
                $shown_items = $lines ? array_slice($lines[0]['items'], 0, 3) : [];
                $more = $lines ? array_sum(array_map(fn($l) => count($l['items']), $lines)) - count($shown_items) : 0;
                ?>
                <?php // a card is compact and its size never changes: time, name ( room for two lines ) and who is eating. Anything to flag is a small badge whose detail shows on hover ?>
                <div class="meal<?= $has ? '' : ' is-empty'; ?><?= $past ? ' is-past' : ''; ?>" data-act="change" data-key="meal-<?= $key; ?>">
                    <?= Ui::dish($dish); ?>
                    <span class="m-text">
                        <span class="m-label">
                            <span class="m-when"><?= $slot_label; ?> at <?= $times->at($slot); ?><?= $past ? ', done' : ''; ?></span>
                        </span>
                        <a class="m-name" href="/planner/change?date=<?= $date; ?>&slot=<?= $slot; ?>"><?= $has ? Ui::e(Recipe::title($row['recipe_name'])) : 'Choose ' . strtolower($slot_label); ?></a>
                        <?php // always a row, so a card never changes height: the issues as a short line led by the triangle, the full wording on hover ?>
                        <span class="m-issues"><?php if ($notes) { ?>
                            <span class="m-flag<?= $problems ? ' is-red' : ''; ?>" tabindex="0" role="note" aria-label="<?= Ui::e(implode('. ', $notes)); ?>">
                                <?= Ui::icon($problems ? 'alert' : 'checkCircle'); ?><span class="m-flag-text"><?= Ui::e($lines[0]['lead'] . ' ' . implode(', ', $shown_items)); ?></span><?php if ($more > 0) { ?><span class="m-more" aria-hidden="true">+<?= $more; ?></span><?php } ?>
                                <span class="m-flag-pop"><?php foreach ($notes as $note) { ?><span><?= Ui::e($note); ?></span><?php } ?></span>
                            </span>
                        <?php } ?></span>
                        <?php if ($editable) { ?>
                            <form class="pips" method="post" action="/absence/toggle" aria-label="Eating: <?= Ui::e(implode(', ', array_column(array_filter($people, fn($p) => isset($here[(int) $p['id']])), 'name')) ?: 'nobody'); ?>. Tap a picture to change who is eating.">
                                <?= $csrf; ?><input type="hidden" name="week" value="<?= $from; ?>"><input type="hidden" name="back" value="planner">
                                <?php foreach ($people as $person) { $in = isset($here[(int) $person['id']]); ?>
                                    <button class="pip-btn" type="submit" name="cell" value="<?= (int) $person['id'] . '|' . $date . '|' . $slot; ?>" aria-pressed="<?= $in ? 'true' : 'false'; ?>"
                                            aria-label="<?= Ui::e($person['name']); ?>: <?= $in ? 'eating, tap to take off this meal' : 'not eating, tap to add back'; ?>"><?= Ui::pip($person, !$in); ?></button>
                                <?php } ?>
                            </form>
                        <?php } else { ?>
                            <span class="pips" aria-label="Eating: <?= Ui::e(implode(', ', array_column(array_filter($people, fn($p) => isset($here[(int) $p['id']])), 'name')) ?: 'nobody'); ?>">
                                <?php foreach ($people as $person) { ?><?= Ui::pip($person, !isset($here[(int) $person['id']])); ?><?php } ?>
                            </span>
                        <?php } ?>
                    </span>
                </div>
            <?php } ?>
            <form method="post" action="/planner/lock">
                <?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>">
                <button class="lock" type="submit" aria-pressed="<?= $locked ? 'true' : 'false'; ?>" aria-label="<?= $locked ? 'Unlock' : 'Lock'; ?> <?= date('l', strtotime($date)); ?>"<?= $day_rows ? '' : ' disabled'; ?>><?= Ui::icon('lockOpen', 'open'); ?><?= Ui::icon('lockShut', 'shut'); ?></button>
            </form>
        </section>
    <?php } ?>
</div>
