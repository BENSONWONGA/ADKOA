<?php
/** @var array $faqs */
/** @var array $products */
/** @var array $regions */
?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e(t('nav.contact')) ?></span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span>RFQ · <?= e(Geo::regionName()) ?> desk</p>
                <h1 class="page-head__title"><?= e(t('contact.title')) ?></h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead"><?= e(t('contact.lead')) ?></p>
                <p class="mono muted">Reply within 2 working days · <?= e(Geo::currency()) ?> · <?= e(current_lang()) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="contact-layout">
            <div class="contact-form-wrap">
                <div class="contact-form-head">
                    <span class="mono">Step 1 / 2</span>
                    <h2 class="section__title section__title--sm"><?= e(t('form.legend')) ?></h2>
                    <p class="muted"><?= e(t('form.privacy')) ?></p>
                </div>
                <?= View::partial('partials/inquiry-form', [
                    'products'        => $products,
                    'selectedProduct' => null,
                ]) ?>
            </div>

            <aside class="contact-aside">
                <div class="contact-card contact-card--dark">
                    <span class="mono">Direct</span>
                    <a class="contact-card__mail" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
                    <div class="contact-card__rows">
                        <div><span>Phone</span><strong><?= e(setting('phone')) ?></strong></div>
                        <div><span>WhatsApp</span><strong><?= e(setting('whatsapp')) ?></strong></div>
                        <div><span>Hours</span><strong>Mon–Fri · 09:00–18:00 GMT+8</strong></div>
                    </div>
                </div>

                <div class="contact-card contact-card--map">
                    <div class="map">
                        <span class="map__pin" aria-hidden="true"></span>
                        <span class="map__label mono">Jinjiang · Fujian</span>
                    </div>
                    <div class="contact-card__rows">
                        <div><span>Factory</span><strong><?= e(setting('address')) ?><br><?= e(setting('city')) ?>, <?= e(setting('province')) ?>, China</strong></div>
                        <div><span>Coordinates</span><strong class="mono">24.78°N, 118.55°E</strong></div>
                        <div><span>Incoterms</span><strong><?= e(Geo::incoterm()) ?> · <?= e(Geo::leadTime()) ?></strong></div>
                    </div>
                </div>

                <div class="contact-card">
                    <span class="mono"><?= e(t('topbar.detected')) ?></span>
                    <p class="contact-card__detect">
                        <strong><?= e(Geo::regionName()) ?></strong>
                        <span>Detected country: <?= e(Geo::$detectedCountry) ?></span>
                        <span>Your inquiry is routed to this market desk in <?= e(Geo::currency()) ?>.</span>
                    </p>
                    <a class="link-arrow" href="<?= url('/region/US') ?>">Change market <span aria-hidden="true">→</span></a>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Markets</p>
                <h2 class="section__title"><?= e(t('contact.offices')) ?></h2>
            </div>
            <p class="section__lead">Local representatives work with the Jinjiang factory. Pricing, lead time and tax treatment are set per market.</p>
        </div>
        <div class="office-grid">
            <?php foreach ($regions as $region): ?>
                <div class="office<?= $region['code'] === (Geo::$region['code'] ?? '') ? ' is-active' : '' ?>">
                    <div class="office__head">
                        <span class="mono"><?= e($region['code']) ?></span>
                        <span class="office__currency"><?= e($region['currency']) ?></span>
                    </div>
                    <h3><?= e($region['name']) ?></h3>
                    <p><?= e($region['office']) ?></p>
                    <dl>
                        <div><dt>Lead time</dt><dd><?= e($region['lead_time']) ?></dd></div>
                        <div><dt>Incoterm</dt><dd><?= e($region['incoterm']) ?></dd></div>
                        <div><dt>Tax</dt><dd><?= e(excerpt_text($region['tax_note'], 70)) ?></dd></div>
                    </dl>
                    <a class="link-arrow" href="<?= url('/region/' . $region['code']) ?>"><?= e(t('topbar.ship_to')) ?> <?= e($region['name']) ?> <span aria-hidden="true">→</span></a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="container container--narrow">
        <div class="section__head section__head--center">
            <div>
                <p class="eyebrow eyebrow--center"><span class="dot"></span>FAQ</p>
                <h2 class="section__title"><?= e(t('contact.faq')) ?></h2>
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
