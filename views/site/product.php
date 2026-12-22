<?php
/** @var array $product */
/** @var array $specs */
/** @var array $related */
/** @var array $faqs */
/** @var string $priceRange */
$gallery = json_decode((string) $product['gallery'], true) ?: [$product['image']];
?>
<section class="section section--tight pdp-top">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <a href="<?= url('/products') ?>"><?= e(t('nav.products')) ?></a><span aria-hidden="true">/</span>
            <a href="<?= url('/collections/' . $product['category_slug']) ?>"><?= e($product['category_name']) ?></a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e($product['name']) ?></span>
        </nav>

        <div class="pdp">
            <div class="pdp__media">
                <figure class="pdp__figure">
                    <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?> — <?= e($product['tagline']) ?> manufactured by BENSON" width="1000" height="1250">
                    <span class="pdp__sku mono"><?= e($product['sku']) ?></span>
                </figure>
                <div class="pdp__thumbs">
                    <?php foreach (array_slice($gallery, 0, 3) as $i => $image): ?>
                        <div class="pdp__thumb<?= $i === 0 ? ' is-active' : '' ?>">
                            <img src="<?= e($image) ?>" alt="<?= e($product['name']) ?> view <?= $i + 1 ?>" loading="lazy" width="200" height="250">
                        </div>
                    <?php endforeach; ?>
                    <div class="pdp__thumb pdp__thumb--note">
                        <span class="mono">Colour &amp;<br>material<br>options</span>
                    </div>
                </div>
            </div>

            <div class="pdp__info">
                <p class="eyebrow"><span class="dot"></span><?= e($product['category_name']) ?> · <?= e($product['sku']) ?></p>
                <h1 class="pdp__title"><?= e($product['name']) ?></h1>
                <p class="pdp__tagline"><?= e($product['tagline']) ?></p>
                <p class="pdp__summary"><?= e($product['summary']) ?></p>

                <dl class="pdp__facts">
                    <div>
                        <dt><?= e(t('product.fob_label')) ?></dt>
                        <dd><?= e($priceRange) ?><span class="muted"> / pair</span></dd>
                    </div>
                    <div>
                        <dt><?= e(t('product.moq_label')) ?></dt>
                        <dd><?= (int) $product['moq'] ?> pairs</dd>
                    </div>
                    <div>
                        <dt><?= e(t('product.lead_label')) ?></dt>
                        <dd><?= e($product['lead_time']) ?></dd>
                    </div>
                    <div>
                        <dt><?= e(t('topbar.incoterm')) ?></dt>
                        <dd><?= e(Geo::incoterm()) ?> · <?= e(Geo::regionName()) ?></dd>
                    </div>
                </dl>

                <div class="pdp__actions">
                    <a class="btn btn--primary" href="#inquiry"><?= e(t('cta.quote')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
                    <a class="btn btn--ghost" href="<?= url('/contact') ?>"><?= e(t('cta.contact')) ?></a>
                </div>

                <p class="pdp__note"><?= e(t('product.custom_note')) ?></p>

                <div class="pdp__chips">
                    <?php foreach (array_slice(explode(',', (string) setting('certifications')), 0, 4) as $cert): ?>
                        <span class="pill"><?= e(trim($cert)) ?></span>
                    <?php endforeach; ?>
                    <span class="pill pill--market"><?= e(Geo::leadTime()) ?> <?= e(Geo::incoterm()) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <?= ai_summary([
            'Style'          => $product['name'] . ' (' . $product['sku'] . ')',
            'Category'       => $product['category_name'],
            'MOQ'            => $product['moq'] . ' pairs per colour',
            'FOB range'      => $priceRange . ' USD',
            'Lead time'      => $product['lead_time'],
            'Certifications' => setting('certifications'),
        ], t('product.ai_read')) ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="pdp-detail">
            <div class="pdp-detail__main">
                <h2 class="section__title section__title--sm"><?= e(t('product.overview')) ?></h2>
                <div class="prose">
                    <?= $product['description'] ?>
                </div>
            </div>

            <aside class="pdp-detail__side">
                <h2 class="section__title section__title--sm"><?= e(t('product.specs')) ?></h2>
                <dl class="specs">
                    <?php foreach ($specs as $label => $value): ?>
                        <div class="specs__row">
                            <dt><?= e((string) $label) ?></dt>
                            <dd><?= e((string) $value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <div class="pdp-detail__market">
                    <span class="mono"><?= e(Geo::regionName()) ?> programme</span>
                    <p><?= e(Geo::taxNote()) ?></p>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="section section--paper" id="quote">
    <div class="container">
        <div class="inquiry-layout">
            <div class="inquiry-layout__copy">
                <p class="eyebrow"><span class="dot"></span>RFQ</p>
                <h2 class="section__title"><?= e(t('product.quote_title')) ?></h2>
                <p class="section__lead"><?= e(t('product.quote_lead')) ?></p>
                <div class="inquiry-layout__meta">
                    <div><span class="mono">Style</span><strong><?= e($product['name']) ?></strong></div>
                    <div><span class="mono">MOQ</span><strong><?= (int) $product['moq'] ?> pairs</strong></div>
                    <div><span class="mono">Lead time</span><strong><?= e($product['lead_time']) ?></strong></div>
                </div>
                <a class="link-arrow" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?> <span aria-hidden="true">→</span></a>
            </div>
            <div class="inquiry-layout__form">
                <?= View::partial('partials/inquiry-form', [
                    'selectedProduct' => $product,
                    'products'        => Db::all("SELECT id, name FROM products WHERE status = 'published' ORDER BY name"),
                ]) ?>
            </div>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="container container--narrow">
        <div class="section__head section__head--center">
            <div>
                <p class="eyebrow eyebrow--center"><span class="dot"></span>FAQ</p>
                <h2 class="section__title"><?= e(t('home.faq.title')) ?></h2>
            </div>
        </div>
        <div class="faq">
            <?php foreach ($faqs as $i => $faq): ?>
                <details class="faq__item"<?= $i === 0 ? ' open' : '' ?>>
                    <summary><span><?= e($faq['question']) ?></span><span class="faq__icon" aria-hidden="true"></span></summary>
                    <div class="faq__answer"><p><?= e($faq['answer']) ?></p></div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e($product['category_name']) ?></p>
                <h2 class="section__title"><?= e(t('product.related')) ?></h2>
            </div>
            <a class="link-arrow" href="<?= url('/products') ?>"><?= e(t('cta.view_all')) ?> <span aria-hidden="true">→</span></a>
        </div>
        <div class="product-grid">
            <?php foreach ($related as $item): ?>
                <?= View::partial('partials/product-card', ['product' => $item]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
