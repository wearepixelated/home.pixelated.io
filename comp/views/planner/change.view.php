<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:45:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/planner/change.view.php
 * @Project: home.pixelated.io

 * Choose a meal for one slot. A page by itself ( works with no JavaScript ) and, with ?partial=1, just the content for a sheet.
 * Needs: $date, $slot, $term, $needs, $current, $recipes.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\DietNeeds;
use homeadmin\models\MealPlan;
use homeadmin\models\Recipe;

$this->title = 'Choose ' . $slot;
$csrf = Ui::csrf();
$label = strtolower(MealPlan::SLOTS[$slot]);
// each chip links to this page with one need switched ( an empty needs= means: nothing required )
$url = fn(array $n) => '/planner/change?' . http_build_query(['date' => $date, 'slot' => $slot, 'q' => $term, 'needs' => DietNeeds::query($n)]);

?>
<div class="picker" data-region="picker">
    <div class="page-head">
        <div>
            <h1>Choose <?= $label; ?></h1>
            <p><?= Ui::nice($date); ?>. Tap a recipe to put it in.</p>
        </div>
        <div class="actions"><a class="btn" href="/planner?week=<?= \homeadmin\models\planning\Plan::weekStart($date); ?>#day-<?= $date; ?>">Back to the week</a></div>
    </div>

    <form class="toolbar" method="get" action="/planner/change" role="search">
        <input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>">
        <label class="visually-hidden" for="pick-q">Search recipes</label>
        <input class="field" id="pick-q" name="q" type="search" value="<?= Ui::e($term); ?>" placeholder="Search recipes">
        <input type="hidden" name="needs" value="<?= Ui::e(DietNeeds::query($needs)); ?>">
        <div class="chips" role="group" aria-label="Recipes must be">
            <a class="chip" href="<?= $url([]); ?>" aria-pressed="<?= $needs ? 'false' : 'true'; ?>">Any</a>
            <?php foreach (DietNeeds::LABELS as $key => $name) { ?>
                <a class="chip" href="<?= $url(DietNeeds::toggled($needs, $key)); ?>" aria-pressed="<?= in_array($key, $needs, true) ? 'true' : 'false'; ?>"><?= Ui::e($name); ?></a>
            <?php } ?>
        </div>
    </form>

    <ul class="opt-list">
        <?php if (!empty($current['recipe_id'])) { ?>
            <li>
                <form method="post" action="/planner/reroll"><?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>">
                    <button class="opt" type="submit"><?= Ui::icon('dice'); ?><span><span class="name">Roll another</span><span class="sub">A different <?= $label; ?>, at random</span></span></button></form>
            </li>
            <li>
                <form method="post" action="/planner/set"><?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>"><input type="hidden" name="recipe_id" value="">
                    <button class="opt" type="submit"><?= Ui::icon('close'); ?><span><span class="name">Leave it empty</span><span class="sub">Take <?= Ui::e(Recipe::title($current['recipe_name'])); ?> out</span></span></button></form>
            </li>
        <?php } ?>
        <?php foreach ($recipes as $recipe) { ?>
            <li>
                <form method="post" action="/planner/set"><?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>"><input type="hidden" name="recipe_id" value="<?= (int) $recipe['id']; ?>">
                    <button class="opt" type="submit" aria-current="<?= ($current['recipe_id'] ?? 0) == $recipe['id'] ? 'true' : 'false'; ?>">
                        <?= Ui::dish($recipe, '', true); ?>
                        <span><span class="name"><?= Ui::e(Recipe::title($recipe['name'])); ?></span><span class="sub"><?= Ui::e(Ui::needsText($recipe)); ?><?= $recipe['favourite'] ? ', a favourite' : ''; ?></span></span>
                    </button>
                </form>
            </li>
        <?php } ?>
        <?php if (!$recipes) { ?><li class="empty"><p>Nothing matches that for <?= $label; ?>. Clear the search or the filter.</p></li><?php } ?>
    </ul>
</div>
