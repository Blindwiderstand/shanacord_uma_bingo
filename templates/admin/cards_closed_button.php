<?php
/** @var array<string, mixed> $day */
/** @var string $return "meeting" or "day": which page to come back to */
$closed = (bool) $day['cards_closed'];
?>
<form method="post" action="/admin/days/<?= (int) $day['id'] ?>/cards-closed" class="inline-form">
    <?= csrf_field() ?>
    <input type="hidden" name="closed" value="<?= $closed ? '0' : '1' ?>">
    <input type="hidden" name="return" value="<?= e($return) ?>">
    <button type="submit" class="button button-small<?= $closed ? '' : ' button-danger' ?>"
            data-confirm="<?= $closed
                ? 'Reopen card creation for Day ' . (int) $day['day_number'] . '?'
                : 'Close card creation for Day ' . (int) $day['day_number'] . '? Players who already have a card can keep marking it.' ?>">
        <?= $closed ? 'Reopen card creation' : 'Close card creation' ?>
    </button>
</form>
