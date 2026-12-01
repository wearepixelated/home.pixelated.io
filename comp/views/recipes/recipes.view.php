<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:50:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipes.view.php
 * @Project: home.pixelated.io

 * Recipes: cards with a photo or a plate, a heart on each, one filter at a time.
 * Needs: $recipes, $total, $limit, $term, $needs, $favourites, $who, $suits ( "us" and each person => who, name and the chip keys they need ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\DietNeeds;
use homeadmin\models\Recipe;

$this->title = 'Recipes';
$csrf = Ui::csrf();
// every chip is a link to the same page with one thing switched: toggles that combine ( gluten free AND garlic free AND favourites )
// "needs" is always present, even empty: that is how the page ( and 97_home.script.js, which remembers the selection ) tells "All" from "never chose"
// "who" ( us, or a person's id ) is what makes "Suits Holly" hide what she avoids ( her avoid list, so a recipe that only needs a swap still shows ); the other chips keep it, All clears it
$url = fn(array $n, bool $fav, int $limit = 0, ?string $w = null) => '/recipes?' . http_build_query(array_filter(['q' => $term, 'fav' => $fav ? 1 : null, 'n' => $limit ?: null, 'who' => $w ?? $who], fn($v) => $v !== null && $v !== '') + ['needs' => DietNeeds::query($n)]);
$none = !$needs && !$favourites && $who === '';

?>
<div class="page-head">
    <div>
        <h1>Recipes</h1>
        <p><?= (int) $total; ?> <?= $total === 1 ? 'recipe' : 'recipes'; ?><?= $term !== '' ? ' matching "' . Ui::e($term) . '"' : ''; ?>. What the roll chooses from.</p>
    </div>
    <div class="actions"><a class="btn" href="/plates">Plates</a><a class="btn btn-primary" href="/recipe/edit"><?= Ui::icon('plus'); ?>Add a recipe</a></div>
</div>

<form class="toolbar" method="get" action="/recipes" role="search">
    <label class="visually-hidden" for="recipe-q">Search recipes</label>
    <input class="field" id="recipe-q" name="q" type="search" value="<?= Ui::e($term); ?>" placeholder="Search recipes or where they are from">
    <input type="hidden" name="needs" value="<?= Ui::e(DietNeeds::query($needs)); ?>"><input type="hidden" name="fav" value="<?= $favourites ? 1 : ''; ?>"><input type="hidden" name="who" value="<?= Ui::e($who); ?>">
    <div class="chips" role="group" aria-label="Filter recipes">
        <a class="chip" href="<?= $url([], false, 0, ''); ?>" aria-pressed="<?= $none ? 'true' : 'false'; ?>">All</a>
        <?php foreach ($suits as $suit) { if (!$suit['keys']) { continue; } // someone who needs nothing would be the same as All ?>
            <a class="chip" href="<?= $url([], false, 0, $suit['who']); ?>" aria-pressed="<?= ($who === $suit['who'] && !$needs && !$favourites) ? 'true' : 'false'; ?>" title="<?= Ui::e(implode(', ', array_map(fn($k) => DietNeeds::LABELS[$k], $suit['keys'])) ?: 'Anything'); ?>">Suits <?= Ui::e($suit['name']); ?></a>
        <?php } ?>
        <a class="chip" href="<?= $url($needs, !$favourites); ?>" aria-pressed="<?= $favourites ? 'true' : 'false'; ?>">Favourites</a>
        <?php foreach (DietNeeds::LABELS as $key => $label) { ?>
            <a class="chip" href="<?= $url(DietNeeds::toggled($needs, $key), $favourites); ?>" aria-pressed="<?= in_array($key, $needs, true) ? 'true' : 'false'; ?>"><?= Ui::e($label); ?></a>
        <?php } ?>
    </div>
</form>

<?php if (!$recipes) { ?>
    <div class="empty"><p><?= $term === '' && $none ? 'No recipes yet.' : 'Nothing meets all of those. Switch one off.'; ?></p><a class="btn" href="/recipe/edit">Add a recipe</a></div>
<?php } else { ?>
    <div class="grid" data-region="recipes">
        <?php foreach ($recipes as $recipe) { ?>
            <article class="card">
                <a href="/recipe?id=<?= (int) $recipe['id']; ?>">
                    <?= Ui::dish($recipe, '', true); ?>
                    <div class="c-body">
                        <span class="c-name link-grow"><?= Ui::e(Recipe::title($recipe['name'])); ?></span>
                        <span class="chips"><?= Ui::needs($recipe); ?><?php foreach ($recipe['versions'] as $version) { ?><span class="pill">Also <?= Ui::e(lcfirst(Recipe::versionLabel($version))); ?></span><?php } ?></span>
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
        <div class="more"><a class="btn" href="<?= $url($needs, $favourites, $limit + 48); ?>">Show more</a></div>
    <?php } ?>
<?php } ?>
