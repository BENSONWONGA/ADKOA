<?php /** @var array $categories */ ?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e(t('nav.about')) ?></span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span>Company · since <?= e(setting('founded')) ?></p>
                <h1 class="page-head__title">A footwear factory built for repeat production.</h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead">BENSON started as a stitching workshop in Chendai and now runs eight lines in a 12,000 m² plant. We do not chase one-off orders: our model depends on brands coming back for the next season.</p>
                <p class="mono muted">Jinjiang, Fujian, China · 24.78°N, 118.55°E</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="split split--reverse">
            <div class="split__media">
                <figure>
                    <img src="/assets/img/about.jpg" alt="BENSON footwear factory building in Jinjiang, Fujian" width="1400" height="1050">
                </figure>
            </div>
            <div class="split__copy">
                <p class="eyebrow"><span class="dot"></span>Background</p>
                <h2 class="section__title">17 years in one trade: building shoes for other people's brands.</h2>
                <div class="prose prose--tight">
                    <p>We began in 2009 with 40 stitchers and one customer from the Netherlands. That customer is still with us. The plant grew because the work repeated: same last, new upper, next season.</p>
                    <p>Today 320 people work across cutting, stitching, lasting, injection and packing. We keep pattern making and mould maintenance in-house so a change to a collar height or a logo does not wait on an outside tool shop.</p>
                </div>
                <a class="btn btn--ghost" href="<?= url('/factory') ?>"><?= e(t('nav.factory')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
            </div>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Timeline</p>
                <h2 class="section__title">Growth, in order.</h2>
            </div>
        </div>
        <ol class="timeline">
            <li>
                <span class="timeline__year mono">2009</span>
                <div><h3>Stitching workshop</h3><p>40 employees, one line, first EU customer from the Netherlands.</p></div>
            </li>
            <li>
                <span class="timeline__year mono">2014</span>
                <div><h3>ISO 9001 certified</h3><p>Quality management system introduced; in-house pattern room opened.</p></div>
            </li>
            <li>
                <span class="timeline__year mono">2018</span>
                <div><h3>Sedex &amp; BSCI</h3><p>Social audits completed; second factory building added for injection lines.</p></div>
            </li>
            <li>
                <span class="timeline__year mono">2022</span>
                <div><h3>GRS recycled line</h3><p>Recycled knit uppers and bio-based midsoles added; GRS scope certificate obtained.</p></div>
            </li>
            <li>
                <span class="timeline__year mono">2026</span>
                <div><h3>8 lines, 1.2M pairs</h3><p>In-house lab expanded for waterproofing, slip and flex testing.</p></div>
            </li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="stat-grid">
            <div><strong><?= e(setting('employees')) ?></strong><span>People on site</span></div>
            <div><strong>12,000</strong><span>m² production area</span></div>
            <div><strong>8</strong><span>Production lines</span></div>
            <div><strong><?= e(setting('capacity')) ?></strong><span>Annual capacity</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>How we work</p>
                <h2 class="section__title">Three commitments we can be measured on.</h2>
            </div>
        </div>
        <div class="value-grid">
            <div class="value-card">
                <span class="mono">01</span>
                <h3>Dates are quoted from capacity, not optimism.</h3>
                <p>Before we confirm a lead time, the line slot and material booking are already reserved. If a mould is not ready, we say so before the PO.</p>
            </div>
            <div class="value-card">
                <span class="mono">02</span>
                <h3>Claims come with documents.</h3>
                <p>Recycled content, waterproofing and safety ratings are backed by certificates from named labs, not internal adjectives.</p>
            </div>
            <div class="value-card">
                <span class="mono">03</span>
                <h3>The team that quotes is the team that ships.</h3>
                <p>Sales engineers sit beside production planners. The person who answers your sampling comment also signs the final inspection.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--dark">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow eyebrow--light"><span class="dot"></span>Certifications</p>
                <h2 class="section__title">Forwardable to your compliance team.</h2>
            </div>
            <p class="section__lead"><?= e(setting('certifications')) ?>. Audit reports and scope certificates are shared under NDA.</p>
        </div>
        <div class="cert-grid cert-grid--dark">
            <div class="cert"><span class="cert__badge">BSCI</span><h3>Social compliance</h3><p>Audit 2026, rating A.</p></div>
            <div class="cert"><span class="cert__badge">ISO 9001</span><h3>Quality management</h3><p>Certified since 2014.</p></div>
            <div class="cert"><span class="cert__badge">GRS</span><h3>Recycled content</h3><p>Scope + transaction certificates.</p></div>
            <div class="cert"><span class="cert__badge">Sedex</span><h3>Ethical trade</h3><p>SMETA 4-pillar member.</p></div>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container">
        <div class="cta__inner">
            <div class="cta__copy">
                <p class="eyebrow eyebrow--light"><span class="dot"></span>Next step</p>
                <h2><?= e(t('home.cta.title')) ?></h2>
                <p><?= e(t('home.cta.lead')) ?></p>
            </div>
            <div class="cta__action">
                <a class="btn btn--accent" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
                <a class="cta__mail" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
            </div>
        </div>
    </div>
</section>
