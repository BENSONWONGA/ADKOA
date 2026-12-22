<?php
/** @var array $audit */
/** @var array $products */
/** @var array $posts */
/** @var array|null $sample */
$passed = count(array_filter(array_column($audit['checks'], 'ok')));
$totalChecks = count($audit['checks']);
$missingProducts = array_values(array_filter($products, fn($p) => $p['status'] === 'published' && ($p['seo_title'] === '' || $p['seo_desc'] === '')));
$missingPosts = array_values(array_filter($posts, fn($p) => $p['status'] === 'published' && ($p['seo_title'] === '' || $p['seo_desc'] === '')));
?>
<section class="seo-hero">
    <div class="seo-hero__score">
        <div class="gauge gauge--lg" style="--score: <?= (int) $audit['score'] ?>">
            <div class="gauge__inner">
                <strong><?= (int) $audit['score'] ?></strong>
                <span class="mono">/ 100</span>
            </div>
        </div>
        <p class="mono"><?= $passed ?> / <?= $totalChecks ?> checks passing</p>
    </div>
    <div class="seo-hero__copy">
        <p class="mono">Technical SEO + GEO</p>
        <h2>Search visibility is generated from the content you already maintain.</h2>
        <p>Titles, canonicals, hreflang, Open Graph, JSON-LD, sitemap and llms.txt are produced by the application layer. Fix a red item below and the output updates on the next request.</p>
        <div class="seo-hero__links">
            <a class="admin-btn admin-btn--ghost" href="<?= url('/sitemap.xml') ?>" target="_blank" rel="noopener">sitemap.xml ↗</a>
            <a class="admin-btn admin-btn--ghost" href="<?= url('/robots.txt') ?>" target="_blank" rel="noopener">robots.txt ↗</a>
            <a class="admin-btn admin-btn--ghost" href="<?= url('/llms.txt') ?>" target="_blank" rel="noopener">llms.txt ↗</a>
        </div>
    </div>
</section>

