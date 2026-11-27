<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/dashboard/dashboard.view.php
 * @Project: home.pixelated.io

 * Today: tonight's dinner and today's lunch, big, with who is eating. Read across a kitchen.
 * Needs: $today, $tomorrow, $upcoming ( the dates shown under today ), $people, $plan, $needs, $person_needs, $ingredients, $eating ( "date|slot" => [ person id => serving ] ), $away, $shop, $times ( MealTimes ), $now.

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Ui;
use homeadmin\models\MealPlan;
use homeadmin\models\Absence;
use homeadmin\models\Recipe;

$this->title = 'Today';
$csrf = Ui::csrf();
$back = 'today';   // where a tap on a person's picture on a meal card returns to ( shared/meal.card.view.php )

$heading = date('l j F', strtotime($today));
$eaters_at = fn(string $date, string $slot): array => $eating[$date . '|' . $slot] ?? [];
$lunch_count = count($eaters_at($today, 'lunch'));
$dinner_count = count($eaters_at($today, 'dinner'));

/** One of today's two big cards. $small is the lunch card beside the dinner card. */
$next_slot = $times->next($now);
$hero = function (string $slot, bool $small) use ($plan, $today, $people, $eaters_at, $times, $now, $next_slot) {
    $done = $times->isPast($today, $slot, $now);
    $row = $plan[$today . '|' . $slot] ?? null;
    $has = !empty($row['recipe_id']);
    $here = $eaters_at($today, $slot);
    $dish = $has ? ['id' => $row['recipe_id'], 'name' => $row['recipe_name'], 'image' => $row['recipe_image']] : ['id' => 0, 'name' => ucfirst($slot), 'image' => null];
    $photo = $has && !empty($row['recipe_image']);
    ?>
    <article class="hero on-photo<?= $small ? ' small' : ''; ?><?= $photo ? '' : ' plain'; ?><?= $done ? ' is-done' : ''; ?>" data-slot="<?= $slot; ?>">
        <?= Ui::dish($dish); ?><div class="scrim"></div>
        <?php if ($photo && !empty($row['recipe_credit'])) { ?><p class="credit">Photo: <?= Ui::e($row['recipe_credit']); ?></p><?php } ?>
        <div class="hero-body">
            <p class="meal-label"><?= ucfirst($slot); ?> <span class="when"><?= $done ? 'done' : ($slot === $next_slot ? 'next, ' : 'later, ') . $times->at($slot); ?></span></p>
            <?php if ($has) { ?>
                <a class="meal-name" href="/recipe?id=<?= (int) $row['recipe_id']; ?>&date=<?= $today; ?>&slot=<?= $slot; ?>"><?= Ui::e(Recipe::title($row['recipe_name'])); ?></a>
                <span class="pill diet-<?= Ui::e($row['recipe_diet']); ?>"><?= Ui::e(Recipe::DIETS[$row['recipe_diet']] ?? ''); ?></span>
            <?php } else { ?>
                <a class="meal-name" href="/planner/change?date=<?= $today; ?>&slot=<?= $slot; ?>">Nothing planned. Choose <?= $slot; ?></a>
            <?php } ?>
            <div class="eaters">
                <?php foreach ($people as $person) { $away = !isset($here[(int) $person['id']]); ?>
                    <a class="eater<?= $away ? ' away' : ''; ?>" href="/absences?person=<?= (int) $person['id']; ?>&meal=<?= $slot; ?>" data-act="away" data-person="<?= (int) $person['id']; ?>" data-meal="<?= $slot; ?>" aria-label="<?= Ui::e($person['name']); ?> is <?= $away ? 'away' : 'eating'; ?> for <?= $slot; ?>. Change">
                        <?= Ui::badge($person, $away); ?><span class="who"><?= Ui::e($person['name']); ?></span><small><?= $away ? 'Away' : 'Eating'; ?></small>
                    </a>
                <?php } ?>
            </div>
        </div>
    </article>
<?php };

$next_away = null;
foreach ($away as $absence) {
    if ($next_away === null || ($absence['start_date'] > $today && $next_away['start_date'] <= $today)) {
        $next_away = $absence;
    }
}
foreach ($away as $absence) {
    if ($absence['start_date'] > $today) { $next_away = $absence; break; }
}

?>
<div class="page-head">
    <div>
        <h1><?= Ui::e($heading); ?></h1>
        <p><?= $lunch_count; ?> eating lunch, <?= $dinner_count; ?> eating dinner. Tap anyone to change.</p>
    </div>
    <div class="actions"><a class="btn" href="/absences" data-act="away"><?= Ui::icon('away'); ?>Mark someone away</a></div>
</div>

<div class="today-grid" data-region="today">
    <?php $hero('dinner', false); $hero('lunch', true); ?>
</div>

<div class="glance">
    <a class="tile" href="/shopping">
        <span class="big"><?= (int) $shop['left']; ?></span>
        <span class="stack"><span class="t-title"><?= $shop['left'] === 1 ? 'thing' : 'things'; ?> left to get</span><span class="t-sub"><?= $shop['total'] ? 'Open the shopping list' : 'Build the list from the plan'; ?></span></span>
    </a>
    <a class="tile" href="/absences">
        <?php if ($next_away) { ?>
            <?= Ui::badge($next_away); ?>
            <span class="stack">
                <span class="t-title"><?= Ui::e($next_away['person_name']); ?> away</span>
                <span class="t-sub"><?= $next_away['start_date'] === $next_away['end_date'] ? Ui::nice($next_away['start_date']) : date('j', strtotime($next_away['start_date'])) . ' to ' . date('j M', strtotime($next_away['end_date'])); ?>, <?= $next_away['slot'] === 'both' ? 'lunch and dinner' : $next_away['slot'] . ' only'; ?></span>
            </span>
        <?php } else { ?>
            <span class="stack"><span class="t-title">Everyone is home</span><span class="t-sub">Nobody is away</span></span>
        <?php } ?>
    </a>
</div>

<?php // tomorrow and the days after it, the same cards as the planner ( tap a meal to change it, a picture to take someone off it ) ?>
<h2 class="sec coming-up">Coming up</h2>
<div class="week" data-region="coming-up">
    <?php foreach ($upcoming as $date) { ?>
        <section class="day" id="day-<?= $date; ?>">
            <div class="day-head"><span class="dow"><?= date('D', strtotime($date)); ?></span><span class="dom"><?= $date === $tomorrow ? 'Tomorrow' : date('j M', strtotime($date)); ?></span></div>
            <?php foreach (MealPlan::SLOTS as $slot => $slot_label) { include Application::$ROOT_DIR . '/comp/views/shared/meal.card.view.php'; } ?>
        </section>
    <?php } ?>
</div>
