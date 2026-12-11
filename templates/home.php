<?php
/** @var array{meeting: array<string, mixed>|null, day: array<string, mixed>|null, playableDays: list<array<string, mixed>>, locked: bool} $round */
/** @var array<string, mixed>|null $player */
/** @var list<array{day: array<string, mixed>, card: array<string, mixed>|null}> $dayCards Signed-in player's days, newest first. */
/** @var array<string, string> $old */
$meeting = $round['meeting'];
$latestDay = $round['day'];
$playableDays = $round['playableDays'];
// The newest day exists but has no complete set of images yet.
$latestBeingPrepared = $latestDay !== null && !$round['locked'] && !\App\Service\CurrentRound::isReady($latestDay);
?>
<section class="hero">
    <?php if ($meeting !== null && $latestDay !== null): ?>
        <p class="eyebrow">Champions Meeting</p>
        <h1><?= e($meeting['name']) ?></h1>
        <p class="hero-day">Day <?= (int) $latestDay['day_number'] ?></p>
    <?php else: ?>
        <h1>Uma Bingo</h1>
    <?php endif; ?>
</section>

<section class="panel play-panel">
    <?php if ($playableDays === []): ?>
        <h2>No round right now</h2>
        <p class="muted">
            <?php if ($round['locked']): ?>
                This Champions Meeting is over. See you at the next one!
            <?php elseif ($latestDay === null): ?>
                The next Champions Meeting hasn't started yet.
            <?php elseif ($latestBeingPrepared): ?>
                Day <?= (int) $latestDay['day_number'] ?> is being prepared. Check back soon!
            <?php else: ?>
                Card creation is closed right now. Check back for the next day!
            <?php endif; ?>
        </p>

    <?php elseif ($player !== null): ?>
        <h2>Your cards</h2>
        <ul class="day-cards">
            <?php foreach ($dayCards as $entry): $dayNumber = (int) $entry['day']['day_number']; ?>
                <li>
                    <span class="day-cards-label">Day <?= $dayNumber ?></span>
                    <?php if ($entry['card'] !== null): ?>
                        <a class="button" href="/c/<?= e($entry['card']['public_id']) ?>">Open my card</a>
                    <?php else: ?>
                        <form method="post" action="/play/<?= e($player['username']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="day" value="<?= (int) $entry['day']['id'] ?>">
                            <button type="submit" class="button button-primary">Get my Day <?= $dayNumber ?> card</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="muted small">Cards are random and can't be rerolled.<br>Not <?= e($player['display_name']) ?>? Sign out at the bottom of the page.</p>

    <?php else: ?>
        <h2>Get your bingo card</h2>
        <form method="post" action="/play" class="stack">
            <?= csrf_field() ?>
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required maxlength="36"
                   pattern="[A-Za-z0-9]{1,36}" autocapitalize="none" autocomplete="username" spellcheck="false"
                   value="<?= e($old['username'] ?? '') ?>" placeholder="for example uni">
            <p class="hint">Letters and numbers only. New here? You'll pick a PIN next.</p>
            <button type="submit" class="button button-primary">Continue</button>
        </form>
    <?php endif; ?>

    <?php if ($playableDays !== [] && $latestBeingPrepared): ?>
        <p class="muted small">Day <?= (int) $latestDay['day_number'] ?> is being prepared and opens soon.</p>
    <?php endif; ?>
</section>

<section class="link-cards">
    <a class="link-card" href="/leaderboard">
        <strong>Leaderboard</strong>
        <span class="muted">Take the Bingo Crown for yourself</span>
    </a>
    <a class="link-card" href="/stats">
        <strong>Statistics</strong>
        <span class="muted">Find out which objectives are the toughest</span>
    </a>
    <?php if ($meeting !== null && !empty($meeting['rules_url'])): ?>
        <a class="link-card" href="<?= e($meeting['rules_url']) ?>" target="_blank" rel="noopener noreferrer">
            <strong>Objective rules ↗</strong>
            <span class="muted">For <?= e($meeting['name']) ?></span>
        </a>
    <?php endif; ?>
</section>
