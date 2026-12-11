<?php
/** @var \App\Core\View $view */
/** @var array<string, mixed> $player */
/** @var list<array<string, mixed>> $cards */
$id = (int) $player['id'];
?>
<?= $view->render('admin/nav') ?>

<section class="page-header">
    <p class="eyebrow"><a href="/admin/players">Players</a></p>
    <h1><?= e($player['display_name']) ?> <span class="muted">(<?= e($player['username']) ?>)</span></h1>
</section>

<section class="panel">
    <h2>Cards</h2>
    <?php if ($cards === []): ?>
        <p class="muted">No cards.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="table">
                <thead><tr><th>Meeting</th><th>Day</th><th class="num">Points</th><th class="num">Race</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($cards as $card): ?>
                    <tr>
                        <td><?= e($card['meeting_name']) ?></td>
                        <td><a href="/c/<?= e($card['public_id']) ?>">Day <?= (int) $card['day_number'] ?></a></td>
                        <td class="num"><?= $card['score']->points ?></td>
                        <td class="num"><?= $card['first_bingo_race'] === null ? '–' : (int) $card['first_bingo_race'] ?></td>
                        <td>
                            <div class="button-row">
                                <form method="post" action="/admin/cards/<?= e($card['public_id']) ?>/reroll">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="button button-small"
                                            data-confirm="Reroll this card? All its marks and the first-bingo race will be reset.">Reroll</button>
                                </form>
                                <form method="post" action="/admin/cards/<?= e($card['public_id']) ?>/delete">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="button button-small button-danger"
                                            data-confirm="Delete this card? This can't be undone.">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="two-columns">
    <section class="panel">
        <h2>Reset PIN</h2>
        <p class="muted small">PINs are stored as hashes, so nobody can look them up – but you can set a new one.
            The player is signed out on all their devices.</p>
        <form method="post" action="/admin/players/<?= $id ?>/pin" class="stack">
            <?= csrf_field() ?>
            <label for="pin">New 4-digit PIN</label>
            <input id="pin" name="pin" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required autocomplete="off" class="pin-input">
            <button type="submit" class="button button-primary">Set new PIN</button>
        </form>
    </section>

    <section class="panel">
        <h2>Display name</h2>
        <form method="post" action="/admin/players/<?= $id ?>/display-name" class="stack">
            <?= csrf_field() ?>
            <label for="display_name">Display name</label>
            <input id="display_name" name="display_name" type="text" maxlength="36" required value="<?= e($player['display_name']) ?>">
            <button type="submit" class="button button-primary">Save</button>
        </form>
    </section>
</div>

<section class="panel danger-zone">
    <h2>Delete player</h2>
    <p class="muted small">Deletes the player and all of their cards. This can't be undone.</p>
    <form method="post" action="/admin/players/<?= $id ?>/delete">
        <?= csrf_field() ?>
        <button type="submit" class="button button-danger"
                data-confirm="Delete <?= e($player['username']) ?> and all their cards? This can't be undone.">Delete player</button>
    </form>
</section>
