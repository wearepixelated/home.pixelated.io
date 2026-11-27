<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipe.view.php
 * @Project: home.pixelated.io

 * The page you cook from: the photo, how long it takes, the ingredients, the numbered steps. Editing is /recipe/edit.
 * Needs: $recipe ( a Recipe ), $lines, $steps, $has_garlic.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Recipe;
use homeadmin\models\planning\Units;

$name = Recipe::title($recipe->name);
$this->title = $name;
$csrf = Ui::csrf();
$time = $recipe->timeLabel();
$photo = Recipe::imageUrl($recipe->image);
$dish = ['id' => $recipe->id, 'name' => $recipe->name, 'image' => $recipe->image];

?>
<p class="crumb"><a href="/recipes">Recipes</a></p>
<div class="recipe">
    <div>
        <?= Ui::dish($dish); ?>
        <?php if ($photo && $recipe->image_credit) { ?>
            <p class="credit">Photo: <?= Ui::e($recipe->image_credit); ?><?php if ($recipe->image_source && str_starts_with($recipe->image_source, 'https://commons.wikimedia.org/')) { ?> ( <a href="<?= Ui::e($recipe->image_source); ?>" target="_blank" rel="noopener">source</a> )<?php } ?></p>
        <?php } else { ?>
            <p class="credit">No photo yet.</p>
        <?php } ?>
    </div>
    <div>
        <div class="r-title">
            <h1><?= Ui::e($name); ?></h1>
            <div class="chips">
                <span class="pill diet-<?= Ui::e($recipe->diet); ?>"><?= Ui::e(Recipe::DIETS[$recipe->diet] ?? ''); ?></span>
                <span class="pill"><?= Ui::e(Recipe::MEALS[$recipe->meal] ?? ''); ?></span>
                <?php if ($time) { ?><span class="pill"><?= Ui::e($time); ?><?= $recipe->prep_minutes !== null ? ', ' . (int) $recipe->prep_minutes . ' prep' : ''; ?></span><?php } ?>
            </div>
            <div class="actions">
                <a class="btn btn-primary" href="/recipe/plan?id=<?= (int) $recipe->id; ?>"><?= Ui::icon('planner'); ?>Add to the plan</a>
                <form method="post" action="/recipe/favourite" class="inline">
                    <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $recipe->id; ?>">
                    <button class="heart inline" type="submit" aria-pressed="<?= $recipe->favourite ? 'true' : 'false'; ?>" aria-label="<?= $recipe->favourite ? 'Remove from' : 'Add to'; ?> favourites"><?= Ui::icon('heart'); ?></button>
                </form>
                <a class="btn btn-quiet" href="/recipe/edit?id=<?= (int) $recipe->id; ?>">Edit</a>
            </div>
            <?php if ($recipe->source) { ?><p class="muted">From <?= Ui::e($recipe->source); ?></p><?php } ?>
        </div>

        <?php if ($has_garlic) { ?>
            <div class="warn" role="note"><?= Ui::icon('alert'); ?><div><p><strong>This one has garlic.</strong> <?= Ui::e(Recipe::GARLIC_SWAP); ?></p></div></div>
        <?php } ?>

        <div class="sec" style="margin-top:0">
            <h2>Ingredients</h2>
            <ul class="ing">
                <?php foreach ($lines as $line) { ?>
                    <li><span class="n"><?= Ui::e($line['name']); ?></span><span class="q"><?= Ui::e((float) $line['quantity'] > 0 ? Units::display((float) $line['quantity'], $line['unit']) : ''); ?></span></li>
                <?php } ?>
            </ul>
            <p class="hint">For one adult. The planner scales it for who is eating.</p>
        </div>

        <div class="sec">
            <h2>Method</h2>
            <?php if ($steps) { ?>
                <ol class="steps"><?php foreach ($steps as $step) { ?><li><span><?= Ui::e($step); ?></span></li><?php } ?></ol>
                <?php if ($recipe->tip) { ?><p class="note tip"><b>Tip.</b> <?= Ui::e($recipe->tip); ?></p><?php } ?>
            <?php } else { ?>
                <div class="empty"><p>No steps yet.</p><a class="btn" href="/recipe/edit?id=<?= (int) $recipe->id; ?>">Add the steps</a></div>
            <?php } ?>
        </div>
    </div>
</div>
