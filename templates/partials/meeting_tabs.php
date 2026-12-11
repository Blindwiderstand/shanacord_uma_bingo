<?php
/** @var list<array<string, mixed>> $meetings */
/** @var string|null $activeSlug */
/** @var string $base "/leaderboard" or "/stats" */
/** @var bool $withOverall */
?>
<nav class="tabs" aria-label="Champions Meetings">
    <?php if ($withOverall): ?>
        <a href="<?= e($base . '/all') ?>"<?= $activeSlug === null ? ' class="active" aria-current="page"' : '' ?>>All meetings</a>
    <?php endif; ?>
    <?php foreach ($meetings as $meeting): ?>
        <a href="<?= e($base . '/' . $meeting['slug']) ?>"<?= $activeSlug === $meeting['slug'] ? ' class="active" aria-current="page"' : '' ?>><?= e($meeting['name']) ?></a>
    <?php endforeach; ?>
</nav>
