<?php
/** @var array $rows */
/** @var string $q */
?>
<div class="admin-actions-bar">
    <form class="admin-search" action="<?= url('/admin/products') ?>" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or SKU…">
        <button class="admin-btn admin-btn--ghost" type="submit">Search</button>
    </form>
    <div class="admin-actions-bar__right">
        <a class="admin-btn admin-btn--primary" href="<?= url('/admin/products/new') ?>">+ New product</a>
    </div>
</div>

<section class="panel">
    <div class="table-scroll">
        <table class="admin-table admin-table--products">
            <thead>
                <tr>
                    <th style="width: 64px">Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>FOB (USD)</th>
                    <th>MOQ</th>
                    <th>Status</th>
                    <th>SEO</th>
                    <th class="table-actions-head">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $seoOk = $row['seo_title'] !== '' && $row['seo_desc'] !== ''; ?>
                    <tr>
                        <td><img class="thumb" src="<?= e($row['image']) ?>" alt="" width="52" height="65" loading="lazy"></td>
                        <td>
                            <a class="table-strong" href="<?= url('/admin/products/' . $row['id'] . '/edit') ?>"><?= e($row['name']) ?></a>
                            <span class="table-sub mono"><?= e($row['sku']) ?> · /<?= e($row['slug']) ?></span>
                        </td>
                        <td><?= e($row['category_name'] ?: '—') ?></td>
                        <td class="mono">$<?= number_format((float) $row['price_min'], 2) ?> – $<?= number_format((float) $row['price_max'], 2) ?></td>
                        <td class="mono"><?= (int) $row['moq'] ?></td>
                        <td>
                            <span class="status status--<?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span>
                        </td>
                        <td>
                            <?php if ($seoOk): ?>
                                <span class="seo-dot seo-dot--ok" title="Title and description complete">Ready</span>
                            <?php else: ?>
                                <span class="seo-dot seo-dot--warn" title="Missing SEO title or description">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="row-action" href="<?= url('/admin/products/' . $row['id'] . '/edit') ?>">Edit</a>
                                <a class="row-action" href="<?= url('/products/' . $row['slug']) ?>" target="_blank" rel="noopener">View</a>
                                <form action="<?= url('/admin/products/' . $row['id'] . '/toggle') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button class="row-action" type="submit"><?= $row['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                                </form>
                                <form action="<?= url('/admin/products/' . $row['id'] . '/delete') ?>" method="post" data-confirm="Delete “<?= e($row['name']) ?>”? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <button class="row-action row-action--danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="8" class="table-empty">No products match this search.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<p class="admin-hint">Products marked <span class="seo-dot seo-dot--warn">Missing</span> are excluded from the “SEO health” score until both a title and description are present.</p>
