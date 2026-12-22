<?php
/** @var string $content */
/** @var string $title */
$flashes = flash_pull();
$nav = [
    ['/admin', '01', 'Dashboard'],
    ['/admin/products', '02', 'Products'],
    ['/admin/categories', '03', 'Categories'],
    ['/admin/posts', '04', 'Insights'],
    ['/admin/inquiries', '05', 'Inquiries'],
    ['/admin/seo', '06', 'SEO center'],
    ['/admin/geo', '07', 'GEO center'],
    ['/admin/settings', '08', 'Settings'],
];
$newCount = (int) Db::value("SELECT COUNT(*) FROM inquiries WHERE status = 'new'");
$current = current_path();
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
            <span><strong>BENSON</strong><small>Operations</small></span>
        </a>
        <nav class="sidebar__nav" aria-label="Admin">
            <?php foreach ($nav as [$href, $index, $label]): ?>
                <?php $active = $href === '/admin' ? $current === '/admin' : str_starts_with($current, $href); ?>
                <a class="sidebar__link<?= $active ? ' is-active' : '' ?>" href="<?= url($href) ?>">
                    <span class="sidebar__index mono"><?= e($index) ?></span>
                    <span class="sidebar__label"><?= e($label) ?></span>
                    <?php if ($label === 'Inquiries' && $newCount > 0): ?><span class="sidebar__count"><?= $newCount ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar__foot">
            <a class="sidebar__site" href="<?= url('/') ?>" target="_blank" rel="noopener">View live site <span aria-hidden="true">↗</span></a>
            <div class="sidebar__user">
                <span class="sidebar__avatar"><?= e(strtoupper(substr((string) (Auth::user()['name'] ?? 'B'), 0, 1))) ?></span>
                <span><strong><?= e(Auth::user()['name'] ?? '') ?></strong><small><?= e(Auth::user()['email'] ?? '') ?></small></span>
            </div>
            <form action="<?= url('/admin/logout') ?>" method="post"><?= csrf_field() ?><button class="sidebar__logout" type="submit">Sign out</button></form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div><p class="admin-eyebrow">Benson / back office</p><h1><?= e($title) ?></h1></div>
            <div class="admin-topbar__actions">
                <a class="admin-btn admin-btn--ghost" href="<?= url('/') ?>" target="_blank" rel="noopener">Preview site ↗</a>
                <a class="admin-btn admin-btn--primary" href="<?= url('/admin/products/new') ?>">+ New product</a>
            </div>
        </header>

        <?php if ($flashes): ?>
            <div class="admin-flashes">
                <?php foreach ($flashes as $flash): ?><div class="admin-flash admin-flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <main class="admin-content"><?= $content ?></main>

        <footer class="admin-foot"><span>BENSON FOOTWEAR · admin preview</span><span class="mono">PHP <?= PHP_VERSION ?> · SQLite</span></footer>
    </div>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
