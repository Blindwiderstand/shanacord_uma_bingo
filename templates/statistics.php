<?php
/** @var \App\Core\View $view */
/** @var array<string, mixed>|null $meeting */
/** @var list<array<string, mixed>> $meetings */
/** @var list<array<string, mixed>> $days */
/** @var list<array<string, mixed>> $rows */
$dayNumbers = array_map(static fn (array $day): int => (int) $day['day_number'], $days);
$percent = static fn (?float $value): string => $value === null ? '–' : number_format($value, 1) . ' %';
?>
<section class="page-header">
    <p class="eyebrow">Statistics</p>
    <h1><?= $meeting === null ? 'Statistics' : e($meeting['name']) ?></h1>
</section>

<?php if ($meeting === null): ?>
    <p class="panel muted">No Champions Meetings yet.</p>
<?php else: ?>
    <?= $view->render('partials/meeting_tabs', ['meetings' => $meetings, 'activeSlug' => $meeting['slug'], 'base' => '/stats', 'withOverall' => false]) ?>

    <section class="panel">
        <h2>How often each objective was completed</h2>
        <p class="muted small">Share of all cards on which the objective was marked. Most completed first.</p>
        <div class="table-scroll">
            <table class="table stats-table">
                <thead>
                <tr>
                    <th>Objective</th>
                    <th class="num">Overall</th>
                    <?php foreach ($dayNumbers as $number): ?>
                        <th class="num">Day <?= $number ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <div class="objective-cell">
                                <?php if ($row['imageUrl'] !== null): ?>
                                    <img src="<?= e($row['imageUrl']) ?>" alt="" class="thumb" loading="lazy">
                                <?php endif; ?>
                                <span><strong>#<?= (int) $row['number'] ?></strong><?= $row['name'] !== '' ? ' ' . e($row['name']) : '' ?></span>
                            </div>
                        </td>
                        <td class="num">
                            <span class="strong"><?= $percent($row['overall']) ?></span>
                            <span class="bar" aria-hidden="true"><span class="bar-fill" data-width="<?= e((string) ($row['overall'] ?? 0)) ?>"></span></span>
                        </td>
                        <?php foreach ($dayNumbers as $number): ?>
                            <td class="num"><?= $percent($row['days'][$number] ?? null) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
