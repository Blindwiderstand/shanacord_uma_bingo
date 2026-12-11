<?php
/** @var \App\Core\View $view */
/** @var list<array<string, mixed>> $meetings */
/** @var list<array<string, mixed>> $rows */
/** @var list<array<string, mixed>> $fastest */
/** @var list<array<string, mixed>> $average */
?>
<section class="page-header">
    <p class="eyebrow">Leaderboard</p>
    <h1>All Champions Meetings</h1>
</section>

<?= $view->render('partials/meeting_tabs', ['meetings' => $meetings, 'activeSlug' => null, 'base' => '/leaderboard', 'withOverall' => true]) ?>

<section class="panel">
    <h2>Points</h2>
    <?php if ($rows === []): ?>
        <p class="muted">No cards yet.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="table">
                <thead>
                <tr>
                    <th class="rank">#</th>
                    <th>Player</th>
                    <th class="num">Meetings</th>
                    <th class="num">Days</th>
                    <th class="num">Squares</th>
                    <th class="num">Lines</th>
                    <th class="num">Points</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr class="rank-<?= (int) $row['rank'] ?>">
                        <td class="rank"><?= (int) $row['rank'] ?></td>
                        <td><?= e($row['player']['displayName']) ?></td>
                        <td class="num"><?= (int) $row['meetings'] ?></td>
                        <td class="num"><?= (int) $row['days'] ?></td>
                        <td class="num"><?= $row['total']->squares ?></td>
                        <td class="num"><?= $row['total']->lines ?></td>
                        <td class="num strong"><?= $row['total']->points ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?= $view->render('partials/fastest_tables', ['fastest' => $fastest, 'average' => $average]) ?>
