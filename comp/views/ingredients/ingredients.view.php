<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 05:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/ingredients/ingredients.view.php
 * @Project: home.pixelated.io

 * Every ingredient: which aisle it is in, whether you always have it ( a staple: never on a list ), and whether it cannot be split.
 * Needs: $ingredients ( rows: id, name, aisle, staple, whole ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Ingredient;

$this->title = 'Ingredients';

?>
<div class="page-head">
    <div>
        <h1>Ingredients</h1>
        <p>Which aisle each one is in, what you always have, and what cannot be split. <?= count($ingredients); ?> ingredients.</p>
    </div>
    <div class="actions"><a class="btn" href="/ingredients/diet">Diet facts</a><a class="btn" href="/people">People</a></div>
</div>

<?php if (!$ingredients) { ?>
    <div class="empty"><p>Ingredients appear here as you add them to recipes.</p><a class="btn" href="/recipe/edit">Add a recipe</a></div>
<?php } else { ?>
    <div class="list-filter" role="search">
        <label class="visually-hidden" for="ing-q">Find an ingredient</label>
        <input class="field" id="ing-q" type="search" placeholder="Find an ingredient" autocomplete="off" data-filter-text>
        <label class="visually-hidden" for="ing-aisle">Aisle</label>
        <select class="field" id="ing-aisle" data-filter-aisle data-search="off"><option value="">Every aisle</option><?php foreach (Ingredient::AISLES as $aisle) { ?><option><?= Ui::e($aisle); ?></option><?php } ?></select>
        <div class="chips" role="group" aria-label="Show only">
            <button class="chip" type="button" aria-pressed="false" data-filter-flag="staple">Always have it</button>
            <button class="chip" type="button" aria-pressed="false" data-filter-flag="whole">Cannot be split</button>
        </div>
        <p class="muted" data-filter-count aria-live="polite"></p>
    </div>
    <form method="post" action="/ingredients" class="ingredients-form">
        <?= Ui::csrf(); ?>
        <div class="rows-head" aria-hidden="true"><span>Ingredient</span><span>Aisle</span><span>Always have it</span><span>Cannot be split</span></div>
        <ul class="rows" data-filter-list>
            <?php foreach ($ingredients as $ingredient) { $id = (int) $ingredient['id']; ?>
                <li class="ing-edit" data-name="<?= Ui::e(mb_strtolower($ingredient['name'])); ?>" data-aisle="<?= Ui::e($ingredient['aisle']); ?>" data-staple="<?= (int) $ingredient['staple']; ?>" data-whole="<?= (int) $ingredient['whole']; ?>">
                    <span class="name"><?= Ui::e($ingredient['name']); ?></span>
                    <label class="visually-hidden" for="aisle-<?= $id; ?>">Aisle for <?= Ui::e($ingredient['name']); ?></label>
                    <select class="field" id="aisle-<?= $id; ?>" name="aisle[<?= $id; ?>]"><?php foreach (Ingredient::AISLES as $aisle) { ?><option<?= $ingredient['aisle'] === $aisle ? ' selected' : ''; ?>><?= Ui::e($aisle); ?></option><?php } ?></select>
                    <label class="switch"><input type="checkbox" name="staple[<?= $id; ?>]" value="1"<?= $ingredient['staple'] ? ' checked' : ''; ?>><span class="visually-hidden">Always have <?= Ui::e($ingredient['name']); ?></span></label>
                    <label class="switch"><input type="checkbox" name="whole[<?= $id; ?>]" value="1"<?= $ingredient['whole'] ? ' checked' : ''; ?>><span class="visually-hidden"><?= Ui::e($ingredient['name']); ?> cannot be split</span></label>
                </li>
            <?php } ?>
        </ul>
        <p class="empty" data-filter-none hidden>No ingredient matches.</p>
        <p class="hint">Always have it: never put on a shopping list ( salt, oil ). Cannot be split: a recipe rounds it up to a whole one ( a tortilla, a bun ), where an onion can be a quarter.</p>
        <div class="row-actions" style="margin-top:var(--s4)"><button class="btn btn-primary" type="submit">Save</button></div>
    </form>
<?php } ?>
