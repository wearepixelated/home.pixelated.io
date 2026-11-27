<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/planner/planner.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\MealPlan;

$this->title = 'Planner';
$page_title = 'Planner';
$page_sub = date('j M', strtotime($from)) . ' to ' . date('j M Y', strtotime($to)) . '. Two meals a day.';
$page_actions = '<a class="btn soft icon" href="/planner?week=' . $previous . '" aria-label="Previous week"><svg class="i"><use href="#i-chev-left"/></svg></a>'
              . '<a class="btn soft" href="/planner">This week</a>'
              . '<a class="btn soft icon" href="/planner?week=' . $next . '" aria-label="Next week"><svg class="i"><use href="#i-chev-right"/></svg></a>';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Application::$app->controller->csrfField();
$recipes_by_meal = fn(string $slot) => array_filter($recipes, fn($r) => $r['active'] && ($r['meal'] === 'both' || $r['meal'] === $slot));

?>
<div class="panel roll-bar">
    <form class="inline-form" method="post" action="/planner/roll">
        <?= $csrf; ?>
        <input type="hidden" name="week" value="<?= $from; ?>">
        <label class="lbl" for="roll-weeks">Roll</label>
        <select class="input" id="roll-weeks" name="weeks">
            <?php foreach ([1 => 'this week', 2 => '2 weeks', 3 => '3 weeks', 4 => '4 weeks'] as $weeks => $label) { ?>
                <option value="<?= $weeks; ?>"><?= $label; ?></option>
            <?php } ?>
        </select>
        <select class="input" name="diet" aria-label="Which recipes">
            <option value="">any recipe</option>
            <?php foreach (\homeadmin\models\Recipe::FILTERS as $value => $label) { ?><option value="<?= $value; ?>"><?= Tools::e($label); ?></option><?php } ?>
        </select>
        <select class="input" name="mode" aria-label="What to roll">
            <option value="fill">fill the empty meals</option>
            <option value="redo">deal everything again</option>
        </select>
        <button class="btn" type="submit">Roll</button>
    </form>
    <div class="roll-more">
        <form class="inline-form" method="post" action="/planner/clear" onsubmit="return confirm('Clear every meal this week that is not locked?');">
            <?= $csrf; ?>
            <input type="hidden" name="week" value="<?= $from; ?>">
            <button class="btn ghost" type="submit">Clear this week</button>
        </form>
        <a class="btn soft" href="/shopping?from=<?= $from; ?>&to=<?= $to; ?>">Shop for this week</a>
    </div>
</div>

<?php if (!$recipes) { ?>
    <div class="panel"><p class="muted">No recipes yet. <a href="/recipe">Add the first one</a> and the roll has something to choose from.</p></div>
<?php } ?>

<div class="plan-grid" role="table" aria-label="Meal plan">
    <?php foreach ($dates as $date) { ?>
        <div class="plan-day<?= $date === $today ? ' is-today' : ''; ?>" role="row">
            <h2 class="plan-date" role="rowheader"><span><?= date('D', strtotime($date)); ?></span> <?= date('j M', strtotime($date)); ?></h2>
            <?php foreach (MealPlan::SLOTS as $slot => $slot_label) {
                $key = $date . '|' . $slot;
                $row = $plan[$key] ?? null;
                $has = !empty($row['recipe_id']);
                $locked = $has && $row['locked'];
                $meal_eaters = $eating[$key] ?? []; ?>
                <div class="plan-slot slot-<?= $slot; ?><?= $locked ? ' is-locked' : ''; ?>" role="cell">
                    <p class="slot-label"><span class="pill <?= $slot === 'lunch' ? 'peach' : 'lilac'; ?>"><?= $slot_label; ?></span></p>
                    <?php if ($has) { ?>
                        <a class="meal-name" href="/recipe?id=<?= (int) $row['recipe_id']; ?>"><?= Tools::e(\homeadmin\models\Recipe::title($row['recipe_name'])); ?></a>
                    <?php } else { ?>
                        <p class="muted meal-empty">Empty</p>
                    <?php } ?>
                    <?php include Application::$ROOT_DIR . "/comp/views/shared/eaters.view.php"; ?>

                    <?php
                    // one picker, used for an empty slot straight away and for a set one behind "Change"
                    ob_start(); ?>
                    <form class="slot-set" method="post" action="/planner/set">
                        <?= $csrf; ?>
                        <input type="hidden" name="date" value="<?= $date; ?>">
                        <input type="hidden" name="slot" value="<?= $slot; ?>">
                        <label class="sr" for="set-<?= $key; ?>">Choose <?= strtolower($slot_label); ?> for <?= date('l', strtotime($date)); ?></label>
                        <select class="input" id="set-<?= $key; ?>" name="recipe_id" data-autosubmit>
                            <option value="">Choose...</option>
                            <?php foreach ($recipes_by_meal($slot) as $recipe) { ?>
                                <option value="<?= (int) $recipe['id']; ?>"<?= ($row['recipe_id'] ?? 0) == $recipe['id'] ? ' selected' : ''; ?>><?= Tools::e(\homeadmin\models\Recipe::title($recipe['name'])); ?></option>
                            <?php } ?>
                        </select>
                        <noscript><button class="btn soft" type="submit">Set</button></noscript>
                    </form>
                    <?php $picker = ob_get_clean(); ?>
                    <?php if (!$has) { echo $picker; } ?>

                    <?php if ($has) { ?>
                        <div class="slot-actions">
                            <details class="slot-change">
                                <summary class="btn soft small">Change</summary>
                                <?= $picker; ?>
                            </details>
                            <form method="post" action="/planner/lock">
                                <?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>">
                                <button class="btn soft small" type="submit" aria-pressed="<?= $locked ? 'true' : 'false'; ?>"><?= $locked ? 'Locked' : 'Lock'; ?></button>
                            </form>
                            <?php if (!$locked) { ?>
                                <form method="post" action="/planner/reroll">
                                    <?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>">
                                    <button class="btn soft small" type="submit">Re-roll</button>
                                </form>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
