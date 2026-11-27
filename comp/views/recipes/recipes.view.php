<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipes.view.php
 * @Project: home.pixelated.io

 * Recipes: cards with a photo or a plate, a heart on each, one filter at a time.
 * Needs: $recipes, $total, $limit, $term, $filter.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Recipe;

$this->title = 'Recipes';
$csrf = Ui::csrf();
$filters = ['' => 'All', 'fav' => 'Favourites'] + Recipe::FILTERS;

?>
<div class="page-head">
    <div>
        <h1>Recipes</h1>
        <p><?= (int) $total; ?> <?= $total === 1 ? 'recipe' : 'recipes'; ?><?= $term !== '' ? ' matching "' . Ui::e($term) . '"' : ''; ?>. What the roll chooses from.</p>
    </div>
    <div class="actions"><a class="btn btn-primary" href="/recipe/edit"><?= Ui::icon('plus'); ?>Add a recipe</a></div>
</div>

<form class="toolbar" method="get" action="/recipes" role="search">
    <label class="visually-hidden" for="recipe-q">Search recipes</label>
    <input class="field" id="recipe-q" name="q" type="search" value="<?= Ui::e($term); ?>" placeholder="Search recipes or where they are from">
    <div class="chips" role="group" aria-label="Filter">
        <?php foreach ($filters as $value => $label) { ?>
            <button class="chip" type="submit" name="f" value="<?= Ui::e($value); ?>" aria-pressed="<?= (string) $filter === (string) $value ? 'true' : 'false'; ?>"><?= Ui::e($label); ?></button>
        <?php } ?>
    </div>
</form>

<?php if (!$recipes) { ?>
    <div class="empty"><p><?= $term === '' && $filter === '' ? 'No recipes yet.' : 'Nothing matches that.'; ?></p><a class="btn" href="/recipe/edit">Add a recipe</a></div>
<?php } else { ?>
    <div class="grid" data-region="recipes">
        <?php foreach ($recipes as $recipe) { ?>
            <article class="card">
                <a href="/recipe?id=<?= (int) $recipe['id']; ?>">
                    <?= Ui::dish($recipe, '', true); ?>
                    <div class="c-body">
                        <span class="c-name"><?= Ui::e(Recipe::title($recipe['name'])); ?></span>
                        <span class="pill diet-<?= Ui::e($recipe['diet']); ?>"><?= Ui::e(Recipe::DIETS[$recipe['diet']] ?? ''); ?></span>
                    </div>
                </a>
                <form method="post" action="/recipe/favourite">
                    <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $recipe['id']; ?>">
                    <button class="heart" type="submit" aria-pressed="<?= $recipe['favourite'] ? 'true' : 'false'; ?>" aria-label="<?= $recipe['favourite'] ? 'Remove' : 'Make'; ?> <?= Ui::e(Recipe::title($recipe['name'])); ?> a favourite"><?= Ui::icon('heart'); ?></button>
                </form>
            </article>
        <?php } ?>
    </div>
    <?php if ($total > count($recipes)) { ?>
        <div class="more"><a class="btn" href="/recipes?q=<?= urlencode($term); ?>&f=<?= urlencode($filter); ?>&n=<?= $limit + 48; ?>">Show more</a></div>
    <?php } ?>
<?php } ?>
