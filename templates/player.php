<?php
/** @var array<string, mixed> $player */
/** @var array<int, array{name: string, slug: string, cards: list<array<string, mixed>>}> $meetings */
/** @var array<string, string> $old */
?>
<section class="page-header">
    <p class="eyebrow">Player · <?= e($player['username']) ?></p>
    <h1><?= e($player['display_name']) ?></h1>
</section>

<?php if ($meetings === []): ?>
    <p class="panel muted">No cards yet. <a href="/">Get your first card</a>.</p>
<?php endif; ?>

<?php foreach ($meetings as $meeting): ?>
    <section class="panel">
        <div class="panel-title">
            <h2><?= e($meeting['name']) ?></h2>
            <a href="/leaderboard/<?= e($meeting['slug']) ?>" class="small">Leaderboard →</a>
        </div>
        <ul class="card-list">
            <?php foreach ($meeting['cards'] as $card): ?>
                <li>
                    <a href="/c/<?= e($card['public_id']) ?>" class="card-list-item">
                        <strong>Day <?= (int) $card['day_number'] ?></strong>
                        <span><?= $card['score']->points ?> pts</span>
                        <span class="muted small"><?= $card['score']->squares ?> squares · <?= $card['score']->lines ?> lines<?= $card['first_bingo_race'] !== null ? ' · bingo in race ' . (int) $card['first_bingo_race'] : '' ?></span>
                        <?php if ($card['is_locked']): ?><span class="badge">locked</span><?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>

<section class="panel narrow">
    <h2>Display name</h2>
    <form method="post" action="/players/<?= e($player['username']) ?>/display-name" class="stack">
        <?= csrf_field() ?>
        <label for="display_name">Shown on leaderboards and cards</label>
        <input id="display_name" name="display_name" type="text" maxlength="36" required
               value="<?= e($old['display_name'] ?? $player['display_name']) ?>">
        <button type="submit" class="button button-primary">Save</button>
    </form>
</section>

<section class="panel narrow" id="change-pin">
    <h2>Change PIN</h2>
    <form method="post" action="/players/<?= e($player['username']) ?>/pin" class="stack">
        <?= csrf_field() ?>
        <label for="current_pin">Current PIN</label>
        <input id="current_pin" name="current_pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
               required autocomplete="current-password" class="pin-input">
        <label for="new_pin">New 4-digit PIN</label>
        <input id="new_pin" name="new_pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
               required autocomplete="new-password" class="pin-input">
        <label for="new_pin_confirm">Repeat the new PIN</label>
        <input id="new_pin_confirm" name="new_pin_confirm" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
               required autocomplete="new-password" class="pin-input">
        <p class="hint">This device stays signed in. Your other devices will ask for the new PIN.</p>
        <button type="submit" class="button button-primary">Change PIN</button>
    </form>
</section>
