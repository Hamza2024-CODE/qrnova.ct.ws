<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var array<string, int|float> $metrics */
/** @var array<string, mixed> $health */
/** @var array<int, array<string, mixed>> $pendingQueue */
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0">Super Admin Control Center</h1>
    <div class="qn-actions-inline">
        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('admin.payments')) ?>">Review Payments (<?= (int) ($metrics['pending_payments'] ?? 0) ?>)</a>
        <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('admin.export.pdf')) ?>">Download PDF Report</a>
    </div>
</div>

<div class="qn-grid qn-grid--4 qn-mb-16">
    <div class="qn-card"><span class="qn-card__label">Registered Users</span><strong class="qn-card__value"><?= (int) ($metrics['users_total'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Paid Subscriptions</span><strong class="qn-card__value"><?= (int) ($metrics['subs_paid'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Pending Payments</span><strong class="qn-card__value"><?= (int) ($metrics['pending_payments'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Verified Revenue (DZD)</span><strong class="qn-card__value"><?= number_format((float) ($metrics['verified_revenue'] ?? 0), 2) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">QR Codes</span><strong class="qn-card__value"><?= (int) ($metrics['qr_total'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Dynamic QR</span><strong class="qn-card__value"><?= (int) ($metrics['qr_dynamic'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">QR Scans</span><strong class="qn-card__value"><?= (int) ($metrics['qr_scans'] ?? 0) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Barcodes</span><strong class="qn-card__value"><?= (int) ($metrics['barcodes_total'] ?? 0) ?></strong></div>
</div>

<div class="qn-grid qn-grid--2">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Application &amp; Hosting Health</h2>
        <p class="qn-muted">PHP Version: <strong><?= e((string) ($health['php_version'] ?? PHP_VERSION)) ?></strong></p>
        <p class="qn-muted">Storage Profile: <strong><?= e((string) ($health['storage']['deployment_profile'] ?? 'infinityfree')) ?></strong> (Uploads: <?= !empty($health['storage']['effective_user_uploads']) ? 'Enabled' : 'Disabled' ?>)</p>
        <p class="qn-muted qn-mb-0">Cron Supported: <strong><?= !empty($health['storage']['cron_supported']) ? 'Yes' : 'No (use manual maintenance)' ?></strong></p>
    </section>
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Pending Payment Queue</h2>
        <?php if (empty($pendingQueue)): ?><p class="qn-muted">No pending payments.</p>
        <?php else: foreach ($pendingQueue as $p): ?>
            <p><strong><?= e((string) $p['order_reference']) ?></strong> — <?= e((string) $p['user_email']) ?> — <code><?= e((string) $p['transaction_reference']) ?></code></p>
        <?php endforeach; endif; ?>
    </section>
</div>
