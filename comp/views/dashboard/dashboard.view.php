<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/dashboard/dashboard.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Dates;
use homeadmin\core\Tools;
use homeadmin\models\Absence;
use homeadmin\models\MealPlan;

$this->title = 'Today';
$page_title = 'Today';
$page_sub = date('l j F');
$page_actions = '<a class="btn" href="/planner">Open the planner</a><a class="btn soft" href="/shopping">Shopping list</a>';
$eaters_named = true;
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

?>
<div class="layout-2">
    <div class="day-stack">
        <?php foreach ([$today => 'Today', $tomorrow => 'Tomorrow'] as $date => $label) { ?>
            <section class="board day-card" aria-labelledby="day-<?= $date; ?>">
                <h2 id="day-<?= $date; ?>"><?= $label; ?> <small class="muted"><?= date('D j M', strtotime($date)); ?></small></h2>
                <?php foreach (MealPlan::SLOTS as $slot => $slot_label) {
                    $row = $plan[$date . '|' . $slot] ?? null;
                    $meal_eaters = $eating[$date . '|' . $slot] ?? []; ?>
                    <div class="meal-row slot-<?= $slot; ?>">
                        <span class="pill <?= $slot === 'lunch' ? 'peach' : 'lilac'; ?>"><?= $slot_label; ?></span>
                        <div class="meal-main">
                            <?php if (!empty($row['recipe_id'])) { ?>
                                <a class="meal-name" href="/recipe?id=<?= (int) $row['recipe_id']; ?>"><?= Tools::e(\homeadmin\models\Recipe::title($row['recipe_name'])); ?></a>
                            <?php } else { ?>
                                <a class="muted" href="/planner?week=<?= Tools::e($date); ?>">Nothing planned yet</a>
                            <?php } ?>
                            <?php include Application::$ROOT_DIR . "/comp/views/shared/eaters.view.php"; ?>
                        </div>
                        <?php if ($photo = \homeadmin\models\Recipe::imageUrl($row['recipe_image'] ?? null)) { ?><img class="meal-photo" src="<?= Tools::e($photo); ?>" alt="" loading="lazy" width="88" height="72"><?php } ?>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>
    </div>

    <aside class="panel side-card" aria-labelledby="awayTitle">
        <h3 id="awayTitle">Away soon</h3>
        <?php if (!$away) { ?>
            <p class="muted">Everyone is eating.</p>
        <?php } foreach (array_slice($away, 0, 6) as $absence) { ?>
            <div class="from-row">
                <span class="pill <?= Tools::e($absence['hue']); ?>"><?= Tools::e($absence['person_name']); ?></span>
                <small><?= Dates::format($absence['start_date']); ?><?= $absence['end_date'] !== $absence['start_date'] ? ' to ' . Dates::format($absence['end_date']) : ''; ?>, <?= Tools::e(strtolower(Absence::SLOTS[$absence['slot']])); ?></small>
            </div>
        <?php } ?>
        <p class="hint"><a href="/absences">Add a fast or a trip</a></p>
    </aside>
</div>
