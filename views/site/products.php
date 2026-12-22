<?php
/** @var array $products */
/** @var array|null $category */
/** @var string $q */
/** @var string $sort */
$basePath = $category ? url('/collections/' . $category['slug']) : url('/products');
?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a>
            <span aria-hidden="true">/</span>
            <?php if ($category): ?>
                <a href="<?= url('/products') ?>"><?= e(t('nav.products')) ?></a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($category['name']) ?></span>
            <?php else: ?>
                <span aria-current="page"><?= e(t('nav.products')) ?></span>
            <?php endif; ?>
        </nav>

        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e($category ? $category['tagline'] : t('home.categories.eyebrow')) ?></p>
                <h1 class="page-head__title"><?= e($category ? $category['name'] : t('products.title')) ?></h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead"><?= e($category ? $category['description'] : t('products.lead')) ?></p>
                <p class="mono muted"><?= count($products) ?> <?= e(t('products.results')) ?> · FOB <?= e(Geo::currency()) ?> shown from USD</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="filterbar">
            <div class="chips">
                <a class="chip<?= $category ? '' : ' is-active' ?>" href="<?= url('/products') ?>"><?= e(t('products.all')) ?></a>
                <?php foreach (($categories ?? []) as $cat): ?>
                    <a class="chip<?= $category && $category['id'] === $cat['id'] ? ' is-active' : '' ?>" href="<?= url('/collections/' . $cat['slug']) ?>"><?= e($cat['name']) ?></a>
                <?php endforeach; ?>
            </div>

            <form class="filterbar__tools" action="<?= $basePath ?>" method="get">
                <label class="searchfield">
                    <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l4 4" stroke="currentColor" stroke-width="1.5"/></svg>
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('products.search')) ?>" aria-label="<?= e(t('nav.search')) ?>">
                </label>
                <label class="selectfield">
                    <span class="sr-only">Sort</span>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>><?= e(t('products.sort_new')) ?></option>
                        <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>><?= e(t('products.sort_price_asc')) ?></option>
                        <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>><?= e(t('products.sort_price_desc')) ?></option>
                        <option value="moq"<?= $sort === 'moq' ? ' selected' : '' ?>><?= e(t('products.sort_moq')) ?></option>
                    </select>
                </label>
                <button class="btn btn--primary btn--sm" type="submit"><?= e(t('nav.search')) ?></button>
            </form>
        </div>

        <?php if (!$products): ?>
            <div class="empty-state">
                <p><?= e(t('products.empty')) ?></p>
                <a class="btn btn--ghost" href="<?= url('/products') ?>"><?= e(t('products.all')) ?></a>
            </div>
        <?php else: ?>
            <div class="product-grid product-grid--catalog">
                <?php foreach ($products as $product): ?>
                    <?= View::partial('partials/product-card', ['product' => $product]) ?>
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
