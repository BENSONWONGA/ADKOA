<?php
/** @var array|null $post */
$isEdit = (bool) $post;
$publishedAt = $post ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : date('Y-m-d\TH:i');
?>
<form class="admin-form" action="<?= url('/admin/posts/save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) $post['id'] : 0 ?>">

    <div class="admin-form__grid">
        <div class="admin-form__main">
            <section class="panel">
                <header class="panel__head"><div><h2>Article</h2><p>Headline, summary and body</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field form-grid__full">
                        <span>Title *</span>
                        <input type="text" name="title" value="<?= e($post['title'] ?? '') ?>" required data-slug-source>
                    </label>
                    <label class="admin-field">
                        <span>Slug</span>
                        <input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" data-slug-target placeholder="auto-generated">
                    </label>
                    <label class="admin-field">
                        <span>Category</span>
                        <input type="text" name="category" value="<?= e($post['category'] ?? 'Insight') ?>">
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Excerpt <small>(answer-first summary, also used for meta description)</small></span>
                        <textarea name="excerpt" rows="3"><?= e($post['excerpt'] ?? '') ?></textarea>
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>Content <small>(HTML allowed)</small></span>
                        <textarea name="content" rows="18" class="admin-textarea--code"><?= e($post['content'] ?? '') ?></textarea>
                    </label>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head"><div><h2>Search appearance</h2><p>Article schema and hreflang are generated automatically</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field form-grid__full">
                        <span>SEO title <small data-counter-for="post_seo_title">0</small></span>
                        <input type="text" id="post_seo_title" name="seo_title" value="<?= e($post['seo_title'] ?? '') ?>" data-counter maxlength="80">
                    </label>
                    <label class="admin-field form-grid__full">
                        <span>SEO description <small data-counter-for="post_seo_desc">0</small></span>
                        <textarea id="post_seo_desc" name="seo_desc" rows="3" data-counter maxlength="200"><?= e($post['seo_desc'] ?? '') ?></textarea>
                    </label>
                </div>
                <div class="serp-preview">
                    <span class="serp-preview__url mono"><?= e(setting('site_url')) ?>/news/<span data-serp-slug><?= e($post['slug'] ?? 'article-slug') ?></span></span>
                    <span class="serp-preview__title" data-serp-title><?= e($post['seo_title'] ?? 'SEO title preview') ?></span>
                    <span class="serp-preview__desc" data-serp-desc><?= e($post['seo_desc'] ?? 'Description preview will appear here as you type.') ?></span>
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
                            <option value="published"<?= ($post['status'] ?? 'published') === 'published' ? ' selected' : '' ?>>Published</option>
                            <option value="draft"<?= ($post['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option>
                        </select>
                    </label>
                    <label class="admin-field">
                        <span>Publish date</span>
                        <input type="datetime-local" name="published_at" value="<?= e($publishedAt) ?>">
                    </label>
                    <label class="admin-field">
                        <span>Author</span>
                        <input type="text" name="author" value="<?= e($post['author'] ?? 'BENSON Editorial') ?>">
                    </label>
                    <label class="admin-field">
                        <span>Read minutes</span>
                        <input type="number" name="read_minutes" value="<?= (int) ($post['read_minutes'] ?? 5) ?>" min="1">
                    </label>
                    <label class="admin-field">
                        <span>Cover path</span>
                        <input type="text" name="cover" value="<?= e($post['cover'] ?? '/assets/img/news/n-compliance.jpg') ?>">
                    </label>
                    <?php if (!empty($post['cover'])): ?>
                        <img class="admin-form__preview admin-form__preview--wide" src="<?= e($post['cover']) ?>" alt="" width="240" height="154">
                    <?php endif; ?>
                </div>
                <div class="admin-form__actions">
                    <button class="admin-btn admin-btn--primary admin-btn--block" type="submit"><?= $isEdit ? 'Save article' : 'Create article' ?></button>
                    <a class="admin-btn admin-btn--ghost admin-btn--block" href="<?= url('/admin/posts') ?>">Cancel</a>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="panel panel--muted">
                    <div class="admin-meta">
                        <div><span>ID</span><strong>#<?= (int) $post['id'] ?></strong></div>
                        <div><span>Published</span><strong><?= e(format_date($post['published_at'], 'M j, Y')) ?></strong></div>
                    </div>
                    <a class="panel__link" href="<?= url('/news/' . $post['slug']) ?>" target="_blank" rel="noopener">Open article ↗</a>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</form>
