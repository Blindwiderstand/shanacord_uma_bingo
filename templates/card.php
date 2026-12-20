<?php
/** @var array<string, mixed> $card */
/** @var list<array<string, mixed>> $grid */
/** @var \App\Domain\Score $score */
/** @var bool $isOwner */
/** @var bool $locked */
/** @var bool $canEdit */
/** @var string $shareUrl */
$race = $card['first_bingo_race'] === null ? null : (int) $card['first_bingo_race'];
$races = range(1, \App\Domain\Board::RACES_PER_DAY);
?>
<article class="card-page"
         data-card
         data-csrf="<?= e(\App\Core\Csrf::token()) ?>"
         data-mark-url="/c/<?= e($card['public_id']) ?>/mark"
         data-race-url="/c/<?= e($card['public_id']) ?>/race"
         data-export-title="<?= e($card['meeting_name'] . ' · Day ' . $card['day_number']) ?>"
         data-export-player="<?= e($card['display_name']) ?>"
         data-export-name="uma-bingo-<?= e($card['meeting_slug'] . '-day' . $card['day_number'] . '-' . $card['username']) ?>">

    <header class="card-header">
        <p class="eyebrow"><?= e($card['meeting_name']) ?> · Day <?= (int) $card['day_number'] ?></p>
        <h1><?= e($card['display_name']) ?></h1>

        <div class="race-row">
            <label for="race">First bingo in race</label>
            <?php if ($canEdit): ?>
                <form method="post" action="/c/<?= e($card['public_id']) ?>/race" class="race-form" data-race-form>
                    <?= csrf_field() ?>
                    <select id="race" name="race" data-race-select>
                        <option value="">– no bingo yet –</option>
                        <?php foreach ($races as $option): ?>
                            <option value="<?= $option ?>"<?= $race === $option ? ' selected' : '' ?>>Race <?= $option ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="button button-small">Save</button></noscript>
                    <span class="save-state" data-race-state aria-live="polite"></span>
                </form>
            <?php else: ?>
                <span id="race" class="race-value"><?= $race === null ? '–' : 'Race ' . $race ?></span>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($locked): ?>
        <div class="flash flash-info">This Champions Meeting is locked. Cards can no longer be changed.</div>
    <?php endif; ?>

    <div class="score-bar" aria-live="polite">
        <div><span class="score-value" data-score="squares"><?= $score->squares ?></span><span class="score-label">squares</span></div>
        <div><span class="score-value" data-score="lines"><?= $score->lines ?></span><span class="score-label">lines</span></div>
        <div class="score-total"><span class="score-value" data-score="points"><?= $score->points ?></span><span class="score-label">points</span></div>
    </div>

    <?php if ($canEdit): ?>
        <form id="mark-form" method="post" action="/c/<?= e($card['public_id']) ?>/mark" hidden>
            <?= csrf_field() ?>
        </form>
        <div class="toast-region" role="status" data-toast-region></div>
    <?php endif; ?>

    <div class="board<?= $canEdit ? ' board-editable' : '' ?>" data-board>
        <?php foreach ($grid as $cell): ?>
            <?php if ($cell['free']): ?>
                <div class="cell cell-free<?= $cell['inLine'] ? ' in-line' : '' ?>" data-position="<?= (int) $cell['position'] ?>" data-free
                     title="Free space" aria-label="Free space">
                    <?php if ($cell['imageUrl'] !== null): ?>
                        <img src="<?= e($cell['imageUrl']) ?>" alt="Free space" loading="eager" decoding="async">
                    <?php else: ?>
                        <span>FREE</span>
                    <?php endif; ?>
                </div>
            <?php else:
                $classes = 'cell' . ($cell['marked'] ? ' marked' : '') . ($cell['inLine'] ? ' in-line' : '');
                $label = '#' . $cell['number'] . ($cell['name'] !== '' ? ' – ' . $cell['name'] : '');
                $image = $cell['imageUrl'] !== null
                    ? '<img src="' . e($cell['imageUrl']) . '" alt="' . e($label) . '" loading="eager" decoding="async">'
                    : '<span class="cell-fallback">' . e($label) . '</span>';
                ?>
                <?php if ($canEdit): ?>
                    <button type="submit" form="mark-form" name="position" value="<?= (int) $cell['position'] ?>"
                            class="<?= $classes ?>" data-position="<?= (int) $cell['position'] ?>"
                            aria-pressed="<?= $cell['marked'] ? 'true' : 'false' ?>" title="<?= e($label) ?>">
                        <?= $image ?>
                    </button>
                <?php else: ?>
                    <div class="<?= $classes ?>" data-position="<?= (int) $cell['position'] ?>" title="<?= e($label) ?>"
                         aria-label="<?= e($label . ($cell['marked'] ? ' (marked)' : '')) ?>">
                        <?= $image ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <div class="card-actions">
        <button type="button" class="button" data-export-png>Download as PNG</button>
        <button type="button" class="button" data-copy-png>Copy as PNG</button>
        <button type="button" class="button" data-copy="<?= e($shareUrl) ?>">Copy share link</button>
        <?php if (!empty($card['rules_url'])): ?>
            <a class="button" href="<?= e($card['rules_url']) ?>" target="_blank" rel="noopener noreferrer">Objective rules ↗</a>
        <?php endif; ?>
        <a class="button" href="/leaderboard/<?= e($card['meeting_slug']) ?>">Leaderboard</a>
    </div>

    <?php if (!$isOwner && !$locked): ?>
        <details class="panel owner-login">
            <summary>This is my card</summary>
            <form method="post" action="/c/<?= e($card['public_id']) ?>/login" class="stack">
                <?= csrf_field() ?>
                <label for="pin">PIN of <?= e($card['display_name']) ?></label>
                <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                       required autocomplete="current-password" class="pin-input">
                <button type="submit" class="button button-primary">Sign in to mark squares</button>
            </form>
        </details>
    <?php endif; ?>
</article>
