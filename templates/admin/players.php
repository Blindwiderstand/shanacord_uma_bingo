<?php
/** @var \App\Core\View $view */
/** @var list<array<string, mixed>> $players */
?>
<?= $view->render('admin/nav') ?>

<section class="page-header">
    <p class="eyebrow">Admin</p>
    <h1>Players</h1>
</section>

<section class="panel">
    <?php if ($players === []): ?>
        <p class="muted">No players yet.</p>
    <?php else: ?>
        <input type="search" class="table-filter" placeholder="Filter players…" data-table-filter="players-table" aria-label="Filter players">
        <div class="table-scroll">
            <table class="table" id="players-table">
                <thead><tr><th>Username</th><th>Display name</th><th class="num">Cards</th><th>Since</th></tr></thead>
                <tbody>
                <?php foreach ($players as $player): ?>
                    <tr>
                        <td><a href="/admin/players/<?= (int) $player['id'] ?>"><?= e($player['username']) ?></a></td>
                        <td><?= e($player['display_name']) ?></td>
                        <td class="num"><?= (int) $player['card_count'] ?></td>
                        <td class="muted small"><?= e(substr((string) $player['created_at'], 0, 10)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
