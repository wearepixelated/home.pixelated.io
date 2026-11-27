<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 23:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/shared/eaters.view.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

use homeadmin\core\Tools;

/**
 * Who is eating one meal: a magnet per active person, the ones away faded and struck through.
 * Needs $people ( rows with id, name, hue ) and $meal_eaters ( person id => serving, for those eating this meal ).
 * Set $eaters_named to show the first name beside each magnet.
 */
?>
<span class="eaters<?= !empty($eaters_named) ? ' named' : ''; ?>" role="group" aria-label="Who is eating">
    <?php foreach ($people as $person) { $here = isset($meal_eaters[(int) $person['id']]); ?>
        <span class="eater">
            <span class="magnet <?= Tools::e($person['hue']); ?><?= $here ? '' : ' away'; ?>" title="<?= Tools::e($person['name']); ?>: <?= $here ? 'eating' : 'away'; ?>"><span aria-hidden="true"><?= Tools::e(mb_strtoupper(mb_substr($person['name'], 0, 1))); ?></span><span class="sr"><?= Tools::e($person['name']); ?>, <?= $here ? 'eating' : 'away'; ?></span></span>
            <?php if (!empty($eaters_named)) { ?><span class="magnet-name<?= $here ? '' : ' is-away'; ?>" aria-hidden="true"><?= Tools::e($person['name']); ?></span><?php } ?>
        </span>
    <?php } ?>
</span>
