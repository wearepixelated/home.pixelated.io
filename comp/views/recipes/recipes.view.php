<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/recipes/recipes.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\Recipe;

$this->title = 'Recipes';
$page_title = 'Recipes';
$page_sub = 'What the roll chooses from.';
$page_actions = '<a class="btn" href="/recipe">New recipe</a>';
$csrf = Application::$app->controller->csrfField();
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

?>
<div class="panel">
    <form class="filters" role="search" method="get" action="/recipes">
        <div class="grow">
            <label class="sr" for="recipe-search">Search recipes</label>
            <input class="input searchbar" id="recipe-search" name="q" type="search" value="<?= Tools::e($term); ?>" placeholder="Search recipes">
        </div>
        <div>
            <label class="sr" for="recipe-diet">Diet</label>
            <select class="input" id="recipe-diet" name="diet" data-autosubmit>
                <option value="">Any diet</option>
                <?php foreach (Recipe::FILTERS as $value => $label) { ?><option value="<?= $value; ?>"<?= $diet === $value ? ' selected' : ''; ?>><?= Tools::e($label); ?></option><?php } ?>
            </select>
        </div>
        <label class="switch"><input type="checkbox" name="fav" value="1"<?= $favourites ? ' checked' : ''; ?> data-autosubmit><span><b>Favourites</b></span></label>
        <button class="btn soft" type="submit">Search</button>
    </form>
    <?php if (!$recipes) { ?>
        <p class="muted"><?= $term === '' ? 'No recipes yet.' : 'Nothing matches that.'; ?> <a href="/recipe">Add one</a>.</p>
    <?php } else { ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th class="narrow"><span class="sr">Favourite</span></th><th>Recipe</th><th>Suits</th><th>Diet</th><th>Ingredients</th><th>In the roll</th></tr></thead>
                <tbody>
                    <?php foreach ($recipes as $recipe) { ?>
                        <tr>
                            <td class="narrow">
                                <form method="post" action="/recipe/favourite">
                                    <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $recipe['id']; ?>">
                                    <button class="heart" type="submit" aria-pressed="<?= $recipe['favourite'] ? 'true' : 'false'; ?>" aria-label="<?= $recipe['favourite'] ? 'Remove' : 'Make'; ?> <?= Tools::e($recipe['name']); ?> a favourite"><svg class="i"><use href="#i-heart"/></svg></button>
                                </form>
                            </td>
                            <td>
                                <a class="cell recipe-cell" href="/recipe?id=<?= (int) $recipe['id']; ?>">
                                    <?php if ($photo = Recipe::imageUrl($recipe['image'])) { ?><img class="thumb" src="<?= Tools::e($photo); ?>" alt="" loading="lazy" width="44" height="44">
                                    <?php } else { ?><span class="thumb ph diet-<?= Tools::e($recipe['diet']); ?>" aria-hidden="true"><?= Tools::e(mb_strtoupper(mb_substr($recipe['name'], 0, 1))); ?></span><?php } ?>
                                    <span><?= Tools::e(Recipe::title($recipe['name'])); ?></span>
                                </a>
                            </td>
                            <td><span class="pill <?= $recipe['meal'] === 'lunch' ? 'peach' : ($recipe['meal'] === 'dinner' ? 'lilac' : 'sky'); ?>"><?= Tools::e(Recipe::MEALS[$recipe['meal']]); ?></span></td>
                            <td><span class="pill diet-<?= Tools::e($recipe['diet']); ?>"><?= Tools::e(Recipe::DIETS[$recipe['diet']]); ?></span></td>
                            <td><?= (int) $recipe['ingredient_count']; ?></td>
                            <td><?= $recipe['active'] ? 'Yes' : '<span class="muted">Paused</span>'; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
