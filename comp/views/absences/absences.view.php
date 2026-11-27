<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-28 00:15:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/views/absences/absences.view.php
 * @Project: home.pixelated.io

 * Away: who is missing which meals in a week ( paged ), the list, and a quick form.
 * Needs: $people, $dates, $eating, $absences, $today, $from, $to, $previous, $next, $this_week, $pick_person, $pick_meal.

------------------------------------------------------------------------------*/

use homeadmin\core\Ui;
use homeadmin\models\Absence;

$this->title = 'Away';
$csrf = Ui::csrf();
$range = fn(array $a) => $a['start_date'] === $a['end_date'] ? Ui::nice($a['start_date']) : date('j', strtotime($a['start_date'])) . ' to ' . Ui::nice($a['end_date']);
$default_person = $pick_person ?: (int) ($people[0]['id'] ?? 0);

?>
<div class="page-head">
    <div>
        <h1>Away</h1>
        <p><b class="range"><?= Ui::e(Ui::nice($from)); ?> to <?= Ui::e(Ui::nice($to)); ?></b>. A fast or a trip: the planner and the shopping list leave them out.</p>
    </div>
    <div class="actions">
        <?php if (!$this_week) { ?><a class="btn" href="/absences">This week</a><?php } ?>
        <a class="round" href="/absences?week=<?= $previous; ?>" aria-label="Previous week">&lsaquo;</a>
        <a class="round" href="/absences?week=<?= $next; ?>" aria-label="Next week">&rsaquo;</a>
    </div>
</div>

<form method="post" action="/absence/toggle">
<?= $csrf; ?><input type="hidden" name="week" value="<?= $from; ?>">
<div class="matrix" role="table" aria-label="Who is eating this week" style="grid-template-columns: 64px repeat(<?= count($dates); ?>, 1fr)">
    <span></span>
    <?php foreach ($dates as $date) { ?>
        <span class="col-h<?= $date === $today ? ' today' : ''; ?>"><b><?= date('D', strtotime($date)); ?></b><?= date('j', strtotime($date)); ?></span>
    <?php } ?>
    <?php foreach ($people as $person) { ?>
        <?= Ui::badge($person); ?>
        <?php foreach ($dates as $date) { ?>
            <span class="cell">
                <?php foreach (['lunch', 'dinner'] as $slot) { $here = isset($eating[$date . '|' . $slot][(int) $person['id']]); ?>
                    <button class="pip-btn" type="submit" name="cell" value="<?= (int) $person['id'] . '|' . $date . '|' . $slot; ?>" aria-pressed="<?= $here ? 'true' : 'false'; ?>"
                            aria-label="<?= Ui::e($person['name']); ?>, <?= Ui::e(Ui::nice($date)); ?> <?= $slot; ?>: <?= $here ? 'here, tap to mark away' : 'away, tap to mark here'; ?>"
                            title="<?= Ui::e($person['name']); ?>, <?= $slot; ?>: <?= $here ? 'here' : 'away'; ?>"><?= Ui::pip($person, !$here); ?></button>
                <?php } ?>
            </span>
        <?php } ?>
    <?php } ?>
</div>
</form>
<p class="legend">Tap a dot to switch that meal between here and away. Top dot lunch, bottom dot dinner. A dashed dot means away.</p>

<div class="away-list" data-region="away">
    <?php foreach ($absences as $absence) { ?>
        <div class="away-card">
            <?= Ui::badge($absence, false); ?>
            <div class="a-main">
                <span class="a-when"><?= Ui::e($absence['person_name']); ?>, <?= Ui::e($range($absence)); ?></span>
                <span class="muted"><?= Ui::e(Absence::SLOTS[$absence['slot']]); ?><?= $absence['note'] !== '' ? '. ' . Ui::e($absence['note']) : ''; ?></span>
            </div>
            <form method="post" action="/absence/delete">
                <?= $csrf; ?><input type="hidden" name="id" value="<?= (int) $absence['id']; ?>">
                <button class="btn" type="submit">Back at the table</button>
            </form>
        </div>
    <?php } ?>
    <?php if (!$absences) { ?><div class="empty"><p>Nobody is away. Everyone is on the shopping list.</p></div><?php } ?>
</div>

<h2 class="sec" style="font-size: var(--t-h2); margin-top: var(--s7)">Mark someone away</h2>
<form class="form" method="post" action="/absence">
    <?= $csrf; ?>
    <div><label class="lbl" for="a-person">Who</label>
        <select class="field" id="a-person" name="person_id" required><?php foreach ($people as $person) { ?><option value="<?= (int) $person['id']; ?>"<?= (int) $person['id'] === $default_person ? ' selected' : ''; ?>><?= Ui::e($person['name']); ?></option><?php } ?></select></div>
    <div class="grid-2">
        <div><label class="lbl" for="a-from">From</label><input class="field" type="date" id="a-from" name="start_date" value="<?= max($today, $from); ?>" required></div>
        <div><label class="lbl" for="a-to">To</label><input class="field" type="date" id="a-to" name="end_date" value="<?= max($today, $from); ?>" required></div>
    </div>
    <div><label class="lbl" for="a-slot">Meals missed</label>
        <select class="field" id="a-slot" name="slot"><?php foreach (Absence::SLOTS as $value => $label) { ?><option value="<?= $value; ?>"<?= $value === $pick_meal ? ' selected' : ''; ?>><?= Ui::e($label); ?></option><?php } ?></select></div>
    <div><label class="lbl" for="a-note">Note</label><input class="field" id="a-note" name="note" maxlength="120" placeholder="Fast, trip ..."></div>
    <div class="row-actions"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
