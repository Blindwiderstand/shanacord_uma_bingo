<?php
/** @var \App\Core\View $view */
/** @var string $username */
/** @var array<string, mixed>|null $player */
/** @var array<string, mixed> $meeting */
/** @var list<array<string, mixed>> $days Playable days, newest first. */
/** @var array<string, string> $old */
$dayChoice = $view->render('partials/day_choice', ['days' => $days, 'selected' => $old['day'] ?? '']);
?>
<section class="panel play-panel narrow">
    <p class="eyebrow"><?= e($meeting['name']) ?></p>

    <?php if ($player !== null): ?>
        <h1>Welcome back, <?= e($player['display_name']) ?></h1>
        <form method="post" action="/play/<?= e($username) ?>" class="stack">
            <?= csrf_field() ?>
            <?= $dayChoice ?>
            <label for="pin">Your 4-digit PIN</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                   required autocomplete="current-password" class="pin-input" autofocus>
            <p class="hint">This device will remember you afterwards.</p>
            <button type="submit" class="button button-primary">Get my card</button>
        </form>
        <p class="muted small">Forgot your PIN? Ask the admin to reset it. Not you? <a href="/">Use another name</a>.</p>

    <?php else: ?>
        <h1>New player: <?= e($username) ?></h1>
        <form method="post" action="/play/<?= e($username) ?>" class="stack">
            <?= csrf_field() ?>
            <?= $dayChoice ?>

            <label for="display_name">Display name <span class="muted">(optional)</span></label>
            <input id="display_name" name="display_name" type="text" maxlength="36"
                   value="<?= e($old['display_name'] ?? '') ?>" placeholder="<?= e($username) ?>">
            <p class="hint">How you appear on the leaderboard. Capitals and symbols are fine. You can change it later.</p>

            <label for="pin">Choose a 4-digit PIN</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                   required autocomplete="new-password" class="pin-input">

            <label for="pin_confirm">Repeat the PIN</label>
            <input id="pin_confirm" name="pin_confirm" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                   required autocomplete="new-password" class="pin-input">
            <p class="hint">You need the PIN to mark squares and to see your cards on another device.</p>

            <button type="submit" class="button button-primary">Create player and get my card</button>
        </form>
        <p class="muted small">Not new? <a href="/">Check the spelling of your username</a>.</p>
    <?php endif; ?>
</section>
