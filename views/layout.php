<?php
/** @var string $content */
$flashes = flash_pull();
old_clear();
$navCategories = $categories ?? [];
$regionList = $regions ?? [];
$langList = $langs ?? Seo::$locales;
?><!doctype html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10161D">
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <?php if (current_path() === '/'): ?>
        <link rel="preload" as="image" href="/assets/img/hero.jpg" fetchpriority="high">
    <?php endif; ?>
    <?= Seo::head() ?>
    <link rel="stylesheet" href="<?= asset('css/site.css') ?>">
</head>
<body class="site">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
    <div class="topbar__inner">
        <p class="topbar__meta">
            <span class="dot"></span>
            <?= e(setting('city', 'Jinjiang')) ?>, CN
            <span class="divider">/</span>
            <?= e(t('topbar.ship_to')) ?>: <strong><?= e(Geo::regionName()) ?></strong>
            <span class="divider">/</span>
            <span class="mono"><?= e(Geo::currency()) ?></span>
        </p>

        <div class="topbar__actions">
            <details class="menu">
                <summary>
                    <span class="menu__label"><?= e(t('topbar.market')) ?></span>
                    <span class="menu__value"><?= e(Geo::regionName()) ?></span>
                    <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
                </summary>
                <div class="menu__panel">
                    <p class="menu__title"><?= e(t('topbar.ship_to')) ?></p>
                    <?php foreach ($regionList as $region): ?>
                        <a class="menu__item<?= $region['code'] === (Geo::$region['code'] ?? '') ? ' is-active' : '' ?>" href="<?= url('/region/' . $region['code']) ?>">
                            <span><?= e($region['name']) ?></span>
                            <span class="menu__sub"><?= e($region['currency']) ?> · <?= e($region['lead_time']) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <p class="menu__note"><?= e(Geo::taxNote()) ?></p>
                </div>
            </details>

            <details class="menu">
                <summary>
                    <span class="menu__label"><?= e(t('topbar.language')) ?></span>
                    <span class="menu__value"><?= e(strtoupper(current_lang())) ?></span>
                    <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
                </summary>
                <div class="menu__panel">
                    <?php foreach ($langList as $code => $label): ?>
                        <a class="menu__item<?= $code === current_lang() ? ' is-active' : '' ?>" href="<?= url('/lang/' . $code) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>">
                            <span><?= e($label) ?></span>
                            <span class="menu__sub"><?= e(strtoupper($code)) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>

            <a class="topbar__link" href="/sitemap.xml" title="XML sitemap">Sitemap</a>
        </div>
    </div>
</div>

<header class="header" id="header">
    <div class="header__inner">
        <a class="brand" href="<?= url('/') ?>" aria-label="<?= e(setting('company_name')) ?> — home">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="34" height="34"><rect width="48" height="48" rx="7" fill="currentColor"/><path d="M9 35C13 22 22 16 31 14v15c-9 1-15 6-22 13z" fill="#E2542C"/><rect x="9" y="38" width="30" height="3" fill="#F6F4EF" opacity=".85"/></svg>
            </span>
            <span class="brand__text">
                <span class="brand__name"><?= e(setting('company_short', 'BENSON')) ?></span>
                <span class="brand__sub">Footwear</span>
            </span>
        </a>

        <nav class="nav" aria-label="Primary">
            <details class="nav__drop">
                <summary class="nav__link<?= nav_active('/products') ?>">
                    <?= e(t('nav.products')) ?>
                    <svg width="9" height="9" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
                </summary>
                <div class="nav__panel">
                    <div class="nav__panel-grid">
                        <?php foreach ($navCategories as $cat): ?>
                            <a class="nav__cat" href="<?= url('/collections/' . $cat['slug']) ?>">
                                <span class="nav__cat-name"><?= e($cat['name']) ?></span>
                                <span class="nav__cat-sub"><?= e($cat['tagline']) ?></span>
                                <span class="nav__cat-count"><?= (int) $cat['product_count'] ?> styles</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <a class="nav__panel-foot" href="<?= url('/products') ?>"><?= e(t('cta.view_products')) ?> <span aria-hidden="true">→</span></a>
                </div>
            </details>
            <a class="nav__link<?= nav_active('/factory') ?>" href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?></a>
            <a class="nav__link<?= nav_active('/sustainability') ?>" href="<?= url('/sustainability') ?>"><?= e(t('nav.sustainability')) ?></a>
            <a class="nav__link<?= nav_active('/news') ?>" href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a>
            <a class="nav__link<?= nav_active('/about') ?>" href="<?= url('/about') ?>"><?= e(t('nav.about')) ?></a>
            <a class="nav__link<?= nav_active('/contact') ?>" href="<?= url('/contact') ?>"><?= e(t('nav.contact')) ?></a>
        </nav>

        <div class="header__actions">
            <form class="header__search" action="<?= url('/search') ?>" method="get" role="search">
                <input type="search" name="q" placeholder="<?= e(t('products.search')) ?>" aria-label="<?= e(t('nav.search')) ?>">
                <button type="submit" aria-label="<?= e(t('nav.search')) ?>">
                    <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l4 4" stroke="currentColor" stroke-width="1.5"/></svg>
                </button>
            </form>
            <a class="btn btn--primary btn--sm" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?></a>
            <button class="nav-toggle" type="button" aria-label="<?= e(t('nav.menu')) ?>" aria-expanded="false" data-nav-toggle>
                <span></span><span></span>
            </button>
        </div>
    </div>
    <div class="mobile-nav" data-mobile-nav>
        <?php foreach ($navCategories as $cat): ?>
            <a href="<?= url('/collections/' . $cat['slug']) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= url('/products') ?>"><?= e(t('cta.view_products')) ?></a>
        <a href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?></a>
        <a href="<?= url('/sustainability') ?>"><?= e(t('nav.sustainability')) ?></a>
        <a href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a>
        <a href="<?= url('/about') ?>"><?= e(t('nav.about')) ?></a>
        <a href="<?= url('/contact') ?>"><?= e(t('nav.contact')) ?></a>
    </div>
