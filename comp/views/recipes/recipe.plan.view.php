<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:55:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipe.plan.view.php
 * @Project: home.pixelated.io

 * Add a recipe to the plan: tap a day's lunch or dinner. A slot that already has a meal shows it.
 * Needs: $recipe, $days, $plan.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\MealPlan;
use homeadmin\models\Recipe;

$name = Recipe::title($recipe->name);
$this->title = 'Add ' . $name . ' to the plan';
$csrf = Ui::csrf();

?>
<p class="crumb"><a class="link-grow" href="/recipes">Recipes</a> / <a class="link-grow" href="/recipe?id=<?= (int) $recipe->id; ?>"><?= Ui::e($name); ?></a></p>
<div class="page-head"><div><h1>Add to the plan</h1><p><?= Ui::e($name); ?>. Tap the day and the meal.</p></div></div>

<div class="stack">
    <?php foreach ($days as $date) { ?>
        <section aria-labelledby="d-<?= $date; ?>">
            <h2 id="d-<?= $date; ?>" class="visually-hidden"><?= Ui::nice($date); ?></h2>
            <div class="day-grid" style="grid-template-columns: 160px 1fr 1fr; align-items: stretch">
                <p class="display" style="align-self:center; font-size: var(--t-lead)"><?= Ui::e(Ui::nice($date)); ?></p>
                <?php foreach (MealPlan::SLOTS as $slot => $label) {
                    $now = $plan[$date . '|' . $slot] ?? null; ?>
                    <form method="post" action="/planner/set" style="display:contents">
                        <?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>"><input type="hidden" name="recipe_id" value="<?= (int) $recipe->id; ?>">
                        <button class="chip" type="submit" aria-pressed="<?= ($now['recipe_id'] ?? 0) == $recipe->id ? 'true' : 'false'; ?>">
                            <?= $label; ?><?php if (!empty($now['recipe_name']) && ($now['recipe_id'] ?? 0) != $recipe->id) { ?><span class="muted" style="display:block;font:400 var(--t-small) var(--body)">Now: <?= Ui::e(Recipe::title($now['recipe_name'])); ?></span><?php } ?>
                        </button>
                    </form>
                <?php } ?>
            </div>
        </section>
    <?php } ?>
</div>
