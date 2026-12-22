<?php
/** @var array $rows */
?>
<div class="admin-actions-bar">
    <p class="admin-hint">Articles feed the Insights section, sitemap and Article structured data. Answer-first paragraphs are surfaced in llms.txt.</p>
    <a class="admin-btn admin-btn--primary" href="<?= url('/admin/posts/new') ?>">+ New article</a>
</div>

<section class="panel">
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr><th style="width: 76px">Cover</th><th>Title</th><th>Category</th><th>Status</th><th>Published</th><th>SEO</th><th class="table-actions-head">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $seoOk = $row['seo_title'] !== '' && $row['seo_desc'] !== ''; ?>
                    <tr>
                        <td><img class="thumb thumb--wide" src="<?= e($row['cover']) ?>" alt="" width="64" height="41" loading="lazy"></td>
                        <td>
                            <a class="table-strong" href="<?= url('/admin/posts/' . $row['id'] . '/edit') ?>"><?= e($row['title']) ?></a>
                            <span class="table-sub mono">/<?= e($row['slug']) ?> · <?= (int) $row['read_minutes'] ?> min</span>
                        </td>
                        <td><?= e($row['category']) ?></td>
                        <td><span class="status status--<?= e($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                        <td class="mono table-date"><?= e(format_date($row['published_at'])) ?></td>
                        <td>
                            <?php if ($seoOk): ?>
                                <span class="seo-dot seo-dot--ok">Ready</span>
                            <?php else: ?>
                                <span class="seo-dot seo-dot--warn">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="row-action" href="<?= url('/admin/posts/' . $row['id'] . '/edit') ?>">Edit</a>
                                <a class="row-action" href="<?= url('/news/' . $row['slug']) ?>" target="_blank" rel="noopener">View</a>
                                <form action="<?= url('/admin/posts/' . $row['id'] . '/delete') ?>" method="post" data-confirm="Delete “<?= e($row['title']) ?>”?">
                                    <?= csrf_field() ?>
                                    <button class="row-action row-action--danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="table-empty">No articles yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
