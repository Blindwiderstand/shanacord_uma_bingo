<?php
/** @var \App\Core\View $view */
/** @var list<array<string, mixed>> $meetings */
/** @var array<string, string> $old */
?>
<?= $view->render('admin/nav') ?>

<section class="page-header">
    <p class="eyebrow">Admin</p>
    <h1>Champions Meetings</h1>
</section>

<section class="panel">
    <?php if ($meetings === []): ?>
        <p class="muted">No Champions Meetings yet. Create the first one below.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="table">
                <thead><tr><th>Name</th><th class="num">Days</th><th class="num">Cards</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($meetings as $meeting): ?>
                    <tr>
                        <td><a href="/admin/meetings/<?= (int) $meeting['id'] ?>"><?= e($meeting['name']) ?></a></td>
                        <td class="num"><?= (int) $meeting['day_count'] ?></td>
                        <td class="num"><?= (int) $meeting['card_count'] ?></td>
                        <td><?= $meeting['is_locked'] ? '<span class="badge">locked</span>' : '<span class="badge badge-live">open</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted small">Players get cards for the latest day of the newest meeting, while it's open.</p>
    <?php endif; ?>
</section>

<section class="panel narrow">
    <h2>New Champions Meeting</h2>
    <form method="post" action="/admin/meetings" class="stack">
        <?= csrf_field() ?>
        <label for="name">Name</label>
        <input id="name" name="name" type="text" required maxlength="100" value="<?= e($old['name'] ?? '') ?>" placeholder="for example Taurus Cup 2026">
        <label for="rules_url">Rules document link <span class="muted">(optional)</span></label>
        <input id="rules_url" name="rules_url" type="url" maxlength="500" value="<?= e($old['rules_url'] ?? '') ?>" placeholder="https://docs.google.com/…">
        <button type="submit" class="button button-primary">Create</button>
    </form>
</section>
