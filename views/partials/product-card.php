<?php
/** @var array $product */
$productUrl = url('/products/' . $product['slug']);
?>
<article class="product-card">
    <a class="product-card__media" href="<?= $productUrl ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e($product['image']) ?>" alt="<?= e($product['name'] . ' — ' . $product['tagline']) ?>" loading="lazy" width="1000" height="1250">
        <span class="product-card__sku mono"><?= e($product['sku']) ?></span>
        <span class="product-card__cat"><?= e($product['category_name'] ?? '') ?></span>
    </a>
    <div class="product-card__body">
        <h3><a href="<?= $productUrl ?>"><?= e($product['name']) ?></a></h3>
        <p class="product-card__tagline"><?= e($product['tagline']) ?></p>
        <div class="product-card__meta">
            <span class="product-card__price">
                <span class="muted"><?= e(t('common.from')) ?></span> <?= money((float) $product['price_min']) ?>
            </span>
            <span class="product-card__moq">MOQ <?= (int) $product['moq'] ?></span>
        </div>
    </div>
</article>
