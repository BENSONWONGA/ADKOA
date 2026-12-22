<?php
/** @var array $row */
$labels = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'];
?>
<a class="back-link" href="<?= url('/admin/inquiries') ?>">← All inquiries</a>

<div class="admin-columns admin-columns--detail">
    <div>
        <section class="panel">
            <header class="panel__head">
                <div>
                    <h2><?= e($row['name']) ?> <span class="status status--<?= e($row['status']) ?>"><?= e($labels[$row['status']] ?? $row['status']) ?></span></h2>
                    <p><?= e($row['company'] ?: 'Independent buyer') ?> · received <?= e(format_date($row['created_at'], 'M j, Y H:i')) ?></p>
                </div>
                <a class="panel__link" href="mailto:<?= e($row['email']) ?>">Reply by email →</a>
            </header>
            <div class="admin-form__body">
                <blockquote class="inquiry-quote"><?= nl2br(e($row['message'])) ?></blockquote>
            </div>
            <div class="admin-form__body">
                <dl class="detail-grid">
                    <div><dt>Email</dt><dd><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></dd></div>
                    <div><dt>Phone</dt><dd><?= e($row['phone'] ?: '—') ?></dd></div>
                    <div><dt>Country (stated)</dt><dd><?= e($row['country'] ?: '—') ?></dd></div>
                    <div><dt>Detected country</dt><dd class="mono"><?= e($row['ip_country']) ?></dd></div>
                    <div><dt>Language / currency</dt><dd class="mono"><?= e(strtoupper($row['lang'])) ?> · <?= e($row['currency']) ?></dd></div>
                    <div><dt>Target quantity</dt><dd><?= e($row['quantity'] ?: '—') ?></dd></div>
                    <div><dt>Style</dt><dd><?= $row['product_name'] ? '<a href="' . url('/products/' . $row['product_slug']) . '" target="_blank" rel="noopener">' . e($row['product_name']) . ' ↗</a>' : 'General' ?></dd></div>
                    <div><dt>Source</dt><dd><span class="source-tag"><?= e($row['source']) ?></span> <?= $row['utm'] ? '<span class="mono">' . e($row['utm']) . '</span>' : '' ?></dd></div>
                    <div><dt>Landing page</dt><dd class="mono"><?= e($row['page'] ?: '—') ?></dd></div>
                    <div><dt>Record ID</dt><dd class="mono">#<?= (int) $row['id'] ?></dd></div>
                </dl>
            </div>
        </section>

        <section class="panel">
            <header class="panel__head"><div><h2>Internal note</h2><p>Visible only in the back office</p></div></header>
            <div class="admin-form__body">
                <form action="<?= url('/admin/inquiries/' . $row['id'] . '/update') ?>" method="post" class="admin-form">
                    <?= csrf_field() ?>
                    <label class="admin-field">
                        <span>Note</span>
                        <textarea name="note" rows="4" placeholder="Quoted 600 pairs DDP; waiting for artwork…"><?= e($row['note']) ?></textarea>
                    </label>
                    <input type="hidden" name="status" value="<?= e($row['status']) ?>">
                    <button class="admin-btn admin-btn--ghost" type="submit">Save note</button>
                </form>
            </div>
        </section>
    </div>

    <aside>
        <section class="panel">
            <header class="panel__head"><div><h2>Pipeline status</h2><p>Update after each contact</p></div></header>
            <form class="admin-form__body" action="<?= url('/admin/inquiries/' . $row['id'] . '/update') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="note" value="<?= e($row['note']) ?>">
                <div class="status-options">
                    <?php foreach ($labels as $key => $label): ?>
                        <label class="status-option">
                            <input type="radio" name="status" value="<?= e($key) ?>"<?= $row['status'] === $key ? ' checked' : '' ?>>
                            <span class="status status--<?= e($key) ?>"><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Update status</button>
            </form>
        </section>

        <section class="panel">
            <header class="panel__head"><div><h2>Market context</h2><p>Captured for GEO routing</p></div></header>
            <div class="admin-form__body">
                <div class="admin-meta admin-meta--stack">
                    <div><span>Detected country</span><strong class="mono"><?= e($row['ip_country']) ?></strong></div>
                    <div><span>UI language</span><strong><?= e(strtoupper($row['lang'])) ?></strong></div>
                    <div><span>Currency shown</span><strong class="mono"><?= e($row['currency']) ?></strong></div>
                    <div><span>Attribution</span><strong><?= e($row['source']) ?><?= $row['utm'] ? ' / ' . e($row['utm']) : '' ?></strong></div>
                </div>
                <p class="admin-hint">Reply in the buyer's language and quote in the currency they were shown. This is the single biggest lift in cross-border reply rates.</p>
            </div>
        </section>
    </aside>
</div>
