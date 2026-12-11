<?php
/** @var list<array<string, mixed>> $fastest */
/** @var list<array<string, mixed>> $average */
?>
<div class="two-columns">
    <section class="panel">
        <h2>Fastest bingo</h2>
        <p class="muted small">Who completed a bingo the fastest.</p>
        <?php if ($fastest === []): ?>
            <p class="muted">Nobody has entered a first-bingo race yet.</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th class="rank">#</th><th>Player</th><th class="num">Race</th></tr></thead>
                <tbody>
                <?php foreach ($fastest as $row): ?>
                    <tr class="rank-<?= (int) $row['rank'] ?>">
                        <td class="rank"><?= (int) $row['rank'] ?></td>
                        <td><?= e($row['player']['displayName']) ?></td>
                        <td class="num"><?= (int) $row['race'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Fastest on average</h2>
        <p class="muted small">Average race of the first bingo. Days without a bingo are skipped.</p>
        <?php if ($average === []): ?>
            <p class="muted">Nobody has entered a first-bingo race yet.</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th class="rank">#</th><th>Player</th><th class="num">Average</th><th class="num">Days</th></tr></thead>
                <tbody>
                <?php foreach ($average as $row): ?>
                    <tr class="rank-<?= (int) $row['rank'] ?>">
                        <td class="rank"><?= (int) $row['rank'] ?></td>
                        <td><?= e($row['player']['displayName']) ?></td>
                        <td class="num"><?= e(format_average($row['average'])) ?></td>
                        <td class="num"><?= (int) $row['count'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
