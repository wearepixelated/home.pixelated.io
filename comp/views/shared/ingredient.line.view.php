<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 12:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/ingredient.line.view.php
 * @Project: home.pixelated.io

 * One ingredient row of a form: the same markup for every row and for the blank one the "Add" button copies ( data-ing-* in 97_home.script.js ).
 * Used by the recipe form ( last column: Can change / Must keep ) and the plate form ( last column: the part's role ).
 * Needs: $line ( name, quantity, unit and essential or role ), $i ( row number ), $prefix ( ing or part: the field names ), $last ( essential or role ).

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Plate;
use homeadmin\models\planning\Units;

$number = fn($value) => $value === '' || $value === null ? '' : rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
?>
    <div class="ing-line" data-ing-row>
        <label class="visually-hidden" for="<?= $prefix; ?>-name-<?= $i; ?>">Ingredient <?= $i + 1; ?></label>
        <input class="field" id="<?= $prefix; ?>-name-<?= $i; ?>" name="<?= $prefix; ?>_name[]" list="ingredient-names" maxlength="100" placeholder="Ingredient" autocomplete="off" value="<?= Ui::e($line['name']); ?>">
        <label class="visually-hidden" for="<?= $prefix; ?>-qty-<?= $i; ?>">Quantity for ingredient <?= $i + 1; ?></label>
        <input class="field" id="<?= $prefix; ?>-qty-<?= $i; ?>" name="<?= $prefix; ?>_qty[]" inputmode="decimal" placeholder="Qty" value="<?= Ui::e($number($line['quantity'])); ?>">
        <label class="visually-hidden" for="<?= $prefix; ?>-unit-<?= $i; ?>">Unit for ingredient <?= $i + 1; ?></label>
        <select class="field" id="<?= $prefix; ?>-unit-<?= $i; ?>" name="<?= $prefix; ?>_unit[]" data-search="off">
            <?php $units = Units::CHOICES; if ($line['unit'] !== '' && !in_array($line['unit'], $units, true)) { $units[] = $line['unit']; }
            foreach ($units as $unit) { ?>
                <option value="<?= Ui::e($unit); ?>"<?= $line['unit'] === $unit ? ' selected' : ''; ?>><?= $unit === '' ? 'each' : Ui::e($unit); ?></option>
            <?php } ?>
        </select>
        <?php if ($last === 'role') { ?>
            <label class="visually-hidden" for="<?= $prefix; ?>-last-<?= $i; ?>">Role of ingredient <?= $i + 1; ?></label>
            <select class="field" id="<?= $prefix; ?>-last-<?= $i; ?>" name="<?= $prefix; ?>_role[]" data-search="off">
                <?php foreach (Plate::ROLES as $value => $label) { ?><option value="<?= $value; ?>"<?= ($line['role'] ?? 'main') === $value ? ' selected' : ''; ?>><?= $label; ?></option><?php } ?>
            </select>
        <?php } else { ?>
            <label class="visually-hidden" for="<?= $prefix; ?>-last-<?= $i; ?>">Can ingredient <?= $i + 1; ?> be swapped or left out</label>
            <select class="field" id="<?= $prefix; ?>-last-<?= $i; ?>" name="<?= $prefix; ?>_essential[]" data-search="off" title="Someone who avoids this can have a swap or leave it out, unless the dish cannot do without it">
                <option value="0"<?= empty($line['essential']) ? ' selected' : ''; ?>>Can change</option>
                <option value="1"<?= !empty($line['essential']) ? ' selected' : ''; ?>>Must keep</option>
            </select>
        <?php } ?>
        <button class="ing-clear" type="button" data-ing-clear aria-label="Clear this ingredient"><?= Ui::icon('close'); ?></button>
    </div>
