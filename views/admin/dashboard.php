<?php
/** @var int $totalInquiries */
/** @var int $newInquiries */
/** @var int $won */
/** @var int $last30 */
/** @var int $growth */
/** @var array $statusCounts */
/** @var array $countries */
/** @var array $latest */
/** @var array $trend */
/** @var array $productCounts */
/** @var array $audit */
/** @var int $productTotal */
/** @var int $postTotal */
/** @var int $regionTotal */
$maxTrend = max(1, max(array_column($trend, 'count')));
$maxCountry = max(1, max(array_column($countries, 'total') ?: [1]));
$statusLabels = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'];
$pipelineTotal = max(1, array_sum($statusCounts));
?>
<section class="kpi-grid">
    <article class="kpi">
        <span class="kpi__label">New inquiries</span>
        <strong class="kpi__value"><?= $newInquiries ?></strong>
        <span class="kpi__foot"><?= $totalInquiries ?> total · <?= $won ?> won</span>
        <span class="kpi__accent"></span>
    </article>
    <article class="kpi">
        <span class="kpi__label">Inquiries · last 30 days</span>
        <strong class="kpi__value"><?= $last30 ?></strong>
        <span class="kpi__foot <?= $growth >= 0 ? 'is-up' : 'is-down' ?>">
            <?= $growth >= 0 ? '↑' : '↓' ?> <?= abs($growth) ?>% vs previous 30 days
        </span>
        <span class="kpi__accent"></span>
    </article>
    <article class="kpi">
        <span class="kpi__label">SEO health score</span>
        <strong class="kpi__value"><?= (int) $audit['score'] ?><small>/100</small></strong>
        <span class="kpi__foot"><?= count(array_filter(array_column($audit['checks'], 'ok'))) ?> of <?= count($audit['checks']) ?> checks passing</span>
        <span class="kpi__accent kpi__accent--score" style="--pct: <?= (int) $audit['score'] ?>%"></span>
    </article>
    <article class="kpi">
        <span class="kpi__label">Catalogue &amp; markets</span>
        <strong class="kpi__value"><?= $productTotal ?><small> styles</small></strong>
        <span class="kpi__foot"><?= $postTotal ?> articles · <?= $regionTotal ?> market regions</span>
        <span class="kpi__accent"></span>
    </article>
</section>

<div class="dashboard-grid">
    <div class="dashboard-main">
        <section class="panel">
            <header class="panel__head">
                <div>
                    <h2>Inquiry volume</h2>
                    <p>Daily form submissions, last 14 days</p>
                </div>
                <span class="pill-mini">Live</span>
            </header>
            <div class="chart" role="img" aria-label="Inquiry volume for the last 14 days">
                <?php foreach ($trend as $point): ?>
                    <div class="chart__col">
                        <span class="chart__value"><?= $point['count'] ?: '' ?></span>
                        <div class="chart__bar" style="height: <?= max(4, (int) round($point['count'] / $maxTrend * 100)) ?>%"></div>
                        <span class="chart__label mono"><?= e(date('d', strtotime($point['day']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="chart__axis mono">
                <span><?= e(format_date($trend[0]['day'] ?? null, 'M j')) ?></span>
                <span>Today</span>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head">
                <div>
                    <h2>Latest inquiries</h2>
                    <p>Routed with market, language and currency context</p>
                </div>
                <a class="panel__link" href="<?= url('/admin/inquiries') ?>">All inquiries →</a>
            </header>
            <div class="table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr><th>Contact</th><th>Market</th><th>Style</th><th>Status</th><th>Received</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latest as $row): ?>
                            <tr>
                                <td>
                                    <a class="table-strong" href="<?= url('/admin/inquiries/' . $row['id']) ?>"><?= e($row['name']) ?></a>
                                    <span class="table-sub"><?= e($row['company'] ?: $row['email']) ?></span>
                                </td>
                                <td>
                                    <span><?= e($row['country'] ?: $row['ip_country']) ?></span>
                                    <span class="table-sub mono"><?= e($row['currency']) ?> · <?= e(strtoupper($row['lang'])) ?></span>
                                </td>
                                <td><?= e($row['product_name'] ?: 'General') ?></td>
                                <td><span class="status status--<?= e($row['status']) ?>"><?= e($statusLabels[$row['status']] ?? $row['status']) ?></span></td>
                                <td class="mono table-date"><?= e(format_date($row['created_at'], 'M j, H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$latest): ?>
                            <tr><td colspan="5" class="table-empty">No inquiries yet. Submit one from the storefront to see it here.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head">
                <div>
                    <h2>Pipeline</h2>
                    <p>Where the current inquiries sit</p>
                </div>
            </header>
            <div class="pipeline">
                <?php foreach ($statusLabels as $key => $label): ?>
                    <div class="pipeline__row">
                        <span class="pipeline__label"><?= e($label) ?></span>
                        <div class="pipeline__track">
                            <span class="pipeline__fill pipeline__fill--<?= e($key) ?>" style="width: <?= (int) round(($statusCounts[$key] ?? 0) / $pipelineTotal * 100) ?>%"></span>
                        </div>
                        <span class="pipeline__count mono"><?= (int) ($statusCounts[$key] ?? 0) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <aside class="dashboard-side">
        <section class="panel panel--score">
            <header class="panel__head">
                <div><h2>SEO / GEO health</h2><p>Ten checks, weighted</p></div>
                <a class="panel__link" href="<?= url('/admin/seo') ?>">Open →</a>
            </header>
            <div class="gauge" style="--score: <?= (int) $audit['score'] ?>">
                <div class="gauge__inner">
                    <strong><?= (int) $audit['score'] ?></strong>
                    <span class="mono">/ 100</span>
                </div>
            </div>
            <ul class="audit-mini">
                <?php foreach (array_slice($audit['checks'], 0, 5) as $check): ?>
                    <li class="<?= $check['ok'] ? 'is-ok' : 'is-fail' ?>">
                        <span class="audit-mini__dot"></span>
                        <span><?= e($check['label']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel">
            <header class="panel__head">
                <div><h2>Markets</h2><p>Inquiries by country</p></div>
                <a class="panel__link" href="<?= url('/admin/geo') ?>">GEO →</a>
            </header>
            <div class="country-list">
                <?php foreach ($countries as $country): ?>
                    <div class="country">
                        <span class="country__name"><?= e($country['name']) ?></span>
                        <div class="country__track"><span style="width: <?= (int) round($country['total'] / $maxCountry * 100) ?>%"></span></div>
                        <span class="country__value mono"><?= (int) $country['total'] ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$countries): ?>
                    <p class="table-empty">No market data yet.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head">
                <div><h2>Most requested styles</h2><p>By inquiry count</p></div>
            </header>
            <ol class="rank-list">
                <?php foreach ($productCounts as $i => $product): ?>
                    <li>
                        <span class="rank-list__index mono"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span class="rank-list__name"><?= e($product['name']) ?></span>
                        <span class="rank-list__value mono"><?= (int) $product['total'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="panel panel--actions">
            <h2>Quick actions</h2>
            <div class="quick-actions">
                <a href="<?= url('/admin/inquiries') ?>">Process inquiries</a>
                <a href="<?= url('/admin/geo') ?>">Edit market regions</a>
                <a href="<?= url('/llms.txt') ?>" target="_blank" rel="noopener">View llms.txt ↗</a>
                <a href="<?= url('/sitemap.xml') ?>" target="_blank" rel="noopener">View sitemap.xml ↗</a>
            </div>
        </section>
    </aside>
</div>
