<?php ?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page"><?= e(t('nav.sustainability')) ?></span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span>Materials</p>
                <h1 class="page-head__title">Recycled content, with the certificates to prove it.</h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead">Our recycled programme is built around one rule: no claim without a document. If we cannot trace it, we do not print it on the box.</p>
                <p class="mono muted">GRS scope certificate · transaction certificates per shipment</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <figure class="wide-figure">
            <img src="/assets/img/sustainability.jpg" alt="GRS certified recycled knit sneaker upper with recycled PET yarn" width="1400" height="1050">
            <figcaption class="mono">Loop Recycled Runner / GRS rPET upper / 8 bottles per pair</figcaption>
        </figure>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="stat-grid stat-grid--accent">
            <div><strong>8</strong><span>Post-consumer bottles per pair</span></div>
            <div><strong>38%</strong><span>Less water with dope dyeing</span></div>
            <div><strong>22%</strong><span>Less cutting waste on knit uppers</span></div>
            <div><strong>25%</strong><span>Bio-based content in midsoles</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Material library</p>
                <h2 class="section__title">What we can specify today.</h2>
            </div>
            <p class="section__lead">Each option below is in production, not in a concept deck. Documentation is listed next to it.</p>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Material</th><th>Recycled / bio content</th><th>Used in</th><th>Documentation</th></tr>
                </thead>
                <tbody>
                    <tr><td>rPET knit upper</td><td>100% post-consumer PET yarn</td><td>Loop Runner, Aero Knit</td><td>GRS scope + transaction certificate</td></tr>
                    <tr><td>Recycled mesh lining</td><td>85% rPET</td><td>Sneakers, kids</td><td>GRS transaction certificate</td></tr>
                    <tr><td>Bio-based EVA midsole</td><td>25% sugarcane EVA</td><td>Running, kids</td><td>Supplier declaration + composition sheet</td></tr>
                    <tr><td>Recycled rubber outsole</td><td>15% post-industrial rubber</td><td>Loop Runner</td><td>Supplier declaration</td></tr>
                    <tr><td>Dope-dyed lining</td><td>— (water saving)</td><td>All knit styles</td><td>Process statement from mill</td></tr>
                    <tr><td>Recycled shoebox</td><td>90% recycled board</td><td>All styles</td><td>FSC / recycled content certificate</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="split">
            <div class="split__copy">
                <p class="eyebrow"><span class="dot"></span>Honesty</p>
                <h2 class="section__title">What we cannot claim yet.</h2>
                <div class="prose prose--tight">
                    <p>A shoe is a assembly of many components, and recycled content is rarely 100%. We publish the limits so your marketing team does not overstate the claim.</p>
                    <ul>
                        <li>The midsole is bio-based, not recycled.</li>
                        <li>The outsole carries 15% recycled rubber, not 50%.</li>
                        <li>Adhesives are water-based but not bio-based.</li>
                        <li>Carbon footprint figures are indicative cradle-to-gate estimates, not verified LCAs.</li>
                    </ul>
                    <p>If your retail customer requires a verified LCA, we can commission one with a third-party consultant and share the cost.</p>
                </div>
            </div>
            <div class="split__media split__media--card">
                <div class="claim-card">
                    <span class="mono">Claim checklist</span>
                    <h3>Before you publish “recycled”</h3>
                    <ol>
                        <li>Do you hold a transaction certificate for this shipment?</li>
                        <li>Does the certificate quantity cover the units you are claiming?</li>
                        <li>Is the claim scoped to the upper, or the whole shoe?</li>
                        <li>Does the packaging claim have its own certificate?</li>
                    </ol>
                    <a class="link-arrow" href="<?= url('/news/grs-recycled-uppers-at-scale') ?>">Read the GRS line update <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow"><span class="dot"></span>Roadmap</p>
                <h2 class="section__title">Next three years, stated plainly.</h2>
            </div>
        </div>
        <ol class="timeline">
            <li><span class="timeline__year mono">2026</span><div><h3>Digital product passport data set</h3><p>Material composition, repairability and care data exported per style as JSON/CSV.</p></div></li>
            <li><span class="timeline__year mono">2027</span><div><h3>Water-based adhesive conversion</h3><p>Replace solvent adhesives on all sneaker lines; target 90% conversion.</p></div></li>
            <li><span class="timeline__year mono">2028</span><div><h3>Verified LCA per core style</h3><p>Commission third-party cradle-to-gate LCAs for the six best-selling platforms.</p></div></li>
        </ol>
    </div>
</section>

<section class="cta">
    <div class="container">
        <div class="cta__inner">
            <div class="cta__copy">
                <p class="eyebrow eyebrow--light"><span class="dot"></span>Next step</p>
                <h2>Need a material your compliance team will approve?</h2>
                <p>Send the target specification and the market. We will reply with the closest existing material and the documentation available for it.</p>
            </div>
            <div class="cta__action">
                <a class="btn btn--accent" href="<?= url('/contact') ?>"><?= e(t('cta.quote')) ?> <span class="btn__arrow" aria-hidden="true">→</span></a>
                <a class="cta__mail" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
            </div>
        </div>
    </div>
</section>
