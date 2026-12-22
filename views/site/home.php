<?php
/** @var array $categories */
/** @var array $featured */
/** @var array $posts */
/** @var array $faqs */
/** @var array $stats */
?>
<section class="hero">
    <div class="hero__inner">
        <div class="hero__copy">
            <p class="eyebrow"><span class="dot"></span><?= e(t('hero.eyebrow')) ?></p>
            <h1 class="hero__title"><?= e(t('hero.title')) ?></h1>
            <p class="hero__lead"><?= e(t('hero.lead')) ?></p>
            <div class="hero__actions">
                <a class="btn btn--primary" href="<?= url('/contact') ?>"><?= e(t('hero.primary')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
                <a class="btn btn--ghost" href="<?= url('/products') ?>"><?= e(t('hero.secondary')) ?></a>
            </div>
            <ul class="hero__badges">
                <li><?= e(t('hero.badge1')) ?></li>
                <li><?= e(t('hero.badge2')) ?></li>
                <li><?= e(t('hero.badge3')) ?></li>
            </ul>
        </div>

        <div class="hero__media">
            <figure class="hero__figure">
                <img src="/assets/img/hero.jpg" alt="BENSON footwear development styles — leather court sneaker and olive hiking boot in a Jinjiang factory studio" width="1200" height="2017" fetchpriority="high">
            </figure>
            <div class="hero__card">
                <span class="label"><?= e(t('product.lead_label')) ?></span>
                <strong><?= e(Geo::leadTime()) ?></strong>
                <span class="sub"><?= e(Geo::incoterm()) ?> · <?= e(Geo::regionName()) ?></span>
            </div>
            <div class="hero__stamp">
                <span class="hero__stamp-num">45</span>
                <span class="hero__stamp-label">days<br>tech pack → bulk</span>
            </div>
        </div>
    </div>

    <div class="hero__foot">
        <?php foreach ($stats as $stat): ?>
            <div class="hero__foot-item">
                <strong><?= e($stat['value']) ?></strong>
                <span><?= e($stat['label']) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="hero__foot-market">
            <span class="mono"><?= e(t('geo.market_note')) ?> <?= e(Geo::regionName()) ?></span>
            <span class="muted"><?= e(Geo::taxNote()) ?></span>
        </div>
    </div>
</section>

<div class="trust">
    <div class="trust__inner">
        <span class="trust__label">Audited &amp; certified</span>
        <div class="trust__items">
            <span>BSCI</span>
            <span>ISO 9001</span>
            <span>GRS</span>
            <span>Sedex</span>
            <span>REACH</span>
            <span>EN ISO 20345</span>
            <span>EN 71-3</span>
        </div>
    </div>
</div>

<section class="section section--tight">
    <div class="container">
        <?= ai_summary([
            'MOQ'               => setting('moq', '300 pairs per style'),
            'Sampling'          => setting('sample_time', '7–12 days'),
            'Production'        => setting('production_time', '30–45 days'),
            'Certifications'    => setting('certifications', 'BSCI, ISO 9001, GRS, Sedex'),
            'Export markets'    => setting('markets', 'Germany, United States, United Kingdom'),
        ]) ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('home.categories.eyebrow')) ?></p>
                <h2 class="section__title"><?= e(t('home.categories.title')) ?></h2>
            </div>
            <p class="section__lead"><?= e(t('home.categories.lead')) ?></p>
        </div>

        <div class="cat-grid">
            <?php foreach ($categories as $i => $cat): ?>
                <a class="cat-card" href="<?= url('/collections/' . $cat['slug']) ?>">
                    <div class="cat-card__media">
                        <img src="<?= e($cat['image']) ?>" alt="<?= e($cat['name']) ?> manufactured by BENSON" loading="lazy" width="1000" height="1250">
                    </div>
                    <div class="cat-card__body">
                        <span class="cat-card__index mono">0<?= $i + 1 ?></span>
                        <h3><?= e($cat['name']) ?></h3>
                        <p><?= e($cat['tagline']) ?></p>
                        <span class="cat-card__count"><?= (int) $cat['product_count'] ?> styles <span aria-hidden="true">→</span></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('home.featured.eyebrow')) ?></p>
                <h2 class="section__title"><?= e(t('home.featured.title')) ?></h2>
            </div>
            <div class="section__head-side">
                <p class="section__lead"><?= e(t('home.featured.lead')) ?></p>
                <a class="link-arrow" href="<?= url('/products') ?>"><?= e(t('cta.view_all')) ?> <span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?= View::partial('partials/product-card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--dark">
    <div class="container">
        <div class="split">
            <div class="split__copy">
                <p class="eyebrow eyebrow--light"><span class="dot"></span><?= e(t('home.capability.eyebrow')) ?></p>
                <h2 class="section__title"><?= e(t('home.capability.title')) ?></h2>
                <p class="section__lead"><?= e(t('home.capability.lead')) ?></p>

                <ol class="cap-list">
                    <li>
                        <span class="cap-list__num mono">01</span>
                        <div>
                            <h3>Tooling in-house</h3>
                            <p>Existing lasts and outsole moulds cover 60% of requests. A new mould is cut, tested and sampled in 15–20 days on site.</p>
                        </div>
                    </li>
                    <li>
                        <span class="cap-list__num mono">02</span>
                        <div>
                            <h3>Material library</h3>
                            <p>1,400+ materials sourced and tested, with 300 held in stock so sampling does not wait on a mill minimum.</p>
                        </div>
                    </li>
                    <li>
                        <span class="cap-list__num mono">03</span>
                        <div>
                            <h3>Compliance file</h3>
                            <p>REACH declarations, EN ISO 20345 certificates, EN 71-3 reports and GRS transaction certificates issued per shipment.</p>
                        </div>
                    </li>
                    <li>
                        <span class="cap-list__num mono">04</span>
                        <div>
                            <h3>Low-MOQ pilot runs</h3>
                            <p>Test a colourway at 300 pairs before committing to a full seasonal buy. Pilot pairs are produced on the same lines as bulk.</p>
                        </div>
                    </li>
                </ol>
                <a class="btn btn--light" href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
            </div>

            <div class="split__media">
                <figure>
                    <img src="/assets/img/factory.jpg" alt="BENSON factory floor with eight production lines and in-house testing laboratory" loading="lazy" width="1400" height="1050">
                </figure>
                <div class="split__metrics">
                    <div><strong>12,000</strong><span>m² floor area</span></div>
                    <div><strong>320</strong><span>people on site</span></div>
                    <div><strong>8</strong><span>production lines</span></div>
                    <div><strong>1.2M</strong><span>pairs per year</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('home.process.eyebrow')) ?></p>
                <h2 class="section__title"><?= e(t('home.process.title')) ?></h2>
            </div>
            <p class="section__lead"><?= e(t('home.process.lead')) ?></p>
        </div>

        <ol class="process">
            <li class="process__step">
                <span class="process__day mono">Day 0</span>
                <h3>Tech pack review</h3>
                <p>Last, grading, materials and hardware checked. Gaps quoted before sampling starts.</p>
            </li>
            <li class="process__step">
                <span class="process__day mono">Day 1–12</span>
                <h3>Prototype</h3>
                <p>Pattern made, materials pulled, first pair built and measured against your spec.</p>
            </li>
            <li class="process__step">
                <span class="process__day mono">Day 13–26</span>
                <h3>Fit &amp; wear test</h3>
                <p>Your comments logged, pattern revised, confirmation sample produced.</p>
            </li>
            <li class="process__step">
                <span class="process__day mono">Day 27–32</span>
                <h3>Approval</h3>
                <p>Sizes, labels and packaging signed off; production slot reserved.</p>
            </li>
            <li class="process__step">
                <span class="process__day mono">Day 33–45</span>
                <h3>Bulk &amp; QC</h3>
                <p>Inline and final inspection, AQL 2.5, then booking on your forwarder.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="split split--reverse">
            <div class="split__media">
                <figure>
                    <img src="/assets/img/sustainability.jpg" alt="Recycled knit sneaker upper with GRS certified yarn spools" loading="lazy" width="1400" height="1050">
                </figure>
            </div>
            <div class="split__copy">
                <p class="eyebrow"><span class="dot"></span><?= e(t('nav.sustainability')) ?></p>
                <h2 class="section__title"><?= e(t('home.eco.title')) ?></h2>
                <p class="section__lead"><?= e(t('home.eco.lead')) ?></p>
                <dl class="stats-inline">
                    <div><dt>8</dt><dd>post-consumer bottles per pair</dd></div>
                    <div><dt>38%</dt><dd>less water with dope dyeing</dd></div>
                    <div><dt>22%</dt><dd>less cutting waste on knit uppers</dd></div>
                </dl>
                <a class="btn btn--ghost" href="<?= url('/sustainability') ?>"><?= e(t('cta.more')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Compliance</p>
                <h2 class="section__title"><?= e(t('home.certs.title')) ?></h2>
            </div>
            <p class="section__lead"><?= e(t('home.certs.lead')) ?></p>
        </div>
        <div class="cert-grid">
            <div class="cert">
                <span class="cert__badge">BSCI</span>
                <h3>Social audit</h3>
                <p>Latest audit: 2026, rating A. Report available under NDA.</p>
            </div>
            <div class="cert">
                <span class="cert__badge">ISO 9001</span>
                <h3>Quality system</h3>
                <p>Certified since 2014, recertified 2025. Scope covers design and production.</p>
            </div>
            <div class="cert">
                <span class="cert__badge">GRS</span>
                <h3>Recycled content</h3>
                <p>Scope certificate for rPET uppers; transaction certificates issued per shipment.</p>
            </div>
            <div class="cert">
                <span class="cert__badge">Sedex</span>
                <h3>Ethical trade</h3>
                <p>SMETA 4-pillar audit, member since 2018. Buyer access on request.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Buyer feedback</p>
                <h2 class="section__title">What sourcing teams say.</h2>
            </div>
        </div>
        <div class="quote-grid">
            <figure class="quote">
                <blockquote>“The compliance file arrived before our first bulk order. That alone removed three weeks from our retail onboarding.”</blockquote>
                <figcaption><strong>Sourcing director</strong><span>Outdoor brand, Germany</span></figcaption>
            </figure>
            <figure class="quote">
                <blockquote>“We tested one colourway at 300 pairs. The pilot ran on the same line as bulk, so the second order needed no re-approval.”</blockquote>
                <figcaption><strong>Founder</strong><span>DTC sneaker label, United States</span></figcaption>
            </figure>
            <figure class="quote">
                <blockquote>“Sampling comments were answered with photos and measurements, not just ‘ok’. It made our fit approvals much faster.”</blockquote>
                <figcaption><strong>Product manager</strong><span>Footwear wholesaler, Spain</span></figcaption>
            </figure>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span><?= e(t('home.news.eyebrow')) ?></p>
                <h2 class="section__title"><?= e(t('home.news.title')) ?></h2>
            </div>
            <div class="section__head-side">
                <p class="section__lead"><?= e(t('home.news.lead')) ?></p>
                <a class="link-arrow" href="<?= url('/news') ?>"><?= e(t('cta.view_all')) ?> <span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="post-grid">
            <?php foreach ($posts as $post): ?>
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
                        <p><?= e(excerpt_text($post['excerpt'], 130)) ?></p>
                        <span class="post-card__read mono"><?= (int) $post['read_minutes'] ?> min read</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="container container--narrow">
        <div class="section__head section__head--center">
            <div>
                <p class="eyebrow eyebrow--center"><span class="dot"></span>FAQ</p>
                <h2 class="section__title"><?= e(t('home.faq.title')) ?></h2>
                <p class="section__lead"><?= e(t('home.faq.lead')) ?></p>
            </div>
        </div>
        <div class="faq">
            <?php foreach ($faqs as $i => $faq): ?>
                <details class="faq__item"<?= $i === 0 ? ' open' : '' ?>>
                    <summary>
                        <span><?= e($faq['question']) ?></span>
                        <span class="faq__icon" aria-hidden="true"></span>
                    </summary>
                    <div class="faq__answer"><p><?= e($faq['answer']) ?></p></div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container">
        <div class="cta__inner">
            <div class="cta__copy">
                <p class="eyebrow eyebrow--light"><span class="dot"></span><?= e(t('home.cta.eyebrow')) ?></p>
                <h2><?= e(t('home.cta.title')) ?></h2>
                <p><?= e(t('home.cta.lead')) ?></p>
                <ul class="cta__points">
                    <li><?= e(t('home.cta.point1')) ?></li>
                    <li><?= e(t('home.cta.point2')) ?></li>
                    <li><?= e(t('home.cta.point3')) ?></li>
                </ul>
            </div>
            <div class="cta__action">
                <a class="btn btn--accent" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
                <a class="cta__mail" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
                <p class="mono"><?= e(setting('phone')) ?></p>
            </div>
        </div>
    </div>
</section>
