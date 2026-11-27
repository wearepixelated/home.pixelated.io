<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/ingredients/ingredients.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Tools;
use homeadmin\models\Ingredient;

$this->title = 'Ingredients';
$page_title = 'Ingredients';
$page_sub = 'Which aisle each one is in, and what is always in the cupboard.';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

?>
<form class="panel" method="post" action="/ingredients">
    <?= Application::$app->controller->csrfField(); ?>
    <?php if (!$ingredients) { ?>
        <p class="muted">Ingredients appear here as you add them to recipes.</p>
    <?php } else { ?>
        <p class="hint">A staple is always in, so it is left off the shopping list.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ingredient</th><th>Aisle</th><th>Staple</th></tr></thead>
                <tbody>
                    <?php foreach ($ingredients as $ingredient) { ?>
                        <tr>
                            <td><?= Tools::e($ingredient['name']); ?></td>
                            <td>
                                <label class="sr" for="aisle-<?= (int) $ingredient['id']; ?>">Aisle for <?= Tools::e($ingredient['name']); ?></label>
                                <select class="input" id="aisle-<?= (int) $ingredient['id']; ?>" name="aisle[<?= (int) $ingredient['id']; ?>]">
                                    <?php foreach (Ingredient::AISLES as $aisle) { ?>
                                        <option<?= $ingredient['aisle'] === $aisle ? ' selected' : ''; ?>><?= Tools::e($aisle); ?></option>
                                    <?php } ?>
                                </select>
                            </td>
                            <td><label class="switch"><input type="checkbox" name="staple[<?= (int) $ingredient['id']; ?>]" value="1"<?= $ingredient['staple'] ? ' checked' : ''; ?>><span class="sr">Staple</span></label></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Save</button></div>
    <?php } ?>
</form>
