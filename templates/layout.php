<?php
/** @var string $content */
/** @var string|null $title */
/** @var list<array{type: string, message: string}> $flashes */
$currentPlayer = $currentPlayer ?? null;
$isAdmin = $isAdmin ?? false;
$currentPath = $currentPath ?? '/';
$currentUri = $currentUri ?? $currentPath;
$theme = ($theme ?? 'dark') === 'light' ? 'light' : 'dark';
$otherTheme = $theme === 'light' ? 'dark' : 'light';
$navItems = [
    ['/', 'Play'],
    ['/leaderboard', 'Leaderboard'],
    ['/stats', 'Statistics'],
];
if ($currentPlayer !== null) {
    $navItems[] = ['/players/' . $currentPlayer['username'], 'My cards'];
}
if ($isAdmin) {
    $navItems[] = ['/admin', 'Admin'];
}
$isActive = static fn (string $href): bool => $href === '/'
    ? $currentPath === '/' || str_starts_with($currentPath, '/play') || str_starts_with($currentPath, '/c/')
    : str_starts_with($currentPath, $href);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="<?= e($theme) ?>">
    <title><?= e(($title ?? null) ? $title . ' · Uma Bingo' : 'Uma Bingo') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/">
            <span class="brand-mark" aria-hidden="true">★</span>
            <span>Uma Bingo</span>
        </a>
        <nav class="site-nav" aria-label="Main">
            <?php foreach ($navItems as [$href, $label]): ?>
                <a href="<?= e($href) ?>"<?= $isActive($href) ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="/theme" class="theme-form" data-theme-form>
            <?= csrf_field() ?>
            <input type="hidden" name="theme" value="<?= e($otherTheme) ?>" data-theme-value>
            <input type="hidden" name="return" value="<?= e($currentUri) ?>">
            <button type="submit" class="theme-toggle" data-theme-toggle
                    aria-label="Switch to <?= e($otherTheme) ?> mode" title="Switch to <?= e($otherTheme) ?> mode">
                <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.5"/>
                    <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                </svg>
                <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11z"/>
                </svg>
            </button>
        </form>
    </div>
</header>

<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>Shanacord Uma Bingo</span>
        <?php if ($currentPlayer !== null): ?>
            <form method="post" action="/logout" class="inline-form">
                <?= csrf_field() ?>
                <span class="muted">Signed in as <?= e($currentPlayer['display_name']) ?></span>
                <button type="submit" class="link-button">Sign out</button>
            </form>
        <?php endif; ?>
    </div>
</footer>
</body>
</html>
