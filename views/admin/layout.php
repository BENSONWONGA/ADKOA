<?php
/** @var string $content */
/** @var string $title */
$flashes = flash_pull();
$nav = [
    ['/admin', '01', 'Dashboard', 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
    ['/admin/products', '02', 'Products', 'M4 7l8-4 8 4v10l-8 4-8-4z M4 7l8 4 8-4 M12 11v10'],
    ['/admin/categories', '03', 'Categories', 'M4 5h7v7H4z M13 5h7v7h-7z M4 14h7v6H4z M13 14h7v6h-7z'],
    ['/admin/posts', '04', 'Insights', 'M5 4h14v16H5z M8 8h8 M8 12h8 M8 16h5'],
    ['/admin/inquiries', '05', 'Inquiries', 'M4 6h16v12H4z M4 7l8 6 8-6'],
    ['/admin/seo', '06', 'SEO center', 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14z M16 16l4 4'],
    ['/admin/geo', '07', 'GEO center', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z M3 12h18 M12 3c3 3 3 15 0 18 M12 3c-3 3-3 15 0 18'],
    ['/admin/settings', '08', 'Settings', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z M4 12h2 M18 12h2 M12 4v2 M12 18v2 M6.5 6.5l1.5 1.5 M16 16l1.5 1.5 M17.5 6.5L16 8 M8 16l-1.5 1.5'],
];
$newCount = (int) Db::value("SELECT COUNT(*) FROM inquiries WHERE status = 'new'");
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title) ?> · BENSON Admin</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="sidebar">
        <a class="sidebar__brand" href="<?= url('/admin') ?>">
            <span class="sidebar__mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="30" height="30"><rect width="48" height="48" rx="7" fill="#F6F4EF"/><path d="M9 35C13 22 22 16 31 14v15c-9 1-15 6-22 13z" fill="#E2542C"/></svg>
            </span>
            <span>
                <strong>BENSON</strong>
                <small>Operations</small>
            </span>
        </a>

        <nav class="sidebar__nav" aria-label="Admin">
            <?php $current = current_path(); ?>
            <?php foreach ($nav as [$href, $index, $label, $icon]): ?>
                <?php $isActive = $href === '/admin' ? $current === '/admin' : str_starts_with($current, $href); ?>
                <a class="sidebar__link<?= $isActive ? ' is-active' : '' ?>" href="<?= url($href) ?>">
                    <span class="sidebar__index mono"><?= e($index) ?></span>
                    <span class="sidebar__label"><?= e($label) ?></span>
                    <?php if ($label === 'Inquiries' && $newCount > 0): ?>
                        <span class="sidebar__count"><?= $newCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar__foot">
            <a class="sidebar__site" href="<?= url('/') ?>" target="_blank" rel="noopener">
                View live site <span aria-hidden="true">↗</span>
            </a>
            <div class="sidebar__user">
                <span class="sidebar__avatar"><?= e(strtoupper(substr((string) (Auth::user()['name'] ?? 'B'), 0, 1))) ?></span>
                <span>
                    <strong><?= e(Auth::user()['name'] ?? '') ?></strong>
                    <small><?= e(Auth::user()['email'] ?? '') ?></small>
                </span>
            </div>
            <form action="<?= url('/admin/logout') ?>" method="post">
                <?= csrf_field() ?>
                <button class="sidebar__logout" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="admin-eyebrow">Benson / back office</p>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="admin-topbar__actions">
                <a class="admin-btn admin-btn--ghost" href="<?= url('/') ?>" target="_blank" rel="noopener">Preview site ↗</a>
                <a class="admin-btn admin-btn--primary" href="<?= url('/admin/products/new') ?>">+ New product</a>
            </div>
        </header>

        <?php if ($flashes): ?>
            <div class="admin-flashes">
                <?php foreach ($flashes as $flash): ?>
                    <div class="admin-flash admin-flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <main class="admin-content">
            <?= $content ?>
        </main>

        <footer class="admin-foot">
            <span>BENSON FOOTWEAR · admin preview</span>
            <span class="mono">PHP <?= PHP_VERSION ?> · SQLite</span>
        </footer>
    </div>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
