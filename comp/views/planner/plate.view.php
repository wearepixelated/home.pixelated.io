<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 16:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/planner/plate.view.php
 * @Project: home.pixelated.io

 * Choose a plate for one person at one meal: the plates that suit them, one tap to pick. A page by itself and, with ?partial=1, just the content for a sheet.
 * Needs: $date, $slot, $person, $current ( the plate they have, or null ), $plates ( plate id => row that suits them ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\MealPlan;
use homeadmin\models\planning\Plan;

$this->title = 'Choose a plate';
$csrf = Ui::csrf();
$label = strtolower(MealPlan::SLOTS[$slot]);

?>
<div class="picker" data-region="picker">
    <div class="page-head">
        <div>
            <h1>A plate for <?= Ui::e($person['name']); ?></h1>
            <p><?= Ui::nice($date); ?>, <?= $label; ?>. Tap a plate to put it in.</p>
        </div>
        <div class="actions"><a class="btn" href="/planner?week=<?= Plan::weekStart($date); ?>#day-<?= $date; ?>">Back to the week</a></div>
    </div>

    <ul class="opt-list">
        <?php foreach ($plates as $plate) { ?>
            <li>
                <form method="post" action="/planner/plate"><?= $csrf; ?><input type="hidden" name="date" value="<?= $date; ?>"><input type="hidden" name="slot" value="<?= $slot; ?>"><input type="hidden" name="person_id" value="<?= (int) $person['id']; ?>"><input type="hidden" name="plate_id" value="<?= (int) $plate['id']; ?>">
                    <button class="opt" type="submit" aria-current="<?= $current === (int) $plate['id'] ? 'true' : 'false'; ?>">
                        <?= Ui::dish($plate, '', true); ?>
                        <span><span class="name"><?= Ui::e($plate['name']); ?></span><span class="sub"><?= Ui::e($plate['parts']); ?><?= $plate['favourite'] ? ', a favourite' : ''; ?></span></span>
                    </button>
                </form>
            </li>
        <?php } ?>
        <?php if (!$plates) { ?><li class="empty"><p>No plate suits <?= Ui::e($person['name']); ?>. <a class="link-grow" href="/plates">Add one on the Plates page</a>.</p></li><?php } ?>
    </ul>
</div>