</header>

<?php if ($flashes): ?>
    <div class="flash-stack" role="status">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main">
    <?= $content ?>
</main>

<footer class="footer">
    <div class="footer__top">
        <div class="footer__grid">
            <div class="footer__brand">
                <a class="brand brand--light" href="<?= url('/') ?>">
                    <span class="brand__mark" aria-hidden="true">
                        <svg viewBox="0 0 48 48" width="34" height="34"><rect width="48" height="48" rx="7" fill="#F6F4EF"/><path d="M9 35C13 22 22 16 31 14v15c-9 1-15 6-22 13z" fill="#E2542C"/></svg>
                    </span>
                    <span class="brand__text">
                        <span class="brand__name"><?= e(setting('company_short', 'BENSON')) ?></span>
                        <span class="brand__sub">Footwear</span>
                    </span>
                </a>
                <p class="footer__intro"><?= e(setting('company_intro')) ?></p>
                <p class="footer__certs"><?= e(setting('certifications')) ?></p>
                <p class="footer__note"><?= e(t('footer.note')) ?></p>
            </div>

            <nav class="footer__col" aria-label="Products">
                <h2><?= e(t('footer.products')) ?></h2>
                <?php foreach ($navCategories as $cat): ?>
                    <a href="<?= url('/collections/' . $cat['slug']) ?>"><?= e($cat['name']) ?></a>
                <?php endforeach; ?>
            </nav>

            <nav class="footer__col" aria-label="Company">
                <h2><?= e(t('footer.company')) ?></h2>
                <a href="<?= url('/about') ?>"><?= e(t('nav.about')) ?></a>
                <a href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?></a>
                <a href="<?= url('/sustainability') ?>"><?= e(t('nav.sustainability')) ?></a>
                <a href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a>
                <a href="<?= url('/contact') ?>"><?= e(t('nav.contact')) ?></a>
            </nav>

            <nav class="footer__col" aria-label="Resources">
                <h2><?= e(t('footer.resources')) ?></h2>
                <a href="<?= url('/sitemap.xml') ?>"><?= e(t('footer.sitemap')) ?></a>
                <a href="<?= url('/llms.txt') ?>"><?= e(t('footer.ai')) ?></a>
                <a href="<?= url('/legal') ?>#privacy"><?= e(t('footer.privacy')) ?></a>
                <a href="<?= url('/legal') ?>#terms"><?= e(t('footer.terms')) ?></a>
                <a href="<?= url('/admin') ?>">Admin</a>
            </nav>

            <div class="footer__col footer__contact">
                <h2><?= e(t('footer.contact')) ?></h2>
                <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
                <a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
                <p><?= e(setting('address')) ?><br><?= e(setting('city')) ?>, <?= e(setting('province')) ?>, China</p>
                <div class="footer__market">
                    <span class="mono"><?= e(Geo::regionName()) ?></span>
                    <span><?= e(Geo::incoterm()) ?> · <?= e(Geo::leadTime()) ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="footer__bottom">
        <p>© <?= date('Y') ?> <?= e(setting('company_name')) ?>. <?= e(t('footer.rights')) ?></p>
        <p class="footer__bottom-links">
            <a href="<?= url('/sitemap.xml') ?>">sitemap.xml</a>
            <a href="<?= url('/robots.txt') ?>">robots.txt</a>
            <a href="<?= url('/llms.txt') ?>">llms.txt</a>
            <span class="mono">EN · DE · ES</span>
        </p>
    </div>
</footer>

<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
