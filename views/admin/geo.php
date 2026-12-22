<?php
/** @var array $regions */
/** @var array $countryStats */
/** @var array $langStats */
/** @var array $currencyStats */
/** @var string $simCountry */
$current = Geo::$region;
?>
<section class="geo-hero">
    <div>
        <p class="mono">Geographic targeting</p>
        <h2>One catalogue, five market behaviours.</h2>
        <p>Country detection sets the default market, then currency, tax note, Incoterm, lead time and page language follow. Visitors can always override the market in the top bar.</p>
        <div class="geo-hero__chips">
            <span class="pill-mini">Detected: <?= e(Geo::$detectedCountry) ?></span>
            <span class="pill-mini">Current market: <?= e($current['name'] ?? '—') ?></span>
            <span class="pill-mini"><?= e(Geo::currency()) ?> · <?= e(Geo::incoterm()) ?></span>
            <?php if ($simCountry !== ''): ?>
                <span class="pill-mini pill-mini--accent">Simulating <?= e($simCountry) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <form class="geo-hero__sim" action="<?= url('/admin/geo/simulate') ?>" method="post">
        <?= csrf_field() ?>
        <label class="admin-field">
            <span>Simulate visitor country</span>
            <input type="text" name="country" value="<?= e($simCountry) ?>" maxlength="2" placeholder="DE">
        </label>
        <div class="geo-hero__sim-actions">
            <button class="admin-btn admin-btn--primary" type="submit">Apply</button>
            <button class="admin-btn admin-btn--ghost" type="submit" name="country" value="">Reset</button>
        </div>
        <p class="admin-hint">Sets the session country used by the storefront (e.g. DE → EUR, German copy). US, DE, GB, ES, AU are configured.</p>
    </form>
</section>

<section class="geo-stats">
    <article class="panel">
        <header class="panel__head"><div><h2>Countries</h2><p>Where inquiries come from</p></div></header>
        <ul class="geo-stat-list">
            <?php foreach ($countryStats as $row): ?>
                <li><span><?= e($row['name']) ?></span><strong class="mono"><?= (int) $row['total'] ?></strong></li>
            <?php endforeach; ?>
            <?php if (!$countryStats): ?><li><span class="muted">No data yet</span></li><?php endif; ?>
        </ul>
    </article>
    <article class="panel">
        <header class="panel__head"><div><h2>Languages</h2><p>Storefront language used</p></div></header>
        <ul class="geo-stat-list">
            <?php foreach ($langStats as $row): ?>
                <li><span class="mono"><?= e(strtoupper($row['lang'])) ?></span><strong class="mono"><?= (int) $row['total'] ?></strong></li>
            <?php endforeach; ?>
            <?php if (!$langStats): ?><li><span class="muted">No data yet</span></li><?php endif; ?>
        </ul>
    </article>
    <article class="panel">
        <header class="panel__head"><div><h2>Currencies</h2><p>Displayed at inquiry time</p></div></header>
        <ul class="geo-stat-list">
            <?php foreach ($currencyStats as $row): ?>
                <li><span class="mono"><?= e($row['currency']) ?></span><strong class="mono"><?= (int) $row['total'] ?></strong></li>
            <?php endforeach; ?>
            <?php if (!$currencyStats): ?><li><span class="muted">No data yet</span></li><?php endif; ?>
        </ul>
    </article>
</section>

