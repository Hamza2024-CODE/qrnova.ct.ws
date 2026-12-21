<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var array<string, int> $metrics */
/** @var array<string, mixed> $subscription */
/** @var array<string, mixed>|null $quota */
/** @var array<int, array<string, mixed>> $recentActivity */
/** @var array<int, array<string, mixed>> $recentPayments */
/** @var array<string, mixed> $storageCapabilities */
use App\Helpers\Icon;
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0">Dashboard Overview</h1>
    <div class="qn-actions-inline">
        <a href="<?= e($router->route('dashboard.qr.studio')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= Icon::svg('plus', 15) ?> New QR</a>
        <a href="<?= e($router->route('dashboard.barcode.studio')) ?>" class="qn-btn qn-btn--outline qn-btn--sm"><?= Icon::svg('barcode', 15) ?> New Barcode</a>
    </div>
</div>

<div class="qn-grid qn-grid--4 qn-mb-16">
    <div class="qn-card">
        <div class="qn-stat-icon"><?= Icon::svg('qr', 20) ?></div>
        <span class="qn-card__label">Total QR Codes</span>
        <strong class="qn-card__value"><?= (int) ($metrics['total_qr'] ?? 0) ?></strong>
    </div>
    <div class="qn-card">
        <div class="qn-stat-icon"><?= Icon::svg('link', 20) ?></div>
        <span class="qn-card__label">Active Dynamic QR</span>
        <strong class="qn-card__value"><?= (int) ($metrics['active_dynamic'] ?? 0) ?></strong>
    </div>
    <div class="qn-card">
        <div class="qn-stat-icon"><?= Icon::svg('barcode', 20) ?></div>
        <span class="qn-card__label">Total Barcodes</span>
        <strong class="qn-card__value"><?= (int) ($metrics['total_barcodes'] ?? 0) ?></strong>
    </div>
    <div class="qn-card">
        <div class="qn-stat-icon"><?= Icon::svg('activity', 20) ?></div>
        <span class="qn-card__label">Total Scans</span>
        <strong class="qn-card__value"><?= (int) ($metrics['total_scans'] ?? 0) ?></strong>
    </div>
</div>

<div class="qn-grid qn-grid--2">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Current Subscription &amp; Quota Metadata</h2>
        <p>Plan: <strong><?= e((string) ($subscription['plan_name'] ?? 'Free')) ?></strong>
            <?= $view->component('badge', ['label' => (string) ($subscription['status'] ?? 'active'), 'variant' => 'success']) ?>
        </p>
        <p class="qn-muted">Active QR Limit: <?= (int) ($subscription['active_qr_limit'] ?? 10) ?></p>
        <p class="qn-muted">Quota Policy Metadata: <?= round(((int) ($quota['allocated_bytes'] ?? 104857600)) / 1048576) ?> MB allocated (uploads: <?= !empty($storageCapabilities['effective_user_uploads']) ? 'enabled' : 'disabled on InfinityFree' ?>)</p>
        <p class="qn-muted">Expires (UTC): <?= e((string) ($subscription['ends_at'] ?? 'No expiry (Free)')) ?></p>
        <a href="<?= e($router->route('dashboard.billing')) ?>" class="qn-btn qn-btn--outline qn-btn--sm">Manage Plan</a>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Recent Activity</h2>
        <?php if (empty($recentActivity)): ?>
            <p class="qn-muted">No recorded activity yet.</p>
        <?php else: ?>
            <ul class="qn-feature-list">
                <?php foreach ($recentActivity as $act): ?>
                    <li><?= Icon::svg('activity', 14) ?> <span><?= e((string) $act['description']) ?> <small class="qn-muted">(<?= e(substr((string) $act['created_at'], 0, 16)) ?>)</small></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
