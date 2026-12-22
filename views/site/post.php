<?php
/** @var array $post */
/** @var array $more */
?>
<article class="article">
    <header class="article__head">
        <div class="container container--narrow">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
                <a href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a><span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($post['category']) ?></span>
            </nav>
            <div class="article__meta mono">
                <span class="pill pill--accent"><?= e($post['category']) ?></span>
                <span><?= e(format_date($post['published_at'])) ?></span>
                <span><?= (int) $post['read_minutes'] ?> min read</span>
                <span><?= e($post['author']) ?></span>
            </div>
            <h1 class="article__title"><?= e($post['title']) ?></h1>
            <p class="article__excerpt"><?= e($post['excerpt']) ?></p>
        </div>
    </header>

    <div class="container">
        <figure class="article__cover">
            <img src="<?= e($post['cover']) ?>" alt="<?= e($post['title']) ?>" width="1400" height="933">
        </figure>
    </div>

    <div class="container">
        <div class="article__layout">
            <div class="article__body prose">
                <?= $post['content'] ?>
            </div>

            <aside class="article__aside">
                <div class="aside-card">
                    <span class="mono"><?= e(t('product.ai_read')) ?></span>
                    <p><?= e(excerpt_text($post['excerpt'], 200)) ?></p>
                    <a class="link-arrow" href="<?= url('/llms.txt') ?>">llms.txt <span aria-hidden="true">→</span></a>
                </div>
                <div class="aside-card aside-card--dark">
                    <span class="mono">Next step</span>
                    <h2><?= e(t('home.cta.title')) ?></h2>
                    <a class="btn btn--accent btn--sm" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?></a>
                </div>
                <div class="aside-card">
                    <span class="mono"><?= e(t('footer.sitemap')) ?></span>
                    <p class="muted">This article is included in the XML sitemap with hreflang alternates and Article structured data.</p>
                    <a class="link-arrow" href="<?= url('/sitemap.xml') ?>">/sitemap.xml <span aria-hidden="true">→</span></a>
                </div>
            </aside>
        </div>
    </div>
</article>

<?php if ($more): ?>
<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('nav.news')) ?></p>
                <h2 class="section__title">Continue reading</h2>
            </div>
            <a class="link-arrow" href="<?= url('/news') ?>"><?= e(t('cta.view_all')) ?> <span aria-hidden="true">→</span></a>
        </div>
        <div class="post-grid post-grid--two">
            <?php foreach ($more as $item): ?>
                <article class="post-card">
                    <a class="post-card__media" href="<?= url('/news/' . $item['slug']) ?>">
                        <img src="<?= e($item['cover']) ?>" alt="<?= e($item['title']) ?>" loading="lazy" width="1400" height="933">
                    </a>
                    <div class="post-card__body">
                        <div class="post-card__meta mono">
                            <span><?= e($item['category']) ?></span>
                            <span><?= e(format_date($item['published_at'])) ?></span>
                        </div>
                        <h3><a href="<?= url('/news/' . $item['slug']) ?>"><?= e($item['title']) ?></a></h3>
                        <p><?= e(excerpt_text($item['excerpt'], 130)) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
