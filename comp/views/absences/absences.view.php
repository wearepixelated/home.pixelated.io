<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:10:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/absences/absences.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Application;
use homeadmin\core\Dates;
use homeadmin\core\Tools;
use homeadmin\models\Absence;

$this->title = 'Away';
$page_title = 'Away';
$page_sub = 'A fast or a trip. The planner and the shopping list leave them out.';
include Application::$ROOT_DIR . "/comp/views/shared/pagehead.view.php";

$csrf = Application::$app->controller->csrfField();

?>
<div class="layout-2">
    <section class="panel">
        <h3>Coming up</h3>
        <?php if (!$absences) { ?>
            <p class="muted">Nobody is away. Everyone is on the shopping list.</p>
        <?php } else { ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Who</th><th>When</th><th>Meals</th><th>Note</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($absences as $absence) { ?>
                            <tr>
                                <td><span class="pill <?= Tools::e($absence['hue']); ?>"><?= Tools::e($absence['person_name']); ?></span></td>
                                <td><?= Dates::format($absence['start_date']); ?><?= $absence['end_date'] !== $absence['start_date'] ? ' to ' . Dates::format($absence['end_date']) : ''; ?></td>
                                <td><?= Tools::e(Absence::SLOTS[$absence['slot']]); ?></td>
                                <td><?= Tools::e($absence['note']); ?></td>
                                <td>
                                    <form method="post" action="/absence/delete">
                                        <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $absence['id']; ?>">
                                        <button class="btn ghost small" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>

    <form class="panel side-card" method="post" action="/absence">
        <?= $csrf; ?>
        <h3>Add</h3>
        <div class="field">
            <label class="lbl" for="a-person">Who</label>
            <select class="input" id="a-person" name="person_id" required>
                <?php foreach ($people as $person) { ?><option value="<?= (int) $person['id']; ?>"><?= Tools::e($person['name']); ?></option><?php } ?>
            </select>
        </div>
        <div class="field"><label class="lbl" for="a-from">From</label><input class="input" type="date" id="a-from" name="start_date" value="<?= $today; ?>" required></div>
        <div class="field"><label class="lbl" for="a-to">To</label><input class="input" type="date" id="a-to" name="end_date" value="<?= $today; ?>" required></div>
        <div class="field">
            <label class="lbl" for="a-slot">Meals missed</label>
            <select class="input" id="a-slot" name="slot"><?php foreach (Absence::SLOTS as $value => $label) { ?><option value="<?= $value; ?>"><?= $label; ?></option><?php } ?></select>
        </div>
        <div class="field"><label class="lbl" for="a-note">Note</label><input class="input" id="a-note" name="note" maxlength="120" placeholder="Fast, trip ..."></div>
        <div class="form-actions"><button class="btn" type="submit">Save</button></div>
    </form>
</div>
