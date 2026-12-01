<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/plates/plates.view.php
 * @Project: home.pixelated.io

 * The plates: named set meals made of parts. Needs: $plates ( id, name, audience, favourite, active, parts ), $audience ( the filter, or null ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Plate;

$this->title = 'Plates';
$csrf = Ui::csrf();

?>
<div class="page-head">
    <div>
        <h1>Plates</h1>
        <p>Set meals made of parts, for people who are given a plate. The roll picks one for each meal.</p>
    </div>
    <div class="actions"><a class="btn btn-primary" href="/plate/edit"><?= Ui::icon('plus'); ?>Add a plate</a></div>
</div>

<div class="chips plates-filter" role="group" aria-label="Show plates for">
    <a class="chip" href="/plates" aria-pressed="<?= $audience === null ? 'true' : 'false'; ?>">All</a>
    <?php foreach (Plate::AUDIENCES as $key => $label) { ?>
        <a class="chip" href="/plates?for=<?= $key; ?>" aria-pressed="<?= $audience === $key ? 'true' : 'false'; ?>"><?= Ui::e($label); ?></a>
    <?php } ?>
</div>

<?php if (!$plates) { ?>
    <p class="empty">No plates yet. A plate is a few parts that go together, such as fish fingers, beetroot and cheese.</p>
<?php } else { ?>
    <ul class="rows">
        <?php foreach ($plates as $plate) { ?>
            <li class="plate-row">
                <a class="plate-link" href="/plate/edit?id=<?= (int) $plate['id']; ?>">
                    <span class="name link-grow"><?= Ui::e($plate['name']); ?></span>
                    <span class="muted"><?= Ui::e($plate['parts'] ?? 'No parts yet'); ?></span>
                </a>
                <span class="chips">
                    <span class="pill"><?= Ui::e(Plate::AUDIENCES[$plate['audience']]); ?></span>
                    <?php if (!$plate['active']) { ?><span class="pill">Paused</span><?php } ?>
                </span>
                <form method="post" action="/plate/favourite">
                    <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $plate['id']; ?>">
                    <button class="heart inline" type="submit" aria-pressed="<?= $plate['favourite'] ? 'true' : 'false'; ?>" aria-label="<?= $plate['favourite'] ? 'Remove' : 'Make'; ?> <?= Ui::e($plate['name']); ?> a favourite"><?= Ui::icon('heart'); ?></button>
                </form>
            </li>
        <?php } ?>
    </ul>
<?php } ?>
