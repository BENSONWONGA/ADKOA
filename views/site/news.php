<?php
/** @var array $posts */
$lead = $posts[0] ?? null;
$rest = array_slice($posts, 1);
?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e(t('nav.news')) ?></span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span>Editorial</p>
                <h1 class="page-head__title"><?= e(t('news.title')) ?></h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead"><?= e(t('news.lead')) ?></p>
                <p class="mono muted"><?= count($posts) ?> articles · updated <?= e(format_date($lead['published_at'] ?? null)) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <?php if (!$posts): ?>
            <div class="empty-state"><p><?= e(t('news.empty')) ?></p></div>
        <?php else: ?>
            <article class="post-feature">
                <a class="post-feature__media" href="<?= url('/news/' . $lead['slug']) ?>">
                    <img src="<?= e($lead['cover']) ?>" alt="<?= e($lead['title']) ?>" width="1400" height="933">
                </a>
                <div class="post-feature__body">
                    <div class="post-feature__meta mono">
                        <span class="pill pill--accent"><?= e($lead['category']) ?></span>
                        <span><?= e(format_date($lead['published_at'])) ?></span>
                        <span><?= (int) $lead['read_minutes'] ?> min read</span>
                    </div>
                    <h2><a href="<?= url('/news/' . $lead['slug']) ?>"><?= e($lead['title']) ?></a></h2>
                    <p><?= e(excerpt_text($lead['excerpt'], 220)) ?></p>
                    <a class="link-arrow" href="<?= url('/news/' . $lead['slug']) ?>"><?= e(t('cta.read')) ?> <span aria-hidden="true">→</span></a>
                </div>
            </article>

            <div class="post-grid">
                <?php foreach ($rest as $post): ?>
                    <article class="post-card">
                        <a class="post-card__media" href="<?= url('/news/' . $post['slug']) ?>">
                            <img src="<?= e($post['cover']) ?>" alt="<?= e($post['title']) ?>" loading="lazy" width="1400" height="933">
                        </a>
                        <div class="post-card__body">
                            <div class="post-card__meta mono">
                                <span><?= e($post['category']) ?></span>
                                <span><?= e(format_date($post['published_at'])) ?></span>
                            </div>
                            <h3><a href="<?= url('/news/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                            <p><?= e(excerpt_text($post['excerpt'], 150)) ?></p>
                            <span class="post-card__read mono"><?= (int) $post['read_minutes'] ?> min read</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="cta cta--slim">
    <div class="container">
        <div class="cta__inner">
            <div class="cta__copy">
                <h2><?= e(t('home.cta.title')) ?></h2>
            </div>
            <div class="cta__action">
                <a class="btn btn--accent" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
            </div>
        </div>
    </div>
</section>
