<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 07:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/meal.card.view.php
 * @Project: home.pixelated.io

 * One meal as a card: time, name ( opens the picker ), what does not suit anyone, and who is eating ( tap a picture to change it, on a later day ).
 * The planner and the Today page both include this, so a meal looks and behaves the same in both.
 *
 * Needs ( set by the page before it includes this ): $date, $slot, $slot_label, $plan, $eating, $needs, $person_needs, $ingredients, $people,
 * $times ( MealTimes ), $now, $today, $csrf, $back ( where a tap on a picture returns to: planner or today ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Diet;
use homeadmin\models\planning\Plan;
use homeadmin\models\Recipe;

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
// what suits once something is swapped or left out ( garlic for garlic-infused oil, the onion ): amber, the full wording on hover
$swaps = $has ? Diet::swapsShort($needs[$key], $facts) : [];
if ($swaps) {
    $lines[] = ['lead' => 'Swap or leave out:', 'items' => $swaps];
}
$heads_up = [];
if ($has) {
    foreach ($people as $person) {
        if (!isset($here[(int) $person['id']]) && ($missed = Diet::unmet($person_needs[(int) $person['id']], $facts))) {
            $heads_up[] = $person['name'] . ' is away, so that is fine. It would not suit them: ' . implode(', ', array_map('lcfirst', $missed));
            $lines[] = ['lead' => $person['name'] . ' away, OK:', 'items' => Diet::unmetShort($person_needs[(int) $person['id']], $facts)];
        }
    }
}
$notes = array_merge($problems ? ['Does not suit who is eating: ' . implode(', ', array_map('lcfirst', $problems))] : [], $swaps ? ['Fine with a swap, or leaving it out: ' . implode(', ', $swaps)] : [], $heads_up);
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
            <span class="m-flag<?= $problems ? ' is-red' : ($swaps ? ' is-swap' : ''); ?>" tabindex="0" role="note" aria-label="<?= Ui::e(implode('. ', $notes)); ?>">
                <?= Ui::icon($problems || $swaps ? 'alert' : 'checkCircle'); ?><span class="m-flag-text"><?= Ui::e($lines[0]['lead'] . ' ' . implode(', ', $shown_items)); ?></span><?php if ($more > 0) { ?><span class="m-more" aria-hidden="true">+<?= $more; ?></span><?php } ?>
                <span class="m-flag-pop"><?php foreach ($notes as $note) { ?><span><?= Ui::e($note); ?></span><?php } ?></span>
            </span>
        <?php } ?></span>
        <?php if ($editable) { ?>
            <form class="pips" method="post" action="/absence/toggle" aria-label="Eating: <?= Ui::e(implode(', ', array_column(array_filter($people, fn($p) => isset($here[(int) $p['id']])), 'name')) ?: 'nobody'); ?>. Tap a picture to change who is eating.">
                <?= $csrf; ?><input type="hidden" name="week" value="<?= Plan::weekStart($date); ?>"><input type="hidden" name="back" value="<?= Ui::e($back); ?>">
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
