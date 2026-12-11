<?php
/** @var list<array<string, mixed>> $days Playable days, newest first. */
/** @var string $selected Day ID chosen before, or '' for the newest. */
?>
<?php if (count($days) === 1): ?>
    <input type="hidden" name="day" value="<?= (int) $days[0]['id'] ?>">
<?php else: ?>
    <label for="day">Card for</label>
    <select id="day" name="day">
        <?php foreach ($days as $index => $day): ?>
            <option value="<?= (int) $day['id'] ?>"<?= ($selected === '' ? $index === 0 : $selected === (string) $day['id']) ? ' selected' : '' ?>>
                Day <?= (int) $day['day_number'] ?><?= $index === 0 ? ' (newest)' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p class="hint">Missed an earlier day? You can still get a card for it.</p>
<?php endif; ?>
