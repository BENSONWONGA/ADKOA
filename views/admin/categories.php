<?php
/** @var array $rows */
?>
<div class="admin-actions-bar">
    <p class="admin-hint">Categories drive the storefront navigation, collection pages and sitemap entries.</p>
</div>

<div class="admin-columns">
    <div>
        <?php foreach ($rows as $row): ?>
            <section class="panel panel--compact">
                <details class="category-edit">
                    <summary>
                        <div class="category-edit__head">
                            <span class="mono"><?= str_pad((string) ($row['sort'] + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span class="table-sub mono">/<?= e($row['slug']) ?> · <?= (int) $row['product_count'] ?> products</span>
                            </div>
                            <img class="thumb thumb--sm" src="<?= e($row['image']) ?>" alt="" width="38" height="46" loading="lazy">
                            <span class="category-edit__chevron" aria-hidden="true">⌄</span>
                        </div>
                    </summary>
                    <form class="admin-form__body form-grid" action="<?= url('/admin/categories/save') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <label class="admin-field"><span>Name</span><input type="text" name="name" value="<?= e($row['name']) ?>" required></label>
                        <label class="admin-field"><span>Slug</span><input type="text" name="slug" value="<?= e($row['slug']) ?>"></label>
                        <label class="admin-field form-grid__full"><span>Tagline</span><input type="text" name="tagline" value="<?= e($row['tagline']) ?>"></label>
                        <label class="admin-field form-grid__full"><span>Description</span><textarea name="description" rows="2"><?= e($row['description']) ?></textarea></label>
                        <label class="admin-field"><span>Image path</span><input type="text" name="image" value="<?= e($row['image']) ?>"></label>
                        <label class="admin-field"><span>Sort</span><input type="number" name="sort" value="<?= (int) $row['sort'] ?>"></label>
                        <div class="form-grid__full category-edit__actions">
                            <button class="admin-btn admin-btn--primary" type="submit">Save category</button>
                        </div>
                    </form>
                    <form class="category-edit__delete" action="<?= url('/admin/categories/' . $row['id'] . '/delete') ?>" method="post" data-confirm="Delete category “<?= e($row['name']) ?>”? Products will become uncategorised.">
                        <?= csrf_field() ?>
                        <button class="row-action row-action--danger" type="submit">Delete category</button>
                    </form>
                </details>
            </section>
        <?php endforeach; ?>
    </div>

    <aside>
        <section class="panel">
            <header class="panel__head"><div><h2>New category</h2><p>Adds a collection page and nav item</p></div></header>
            <form class="admin-form__body" action="<?= url('/admin/categories/save') ?>" method="post">
                <?= csrf_field() ?>
                <label class="admin-field"><span>Name *</span><input type="text" name="name" required placeholder="e.g. Slip-ons"></label>
                <label class="admin-field"><span>Slug</span><input type="text" name="slug" placeholder="auto-generated"></label>
                <label class="admin-field"><span>Tagline</span><input type="text" name="tagline" placeholder="One-line positioning"></label>
                <label class="admin-field"><span>Description</span><textarea name="description" rows="3"></textarea></label>
                <label class="admin-field"><span>Image path</span><input type="text" name="image" value="/assets/img/products/p-atlas.jpg"></label>
                <label class="admin-field"><span>Sort</span><input type="number" name="sort" value="<?= count($rows) ?>"></label>
                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Create category</button>
            </form>
        </section>
    </aside>
</div>
