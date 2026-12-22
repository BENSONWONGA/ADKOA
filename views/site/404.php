<?php ?>
<section class="status-page">
    <div class="container container--narrow">
        <div class="status-card status-card--404">
            <p class="mono status-card__code">404</p>
            <h1>This page is not on the line sheet.</h1>
            <p class="status-card__lead">The link may be outdated, or the style has been renamed. Try the catalogue, or send us a note and we will point you to the right page.</p>
            <div class="status-card__actions">
                <a class="btn btn--primary" href="<?= url('/products') ?>"><?= e(t('cta.view_products')) ?></a>
                <a class="btn btn--ghost" href="<?= url('/contact') ?>"><?= e(t('nav.contact')) ?></a>
            </div>
            <nav class="status-card__links" aria-label="Popular pages">
                <a href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?></a>
                <a href="<?= url('/sustainability') ?>"><?= e(t('nav.sustainability')) ?></a>
                <a href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a>
                <a href="<?= url('/sitemap.xml') ?>">Sitemap</a>
            </nav>
        </div>
    </div>
</section>