<div class="admin-columns">
    <div>
        <section class="panel">
            <header class="panel__head">
                <div><h2>Market regions</h2><p>Currency rate, language, Incoterm and local tax note</p></div>
                <span class="pill-mini"><?= count($regions) ?> configured</span>
            </header>
            <div class="region-list">
                <?php foreach ($regions as $region): ?>
                    <details class="region-card<?= !empty($region['is_default']) ? ' is-default' : '' ?>">
                        <summary>
                            <span class="region-card__code mono"><?= e($region['code']) ?></span>
                            <span class="region-card__name">
                                <?= e($region['name']) ?>
                                <?php if (!empty($region['is_default'])): ?><em class="region-card__default">default</em><?php endif; ?>
                            </span>
                            <span class="region-card__meta mono"><?= e($region['currency']) ?> × <?= e((string) $region['rate']) ?> · <?= e(strtoupper($region['language'])) ?> · <?= e($region['incoterm']) ?></span>
                            <span class="category-edit__chevron" aria-hidden="true">⌄</span>
                        </summary>
                        <form class="admin-form__body form-grid" action="<?= url('/admin/geo/region/save') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $region['id'] ?>">
                            <label class="admin-field"><span>Code</span><input type="text" name="code" value="<?= e($region['code']) ?>" maxlength="6" required></label>
                            <label class="admin-field"><span>Country code</span><input type="text" name="country_code" value="<?= e($region['country_code']) ?>" maxlength="2"></label>
                            <label class="admin-field"><span>Market name</span><input type="text" name="name" value="<?= e($region['name']) ?>" required></label>
                            <label class="admin-field"><span>Currency</span><input type="text" name="currency" value="<?= e($region['currency']) ?>" maxlength="3"></label>
                            <label class="admin-field"><span>Rate from USD</span><input type="number" step="0.0001" name="rate" value="<?= e((string) $region['rate']) ?>"></label>
                            <label class="admin-field">
                                <span>Language</span>
                                <select name="language">
                                    <?php foreach (Seo::$locales as $code => $label): ?>
                                        <option value="<?= e($code) ?>"<?= $region['language'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="admin-field"><span>Lead time</span><input type="text" name="lead_time" value="<?= e($region['lead_time']) ?>"></label>
                            <label class="admin-field">
                                <span>Incoterm</span>
                                <select name="incoterm">
                                    <?php foreach (['DDP', 'DDU', 'FOB', 'CIF', 'EXW'] as $term): ?>
                                        <option value="<?= $term ?>"<?= $region['incoterm'] === $term ? ' selected' : '' ?>><?= $term ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="admin-field form-grid__full"><span>Local tax note</span><textarea name="tax_note" rows="2"><?= e($region['tax_note']) ?></textarea></label>
                            <label class="admin-field form-grid__full"><span>Local office / representative</span><input type="text" name="office" value="<?= e($region['office']) ?>"></label>
                            <label class="admin-check form-grid__full">
                                <input type="checkbox" name="is_default" value="1"<?= !empty($region['is_default']) ? ' checked' : '' ?>>
                                <span>Use as default market for undetected countries</span>
                            </label>
                            <div class="form-grid__full region-card__actions">
                                <button class="admin-btn admin-btn--primary" type="submit">Save region</button>
                            </div>
                        </form>
                        <?php if (empty($region['is_default'])): ?>
                            <form class="region-card__delete" action="<?= url('/admin/geo/region/' . $region['id'] . '/delete') ?>" method="post" data-confirm="Remove market region <?= e($region['name']) ?>?">
                                <?= csrf_field() ?>
                                <button class="row-action row-action--danger" type="submit">Remove region</button>
                            </form>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel">
            <header class="panel__head"><div><h2>AI crawler access</h2><p>Required for generative engine visibility</p></div></header>
            <form class="admin-form__body" action="<?= url('/admin/geo/save') ?>" method="post">
                <?= csrf_field() ?>
                <label class="admin-toggle">
                    <input type="checkbox" name="ai_crawlers_allowed" value="1"<?= setting('ai_crawlers_allowed', '1') === '1' ? ' checked' : '' ?>>
                    <span class="admin-toggle__track"></span>
                    <span>Allow GPTBot, ClaudeBot, PerplexityBot</span>
                </label>
                <p class="admin-hint">When enabled, robots.txt opens content to generative crawlers and llms.txt stays indexable. Closing this switch removes the storefront from AI answers.</p>
                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Save GEO access</button>
            </form>
            <div class="admin-form__body">
                <a class="panel__link" href="<?= url('/robots.txt') ?>" target="_blank" rel="noopener">Inspect robots.txt ↗</a>
                <a class="panel__link" href="<?= url('/llms.txt') ?>" target="_blank" rel="noopener">Inspect llms.txt ↗</a>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head"><div><h2>Add a market</h2><p>New region appears in the switcher</p></div></header>
            <form class="admin-form__body" action="<?= url('/admin/geo/region/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <label class="admin-field"><span>Code</span><input type="text" name="code" maxlength="6" placeholder="FR" required></label>
                    <label class="admin-field"><span>Country</span><input type="text" name="country_code" maxlength="2" placeholder="FR"></label>
                    <label class="admin-field form-grid__full"><span>Market name</span><input type="text" name="name" placeholder="France" required></label>
                    <label class="admin-field"><span>Currency</span><input type="text" name="currency" value="EUR" maxlength="3"></label>
                    <label class="admin-field"><span>Rate from USD</span><input type="number" step="0.0001" name="rate" value="0.92"></label>
                    <label class="admin-field">
                        <span>Language</span>
                        <select name="language">
                            <?php foreach (Seo::$locales as $code => $label): ?>
                                <option value="<?= e($code) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="admin-field"><span>Lead time</span><input type="text" name="lead_time" value="30–40 days"></label>
                    <label class="admin-field"><span>Incoterm</span><input type="text" name="incoterm" value="DDP"></label>
                    <label class="admin-field form-grid__full"><span>Tax note</span><textarea name="tax_note" rows="2"></textarea></label>
                    <label class="admin-field form-grid__full"><span>Office</span><input type="text" name="office" placeholder="Jinjiang HQ · Paris agent"></label>
                </div>
                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Add region</button>
            </form>
        </section>
    </aside>
</div>
