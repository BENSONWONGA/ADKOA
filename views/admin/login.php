<?php
$flashes = flash_pull();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Sign in · BENSON Admin</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="login-body">
<div class="login-shell">
    <section class="login-aside">
        <a class="login-brand" href="<?= url('/') ?>">
            <svg viewBox="0 0 48 48" width="34" height="34"><rect width="48" height="48" rx="7" fill="#F6F4EF"/><path d="M9 35C13 22 22 16 31 14v15c-9 1-15 6-22 13z" fill="#E2542C"/></svg>
            <span>BENSON <em>FOOTWEAR</em></span>
        </a>
        <div class="login-aside__copy">
            <p class="mono">Operations console</p>
            <h1>Everything behind the storefront, in one place.</h1>
            <p>Products, inquiries, SEO metadata and geo-targeted markets — the modules a real export site needs after launch.</p>
        </div>
        <ul class="login-aside__list">
            <li><span class="mono">01</span> Product &amp; content management with per-page SEO fields</li>
            <li><span class="mono">02</span> Inquiry pipeline with market and language context</li>
            <li><span class="mono">03</span> SEO audit, sitemap, hreflang and llms.txt controls</li>
            <li><span class="mono">04</span> Geo markets: currency, tax note, lead time, language</li>
        </ul>
        <p class="login-aside__note mono">Demo build · PHP · SQLite</p>
    </section>

    <section class="login-main">
        <form class="login-card" action="<?= url('/admin/login') ?>" method="post">
            <?= csrf_field() ?>
            <p class="mono">Restricted area</p>
            <h2>Sign in to the back office</h2>
            <p class="login-card__lead">Use the demo credentials below to preview every module.</p>

            <?php foreach ($flashes as $flash): ?>
                <div class="admin-flash admin-flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <label class="admin-field">
                <span>Email</span>
                <input type="email" name="email" value="admin@bensonfootwear.com" required autocomplete="username">
            </label>
            <label class="admin-field">
                <span>Password</span>
                <input type="password" name="password" value="admin123" required autocomplete="current-password">
            </label>

            <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Enter console <span aria-hidden="true">→</span></button>

            <div class="login-card__hint">
                <span class="mono">Demo credentials</span>
                <p>admin@bensonfootwear.com / admin123</p>
            </div>
            <a class="login-card__back" href="<?= url('/') ?>">← Back to storefront</a>
        </form>
    </section>
</div>
</body>
</html>