<div class="admin-columns">
    <div>
        <section class="panel">
            <header class="panel__head"><div><h2>Audit checklist</h2><p>Weighted checks, recalculated on every page load</p></div></header>
            <ul class="audit-list">
                <?php foreach ($audit['checks'] as $check): ?>
                    <li class="audit-item <?= $check['ok'] ? 'is-ok' : 'is-fail' ?>">
                        <span class="audit-item__state"><?= $check['ok'] ? 'Pass' : 'Fix' ?></span>
                        <div>
                            <strong><?= e($check['label']) ?></strong>
                            <p><?= e($check['hint']) ?></p>
                        </div>
                        <span class="audit-item__weight mono">+<?= (int) $check['weight'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel">
            <header class="panel__head">
                <div><h2>Metadata coverage</h2><p>Published content with titles and descriptions</p></div>
                <a class="panel__link" href="<?= url('/admin/products') ?>">Manage products →</a>
            </header>
            <div class="table-scroll">
                <table class="admin-table">
                    <thead><tr><th>Type</th><th>Content</th><th>Title</th><th>Description</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><span class="source-tag">Product</span></td>
                                <td><a class="table-strong" href="<?= url('/admin/products/' . $product['id'] . '/edit') ?>"><?= e($product['name']) ?></a></td>
                                <td><?= $product['seo_title'] !== '' ? '<span class="seo-dot seo-dot--ok">Set</span>' : '<span class="seo-dot seo-dot--warn">Missing</span>' ?></td>
                                <td><?= $product['seo_desc'] !== '' ? '<span class="seo-dot seo-dot--ok">Set</span>' : '<span class="seo-dot seo-dot--warn">Missing</span>' ?></td>
                                <td><a class="row-action" href="<?= url('/admin/products/' . $product['id'] . '/edit') ?>">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td><span class="source-tag">Article</span></td>
                                <td><a class="table-strong" href="<?= url('/admin/posts/' . $post['id'] . '/edit') ?>"><?= e($post['title']) ?></a></td>
                                <td><?= $post['seo_title'] !== '' ? '<span class="seo-dot seo-dot--ok">Set</span>' : '<span class="seo-dot seo-dot--warn">Missing</span>' ?></td>
                                <td><?= $post['seo_desc'] !== '' ? '<span class="seo-dot seo-dot--ok">Set</span>' : '<span class="seo-dot seo-dot--warn">Missing</span>' ?></td>
                                <td><a class="row-action" href="<?= url('/admin/posts/' . $post['id'] . '/edit') ?>">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($missingProducts || $missingPosts): ?>
                <p class="admin-hint"><?= count($missingProducts) ?> products and <?= count($missingPosts) ?> articles are published with incomplete metadata.</p>
            <?php else: ?>
                <p class="admin-hint">All published content has a unique title and description.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <header class="panel__head"><div><h2>GEO output</h2><p>What answer engines receive</p></div></header>
            <div class="endpoint-grid">
                <article class="endpoint">
                    <span class="mono">XML</span>
                    <h3>sitemap.xml</h3>
                    <p>All indexable URLs with lastmod, priority and xhtml:link alternates for EN / DE / ES.</p>
                    <a href="<?= url('/sitemap.xml') ?>" target="_blank" rel="noopener">Open endpoint ↗</a>
                </article>
                <article class="endpoint">
                    <span class="mono">TXT</span>
                    <h3>robots.txt</h3>
                    <p>Disallows admin and search, and explicitly allows GPTBot, ClaudeBot, PerplexityBot and Google-Extended.</p>
                    <a href="<?= url('/robots.txt') ?>" target="_blank" rel="noopener">Open endpoint ↗</a>
                </article>
                <article class="endpoint">
                    <span class="mono">MD</span>
                    <h3>llms.txt</h3>
                    <p>Markdown summary of the company, categories, products, prices and FAQs for generative engines.</p>
                    <a href="<?= url('/llms.txt') ?>" target="_blank" rel="noopener">Open endpoint ↗</a>
                </article>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel">
            <header class="panel__head"><div><h2>Site metadata</h2><p>Defaults for pages without overrides</p></div></header>
            <form class="admin-form__body" action="<?= url('/admin/seo/save') ?>" method="post">
                <?= csrf_field() ?>
                <label class="admin-field"><span>Canonical site URL</span><input type="url" name="site_url" value="<?= e(setting('site_url')) ?>"></label>
                <label class="admin-field"><span>Default title</span><input type="text" name="default_title" value="<?= e(setting('default_title')) ?>"></label>
                <label class="admin-field"><span>Default description</span><textarea name="default_description" rows="3"><?= e(setting('default_description')) ?></textarea></label>
                <label class="admin-field"><span>Default keywords</span><textarea name="default_keywords" rows="2"><?= e(setting('default_keywords')) ?></textarea></label>
                <label class="admin-field"><span>Open Graph image</span><input type="text" name="og_image" value="<?= e(setting('og_image')) ?>"></label>
                <label class="admin-field"><span>Active locales <small>(comma separated, hreflang)</small></span><input type="text" name="locales" value="<?= e(setting('locales')) ?>"></label>

                <div class="toggle-list">
                    <label class="admin-toggle">
                        <input type="checkbox" name="schema_enabled" value="1"<?= setting('schema_enabled', '1') === '1' ? ' checked' : '' ?>>
                        <span class="admin-toggle__track"></span>
                        <span>JSON-LD structured data</span>
                    </label>
                    <label class="admin-toggle">
                        <input type="checkbox" name="sitemap_enabled" value="1"<?= setting('sitemap_enabled', '1') === '1' ? ' checked' : '' ?>>
                        <span class="admin-toggle__track"></span>
                        <span>XML sitemap</span>
                    </label>
                    <label class="admin-toggle">
                        <input type="checkbox" name="llms_enabled" value="1"<?= setting('llms_enabled', '1') === '1' ? ' checked' : '' ?>>
                        <span class="admin-toggle__track"></span>
                        <span>llms.txt for AI engines</span>
                    </label>
                </div>

                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Save SEO settings</button>
            </form>
        </section>

        <section class="panel panel--muted">
            <header class="panel__head"><div><h2>Hreflang matrix</h2></div></header>
            <div class="admin-form__body">
                <p class="admin-hint">Every page emits three alternates plus x-default:</p>
                <ul class="hreflang-list">
                    <?php foreach (Seo::$locales as $code => $label): ?>
                        <li>
                            <span class="mono"><?= e($code) ?></span>
                            <span><?= e($label) ?></span>
                            <span class="muted mono"><?= $code === 'en' ? 'x-default' : '?lang=' . e($code) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <?php if ($sample): ?>
            <section class="panel">
                <header class="panel__head"><div><h2>Live SERP preview</h2><p>Example: <?= e($sample['name']) ?></p></div></header>
                <div class="admin-form__body">
                    <div class="serp-preview serp-preview--card">
                        <span class="serp-preview__url mono"><?= e(setting('site_url')) ?>/products/<?= e($sample['slug']) ?></span>
                        <span class="serp-preview__title"><?= e($sample['seo_title']) ?></span>
                        <span class="serp-preview__desc"><?= e($sample['seo_desc']) ?></span>
                    </div>
                    <a class="panel__link" href="<?= url('/products/' . $sample['slug']) ?>" target="_blank" rel="noopener">Open product page ↗</a>
                </div>
            </section>
        <?php endif; ?>
    </aside>
</div>
