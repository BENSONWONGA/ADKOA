<?php
/** @var array $rows */
/** @var string $status */
/** @var string $q */
/** @var array $counts */
$labels = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'];
$total = array_sum($counts);
?>
<div class="admin-actions-bar">
    <div class="tabs">
        <a class="tab<?= $status === '' ? ' is-active' : '' ?>" href="<?= url('/admin/inquiries') ?>">All <span><?= $total ?></span></a>
        <?php foreach ($labels as $key => $label): ?>
            <a class="tab<?= $status === $key ? ' is-active' : '' ?>" href="<?= url('/admin/inquiries?status=' . $key) ?>"><?= e($label) ?> <span><?= (int) ($counts[$key] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </div>
    <a class="admin-btn admin-btn--ghost" href="<?= url('/admin/inquiries/export') ?>">Export CSV ↓</a>
</div>

<div class="admin-actions-bar admin-actions-bar--sub">
    <form class="admin-search" action="<?= url('/admin/inquiries') ?>" method="get">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, company, email or message…">
        <button class="admin-btn admin-btn--ghost" type="submit">Search</button>
    </form>
    <p class="admin-hint">Every inquiry stores the detected market, browser language and display currency at submission time.</p>
</div>

<section class="panel">
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr><th>Contact</th><th>Market</th><th>Request</th><th>Source</th><th>Status</th><th>Received</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a class="table-strong" href="<?= url('/admin/inquiries/' . $row['id']) ?>"><?= e($row['name']) ?></a>
                            <span class="table-sub"><?= e($row['company'] ?: '—') ?> · <?= e($row['email']) ?></span>
                        </td>
                        <td>
                            <span><?= e($row['country'] ?: $row['ip_country']) ?></span>
                            <span class="table-sub mono">IP <?= e($row['ip_country']) ?> · <?= e(strtoupper($row['lang'])) ?> · <?= e($row['currency']) ?></span>
                        </td>
                        <td>
                            <span><?= e($row['product_name'] ?: 'General inquiry') ?></span>
                            <span class="table-sub mono"><?= e($row['quantity'] ?: 'Qty not stated') ?></span>
                        </td>
                        <td><span class="source-tag"><?= e($row['source']) ?></span></td>
                        <td><span class="status status--<?= e($row['status']) ?>"><?= e($labels[$row['status']] ?? $row['status']) ?></span></td>
                        <td class="mono table-date"><?= e(format_date($row['created_at'], 'M j, H:i')) ?></td>
                        <td><a class="row-action" href="<?= url('/admin/inquiries/' . $row['id']) ?>">Open →</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="table-empty">No inquiries match this filter.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
