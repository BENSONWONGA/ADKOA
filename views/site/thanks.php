<?php ?>
<section class="status-page">
    <div class="container container--narrow">
        <div class="status-card">
            <span class="status-card__icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="44" height="44"><circle cx="24" cy="24" r="22" fill="none" stroke="currentColor" stroke-width="2"/><path d="M14 25l7 7 13-15" fill="none" stroke="currentColor" stroke-width="3"/></svg>
            </span>
            <p class="eyebrow eyebrow--center"><span class="dot"></span>RFQ received</p>
            <h1><?= e(t('form.success_title')) ?></h1>
            <p class="status-card__lead"><?= e(t('form.success_lead')) ?></p>

            <ol class="status-steps">
                <li><span class="mono">01</span><div><strong>Review</strong><p>We check the style, quantity and market against current capacity.</p></div></li>
                <li><span class="mono">02</span><div><strong>Costed reply</strong><p>FOB or landed price, material options and a realistic timeline.</p></div></li>
                <li><span class="mono">03</span><div><strong>Sampling</strong><p>If it fits, we book a sample slot — 7–12 days from artwork approval.</p></div></li>
            </ol>

            <div class="status-card__actions">
                <a class="btn btn--primary" href="<?= url('/products') ?>"><?= e(t('cta.view_products')) ?></a>
                <a class="btn btn--ghost" href="<?= url('/news') ?>"><?= e(t('nav.news')) ?></a>
            </div>
            <p class="status-card__note mono">Market: <?= e(Geo::regionName()) ?> · <?= e(Geo::currency()) ?> · <?= e(current_lang()) ?></p>
        </div>
    </div>
</section>
