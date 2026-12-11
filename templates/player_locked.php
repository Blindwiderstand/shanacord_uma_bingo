<?php
/** @var array<string, mixed> $player */
?>
<section class="panel narrow">
    <p class="eyebrow">Player · <?= e($player['username']) ?></p>
    <h1><?= e($player['display_name']) ?></h1>
    <form method="post" action="/players/<?= e($player['username']) ?>/login" class="stack">
        <?= csrf_field() ?>
        <label for="pin">Enter the PIN to see all cards</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
               required autocomplete="current-password" class="pin-input" autofocus>
        <button type="submit" class="button button-primary">Show cards</button>
    </form>
    <p class="muted small">Forgot your PIN? Ask the admin to reset it.</p>
</section>
