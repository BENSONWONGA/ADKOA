<?php
/** @var array|null $product */
/** @var array $categories */
/** @var string $specLines */
$isEdit = (bool) $product;
$action = url('/admin/products/save');
?>
<form class="admin-form" action="<?= $action ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $product['id'] : 0 ?>">

    <div class="admin-form__grid">
        <div class="admin-form__main">
            <section class="panel">
                <header class="panel__head"><div><h2>Product content</h2><p>Shown on the catalogue and product page</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field">
                        <span>Product name *</span>
                        <input type="text" name="name" value="<?= e($product['name'] ?? '') ?>" required data-slug-source>
                    </label>
                    <label class="admin-field">
                        <span>URL slug</span>
                        <input type="text" name="slug" value="<?= e($product['slug'] ?? '') ?>" data-slug-target placeholder="auto-generated">
                    </label>
                    <label class="admin-field">
                        <span>SKU</span>
                        <input type="text" name="sku" value="<?= e($product['sku'] ?? '') ?>" placeholder="BS-1042">
                    </label>
                    <label class="admin-field">
                        <span>Category</span>
                        <select name="category_id">
                            <option value="0">— none —</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"<?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Tagline</span>
                        <input type="text" name="tagline" value="<?= e($product['tagline'] ?? '') ?>" placeholder="Full-grain leather cupsole sneaker">
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Summary <small>(used for meta description fallback)</small></span>
                        <textarea name="summary" rows="3"><?= e($product['summary'] ?? '') ?></textarea>
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Description <small>(HTML allowed — answer-first paragraphs work best for GEO)</small></span>
                        <textarea name="description" rows="12" class="admin-textarea--code"><?= e($product['description'] ?? '') ?></textarea>
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Specifications <small>(one “Key: Value” per line)</small></span>
                        <textarea name="specs" rows="8" class="admin-textarea--code" placeholder="Upper: Full-grain leather&#10;Outsole: Rubber cupsole"><?= e($specLines) ?></textarea>
                    </label>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head"><div><h2>Pricing &amp; production</h2><p>FOB ranges are stored in USD and converted per market</p></div></header>
                <div class="admin-form__body form-grid form-grid--4">
                    <label class="admin-field">
                        <span>Price min (USD)</span>
                        <input type="number" step="0.01" name="price_min" value="<?= e((string) ($product['price_min'] ?? '0')) ?>">
                    </label>
                    <label class="admin-field">
                        <span>Price max (USD)</span>
                        <input type="number" step="0.01" name="price_max" value="<?= e((string) ($product['price_max'] ?? '0')) ?>">
                    </label>
                    <label class="admin-field">
                        <span>MOQ (pairs)</span>
                        <input type="number" name="moq" value="<?= e((string) ($product['moq'] ?? '300')) ?>">
                    </label>
                    <label class="admin-field">
                        <span>Lead time</span>
                        <input type="text" name="lead_time" value="<?= e($product['lead_time'] ?? '30–45 days') ?>">
                    </label>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head"><div><h2>Search appearance</h2><p>Title and description used in Google, Bing and AI answer engines</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field form-grid__full">
                        <span>SEO title <small data-counter-for="seo_title">0</small></span>
                        <input type="text" id="seo_title" name="seo_title" value="<?= e($product['seo_title'] ?? '') ?>" data-counter maxlength="80" placeholder="Custom Leather Cupsole Sneakers Manufacturer | Atlas Court Low">
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>SEO description <small data-counter-for="seo_desc">0</small></span>
                        <textarea id="seo_desc" name="seo_desc" rows="3" data-counter maxlength="200" placeholder="OEM full-grain leather court sneakers with stitched cupsole. MOQ 300 pairs, 7–12 day sampling."><?= e($product['seo_desc'] ?? '') ?></textarea>
                    </label>
                </div>
                <div class="serp-preview">
                    <span class="serp-preview__url mono"><?= e(setting('site_url')) ?>/products/<span data-serp-slug><?= e($product['slug'] ?? 'product-slug') ?></span></span>
                    <span class="serp-preview__title" data-serp-title><?= e($product['seo_title'] ?? 'SEO title preview') ?></span>
                    <span class="serp-preview__desc" data-serp-desc><?= e($product['seo_desc'] ?? 'Description preview will appear here as you type.') ?></span>
                </div>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="panel">
                <header class="panel__head"><div><h2>Publish</h2></div></header>
                <div class="admin-form__body">
                    <label class="admin-field">
                        <span>Status</span>
                        <select name="status">
                            <option value="published"<?= ($product['status'] ?? 'published') === 'published' ? ' selected' : '' ?>>Published</option>
                            <option value="draft"<?= ($product['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option>
                        </select>
                    </label>
                    <label class="admin-check">
                        <input type="checkbox" name="featured" value="1"<?= !empty($product['featured']) ? ' checked' : '' ?>>
                        <span>Feature on homepage</span>
                    </label>
                    <label class="admin-field">
                        <span>Image path</span>
                        <input type="text" name="image" value="<?= e($product['image'] ?? '/assets/img/products/p-atlas.jpg') ?>">
                    </label>
                    <?php if (!empty($product['image'])): ?>
                        <img class="admin-form__preview" src="<?= e($product['image']) ?>" alt="" width="220" height="275">
                    <?php endif; ?>
                </div>
                <div class="admin-form__actions">
                    <button class="admin-btn admin-btn--primary admin-btn--block" type="submit"><?= $isEdit ? 'Save changes' : 'Create product' ?></button>
                    <a class="admin-btn admin-btn--ghost admin-btn--block" href="<?= url('/admin/products') ?>">Cancel</a>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="panel panel--muted">
                    <div class="admin-meta">
                        <div><span>ID</span><strong>#<?= (int) $product['id'] ?></strong></div>
                        <div><span>Updated</span><strong><?= e(format_date($product['updated_at'], 'M j, Y H:i')) ?></strong></div>
                        <div><span>Created</span><strong><?= e(format_date($product['created_at'], 'M j, Y')) ?></strong></div>
                    </div>
                    <a class="panel__link" href="<?= url('/products/' . $product['slug']) ?>" target="_blank" rel="noopener">Open product page ↗</a>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</form>
