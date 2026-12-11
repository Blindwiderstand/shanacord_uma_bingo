<?php
/** @var \App\Core\View $view */
/** @var array<string, mixed> $meeting */
/** @var list<array<string, mixed>> $meetings */
/** @var list<array<string, mixed>> $days */
/** @var list<array<string, mixed>> $rows */
/** @var list<array<string, mixed>> $fastest */
/** @var list<array<string, mixed>> $average */
$dayNumbers = array_map(static fn (array $day): int => (int) $day['day_number'], $days);
?>
<section class="page-header with-actions">
    <div>
        <p class="eyebrow">Leaderboard<?= $meeting['is_locked'] ? ' · final' : '' ?></p>
        <h1><?= e($meeting['name']) ?></h1>
    </div>
    <?php if (!empty($meeting['rules_url'])): ?>
        <a class="button" href="<?= e($meeting['rules_url']) ?>" target="_blank" rel="noopener noreferrer">Objective rules ↗</a>
    <?php endif; ?>
</section>

<?= $view->render('partials/meeting_tabs', ['meetings' => $meetings, 'activeSlug' => $meeting['slug'], 'base' => '/leaderboard', 'withOverall' => true]) ?>

<section class="panel">
    <h2>Points</h2>
    <?php if ($rows === []): ?>
        <p class="muted">No cards yet.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="table leaderboard-table">
                <thead>
                <tr>
                    <th class="rank">#</th>
                    <th>Player</th>
                    <?php foreach ($dayNumbers as $number): ?>
                        <th class="num">Day <?= $number ?></th>
                    <?php endforeach; ?>
                    <th class="num">Total</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr class="rank-<?= (int) $row['rank'] ?>">
                        <td class="rank"><?= (int) $row['rank'] ?></td>
                        <td><?= e($row['player']['displayName']) ?></td>
                        <?php foreach ($dayNumbers as $number): $dayScore = $row['days'][$number] ?? null; ?>
                            <td class="num">
                                <?php if ($dayScore === null): ?>
                                    <span class="muted">–</span>
                                <?php else: ?>
                                    <span class="strong"><?= $dayScore->points ?></span>
                                    <span class="cell-detail"><?= $dayScore->squares ?> sq · <?= $dayScore->lines ?> ln</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="num">
                            <span class="strong"><?= $row['total']->points ?></span>
                            <span class="cell-detail"><?= $row['total']->squares ?> sq · <?= $row['total']->lines ?> ln</span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted small">sq = squares marked (1 point each) · ln = lines completed (3 points each)</p>
    <?php endif; ?>
</section>

<?= $view->render('partials/fastest_tables', ['fastest' => $fastest, 'average' => $average]) ?>
