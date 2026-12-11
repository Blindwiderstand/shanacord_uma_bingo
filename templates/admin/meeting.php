<?php
/** @var \App\Core\View $view */
/** @var array<string, mixed> $meeting */
/** @var list<array<string, mixed>> $days */
$locked = (bool) $meeting['is_locked'];
$lastDay = $days === [] ? null : $days[array_key_last($days)];
?>
<?= $view->render('admin/nav') ?>

<section class="page-header with-actions">
    <div>
        <p class="eyebrow">Champions Meeting</p>
        <h1><?= e($meeting['name']) ?></h1>
    </div>
    <div class="button-row">
        <a class="button" href="/leaderboard/<?= e($meeting['slug']) ?>">Leaderboard</a>
        <a class="button" href="/stats/<?= e($meeting['slug']) ?>">Statistics</a>
    </div>
</section>

<section class="panel lock-panel<?= $locked ? ' is-locked' : '' ?>">
    <div>
        <h2><?= $locked ? 'Locked' : 'Open' ?></h2>
        <p class="muted small">
            <?= $locked
                ? 'No card of this meeting can be changed, and no new cards can be generated.'
                : 'Players can mark squares on all cards of this meeting, including earlier days. New cards can be created for every complete day whose card creation isn\'t closed.' ?>
        </p>
    </div>
    <form method="post" action="/admin/meetings/<?= (int) $meeting['id'] ?>/lock">
        <?= csrf_field() ?>
        <input type="hidden" name="locked" value="<?= $locked ? '0' : '1' ?>">
        <button type="submit" class="button <?= $locked ? 'button-primary' : 'button-danger' ?>"
                data-confirm="<?= $locked ? 'Unlock all cards of this meeting?' : 'Lock all cards of this meeting?' ?>">
            <?= $locked ? 'Unlock meeting' : 'Lock meeting' ?>
        </button>
    </form>
</section>

<section class="panel">
    <h2>Days</h2>
    <?php if ($days === []): ?>
        <p class="muted">No days yet.</p>
    <?php else: ?>
        <ul class="day-list">
            <?php foreach ($days as $day): $ready = \App\Service\CurrentRound::isReady($day); ?>
                <li class="day-row">
                    <a href="/admin/days/<?= (int) $day['id'] ?>" class="card-list-item">
                        <strong>Day <?= (int) $day['day_number'] ?></strong>
                        <span class="<?= $ready ? '' : 'warning-text' ?>"><?= (int) $day['image_count'] ?>/24 images</span>
                        <span class="muted small"><?= (int) $day['card_count'] ?> cards</span>
                        <?php if (!$ready): ?>
                            <span class="badge badge-warning">not playable yet</span>
                        <?php elseif ($day['cards_closed']): ?>
                            <span class="badge">card creation closed</span>
                        <?php elseif (!$locked): ?>
                            <span class="badge badge-live">cards open</span>
                        <?php endif; ?>
                    </a>
                    <?php if ($ready): ?>
                        <?= $view->render('admin/cards_closed_button', ['day' => $day, 'return' => 'meeting']) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/admin/meetings/<?= (int) $meeting['id'] ?>/days" class="stack create-day-form">
        <?= csrf_field() ?>
        <?php if ($lastDay !== null): ?>
            <label class="checkbox">
                <input type="checkbox" name="copy_previous" value="1" checked>
                Copy the 24 objectives (names and images) from Day <?= (int) $lastDay['day_number'] ?>
            </label>
        <?php endif; ?>
        <button type="submit" class="button button-primary"
                data-confirm="Start Day <?= $lastDay === null ? 1 : (int) $lastDay['day_number'] + 1 ?>? Players will get cards for the new day as soon as all 24 images are in place.">
            Create Day <?= $lastDay === null ? 1 : (int) $lastDay['day_number'] + 1 ?>
        </button>
    </form>
</section>

<section class="panel narrow">
    <h2>Details</h2>
    <form method="post" action="/admin/meetings/<?= (int) $meeting['id'] ?>" class="stack">
        <?= csrf_field() ?>
        <label for="name">Name</label>
        <input id="name" name="name" type="text" required maxlength="100" value="<?= e($meeting['name']) ?>">
        <label for="rules_url">Rules document link</label>
        <input id="rules_url" name="rules_url" type="url" maxlength="500" value="<?= e($meeting['rules_url'] ?? '') ?>" placeholder="https://docs.google.com/…">
        <p class="hint">Shown as the "Objective rules" button on the leaderboard and on cards. The page address (<code>/leaderboard/<?= e($meeting['slug']) ?></code>) stays the same when you rename.</p>
        <button type="submit" class="button button-primary">Save</button>
    </form>
</section>

<section class="panel narrow danger-zone">
    <h2>Delete meeting</h2>
    <?php if (!$locked): ?>
        <p class="muted small">Lock the meeting first. Only locked meetings can be deleted, so the running one can't be removed by accident.</p>
    <?php else: ?>
        <form method="post" action="/admin/meetings/<?= (int) $meeting['id'] ?>/delete" class="stack">
            <?= csrf_field() ?>
            <p class="muted small">
                Deletes this meeting with its <?= count($days) === 1 ? 'day' : count($days) . ' days' ?>, their objectives and images, and every player's cards for it.
                It also disappears from the leaderboards and statistics. Players themselves are kept. This can't be undone.
            </p>
            <label for="confirm_name">Type <strong><?= e($meeting['name']) ?></strong> to confirm</label>
            <input id="confirm_name" name="confirm_name" type="text" required autocomplete="off" maxlength="100">
            <button type="submit" class="button button-danger"
                    data-confirm="Delete <?= e($meeting['name']) ?> and all its cards? This can't be undone.">Delete meeting</button>
        </form>
    <?php endif; ?>
</section>
