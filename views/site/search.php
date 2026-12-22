<?php
/** @var string $q */
/** @var array $products */
/** @var array $posts */
?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e(t('nav.search')) ?></span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('nav.search')) ?></p>
                <h1 class="page-head__title"><?= $q !== '' ? '“' . e($q) . '”' : e(t('nav.search')) ?></h1>
            </div>
            <div class="page-head__aside">
                <form class="searchform" action="<?= url('/search') ?>" method="get">
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('products.search')) ?>" aria-label="<?= e(t('nav.search')) ?>">
                    <button class="btn btn--primary btn--sm" type="submit"><?= e(t('nav.search')) ?></button>
                </form>
                <p class="mono muted"><?= count($products) ?> products · <?= count($posts) ?> articles</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <?php if ($q === ''): ?>
            <div class="empty-state"><p><?= e(t('products.search')) ?></p></div>
        <?php elseif (!$products && !$posts): ?>
            <div class="empty-state">
                <p><?= e(t('products.empty')) ?></p>
                <a class="btn btn--ghost" href="<?= url('/products') ?>"><?= e(t('cta.view_products')) ?></a>
            </div>
        <?php else: ?>
            <?php if ($products): ?>
                <h2 class="section__title section__title--sm"><?= e(t('nav.products')) ?></h2>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <?= View::partial('partials/product-card', ['product' => $product]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($posts): ?>
                <h2 class="section__title section__title--sm search-results__sub"><?= e(t('nav.news')) ?></h2>
                <div class="post-grid">
                    <?php foreach ($posts as $post): ?>
                        <article class="post-card">
                            <a class="post-card__media" href="<?= url('/news/' . $post['slug']) ?>">
                                <img src="<?= e($post['cover']) ?>" alt="<?= e($post['title']) ?>" loading="lazy" width="1400" height="933">
                            </a>
                            <div class="post-card__body">
                                <div class="post-card__meta mono"><span><?= e($post['category']) ?></span><span><?= e(format_date($post['published_at'])) ?></span></div>
                                <h3><a href="<?= url('/news/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                                <p><?= e(excerpt_text($post['excerpt'], 130)) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
