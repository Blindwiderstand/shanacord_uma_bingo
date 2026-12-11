<?php
/** @var string $currentPath */
$links = [['/admin', 'Champions Meetings'], ['/admin/players', 'Players']];
?>
<div class="admin-bar">
    <nav class="tabs" aria-label="Admin">
        <?php foreach ($links as [$href, $label]):
            $active = $href === '/admin'
                ? !str_starts_with($currentPath, '/admin/players')
                : str_starts_with($currentPath, $href); ?>
            <a href="<?= e($href) ?>"<?= $active ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="/admin/logout" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="link-button">Sign out of admin</button>
    </form>
</div>
