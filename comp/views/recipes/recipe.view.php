<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipe.view.php
 * @Project: home.pixelated.io

 * The page you cook from: the photo, how long it takes, the ingredients, the numbered steps. Editing is /recipe/edit.
 * Needs: $recipe ( a Recipe ), $lines, $steps, $has_garlic, $people, $eating_ids, $factor ( adult portions ), $nobody, $override, $meal ( [ date, slot ] or null ).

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
<p class="crumb"><a class="link-grow" href="/recipes">Recipes</a></p>
<div class="recipe">
    <div>
        <?= Ui::dish($dish); ?>
        <?php if ($photo && $recipe->image_credit) { ?>
            <p class="credit">Photo: <?= Ui::e($recipe->image_credit); ?><?php if ($recipe->image_source && str_starts_with($recipe->image_source, 'https://commons.wikimedia.org/')) { ?> ( <a class="link-grow" href="<?= Ui::e($recipe->image_source); ?>" target="_blank" rel="noopener">source</a> )<?php } ?></p>
        <?php } else { ?>
            <p class="credit">No photo yet.</p>
        <?php } ?>
    </div>
    <div>
        <div class="r-title">
            <h1><?= Ui::e($name); ?></h1>
            <div class="chips">
                <?= Ui::needs(['gluten_free' => $recipe->gluten_free, 'garlic_free' => $recipe->garlic_free, 'allium_free' => $recipe->allium_free, 'low_fodmap' => $recipe->low_fodmap, 'animal' => $recipe->animal]); ?>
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
            <div class="cooking-for">
                <div class="eaters" aria-label="Cooking for">
                    <?php foreach ($people as $person) { $here = in_array((int) $person['id'], $eating_ids, true); ?>
                        <span class="eater<?= $here ? '' : ' away'; ?>"><?= Ui::badge($person, !$here); ?><span class="who"><?= Ui::e($person['name']); ?></span></span>
                    <?php } ?>
                </div>
                <p class="portions"><b><?= Ui::e(rtrim(rtrim(number_format($factor, 2, '.', ''), '0'), '.')); ?></b> adult <?= abs($factor - 1) < 0.001 ? 'portion' : 'portions'; ?>
                    <?php if ($meal) { ?><span class="muted">for <?= Ui::e(Ui::nice($meal[0])); ?> <?= Ui::e($meal[1]); ?></span><?php } elseif ($override) { ?><span class="muted">as you set</span><?php } else { ?><span class="muted">for everyone who eats with us</span><?php } ?></p>
                <form class="portions-form" method="get" action="/recipe">
                    <input type="hidden" name="id" value="<?= (int) $recipe->id; ?>">
                    <?php if ($meal) { ?><input type="hidden" name="date" value="<?= Ui::e($meal[0]); ?>"><input type="hidden" name="slot" value="<?= Ui::e($meal[1]); ?>"><?php } ?>
                    <label class="visually-hidden" for="portions">Cook for this many adult portions</label>
                    <input class="field" id="portions" name="portions" type="number" min="0.25" max="40" step="0.25" value="<?= Ui::e(rtrim(rtrim(number_format($factor, 2, '.', ''), '0'), '.')); ?>">
                    <button class="btn" type="submit">Set portions</button>
                    <?php if ($override) { ?><a class="link-grow" href="/recipe?id=<?= (int) $recipe->id; ?><?= $meal ? '&date=' . urlencode($meal[0]) . '&slot=' . urlencode($meal[1]) : ''; ?>">Back to who is eating</a><?php } ?>
                </form>
                <?php if ($nobody) { ?><p class="hint">Nobody is eating this meal, so these are the amounts for one adult.</p><?php } ?>
            </div>
            <ul class="ing">
                <?php foreach ($lines as $line) { ?>
                    <li><span class="n"><?= Ui::e($line['name']); ?></span><span class="q"><?= Ui::e((float) $line['quantity'] > 0 ? Units::scaled((float) $line['quantity'] * $factor, $line['unit'], (bool) $line['whole']) : ''); ?></span></li>
                <?php } ?>
            </ul>
            <p class="hint">Amounts change with who is eating: switch someone off on the People page, or mark them away, and they come down.</p>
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
