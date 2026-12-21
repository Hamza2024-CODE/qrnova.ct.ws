<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var array<string, int|float> $metrics */
/** @var array<string, mixed> $health */
/** @var array<int, array<string, mixed>> $pendingQueue */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'مركز تحكم المطور (Super Admin)' : ($isFr ? 'Console Super Admin' : 'Super Admin Control Center'),
    'sub' => $isAr ? 'إحصائيات المنصة الحيّة، مراجعة مدفوعات بريدي موب، وصحة الاستضافة.' : ($isFr ? 'Statistiques en direct, paiements BaridiMob et santé système.' : 'Live platform metrics, BaridiMob review queue, and runtime health.'),
    'review' => $isAr ? 'مراجعة المدفوعات' : ($isFr ? 'Paiements en attente' : 'Review Payments'),
    'pdf' => $isAr ? 'تقرير PDF' : 'Download PDF Report',
    'users' => $isAr ? 'المستخدمون المسجلون' : ($isFr ? 'Utilisateurs' : 'Registered Users'),
    'paid' => $isAr ? 'الاشتراكات المدفوعة' : ($isFr ? 'Abonnés payants' : 'Paid Subscriptions'),
    'pend' => $isAr ? 'مدفوعات قيد المراجعة' : ($isFr ? 'En attente' : 'Pending Payments'),
    'rev' => $isAr ? 'الإيرادات المؤكدة (د.ج)' : ($isFr ? 'Revenus vérifiés (DZD)' : 'Verified Revenue (DZD)'),
    'qr' => $isAr ? 'رموز QR' : 'QR Codes',
    'dyn' => $isAr ? 'QR ديناميكي' : ($isFr ? 'QR dynamiques' : 'Dynamic QR'),
    'scans' => $isAr ? 'عمليات المسح' : ($isFr ? 'Scans' : 'QR Scans'),
    'bar' => $isAr ? 'الباركود' : ($isFr ? 'Codes-barres' : 'Barcodes'),
    'health_t' => $isAr ? 'صحة التطبيق والاستضافة' : ($isFr ? 'Santé système' : 'Application & Hosting Health'),
    'queue_t' => $isAr ? 'طلبات الدفع المعلّقة' : ($isFr ? 'File d’attente paiements' : 'Pending Payment Queue'),
    'queue_empty' => $isAr ? 'لا توجد مدفوعات معلّقة حالياً.' : ($isFr ? 'Aucun paiement en attente.' : 'No pending payments.'),
];
?>
<section class="qn-welcome-banner qn-mb-16" style="background:linear-gradient(135deg, rgba(13,21,39,0.92), rgba(0,150,136,0.88));">
    <div>
        <span class="qn-badge" style="background:rgba(255,255,255,0.18); color:#FFFFFF;"><?= Icon::svg('shield', 14) ?> Super Admin</span>
        <h1 class="qn-mt-0 qn-mb-0" style="margin-top:8px; font-size:clamp(1.35rem,2.4vw,1.8rem); color:#FFFFFF;"><?= e($t['title']) ?></h1>
        <p style="margin:6px 0 0; color:rgba(255,255,255,0.86); font-size:0.92rem;"><?= e($t['sub']) ?></p>
    </div>
    <div class="qn-actions-inline">
        <a class="qn-btn qn-btn--sm" style="background:#FFFFFF; color:#0D1527 !important;" href="<?= e($router->route('admin.payments')) ?>">
            <?= Icon::svg('credit-card', 16) ?> <?= e($t['review']) ?> (<?= (int) ($metrics['pending_payments'] ?? 0) ?>)
        </a>
        <a class="qn-btn qn-btn--teal qn-btn--sm" href="<?= e($router->route('admin.export.pdf')) ?>">
            <?= Icon::svg('download', 16) ?> <?= e($t['pdf']) ?>
        </a>
    </div>
</section>

<div class="qn-grid qn-grid--4 qn-mb-16">
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('users', 20) ?></div><div><span class="qn-card__label"><?= e($t['users']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['users_total'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--teal" style="margin:0;"><?= Icon::svg('sparkles', 20) ?></div><div><span class="qn-card__label"><?= e($t['paid']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['subs_paid'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--violet" style="margin:0;"><?= Icon::svg('clock', 20) ?></div><div><span class="qn-card__label"><?= e($t['pend']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['pending_payments'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--teal" style="margin:0;"><?= Icon::svg('credit-card', 20) ?></div><div><span class="qn-card__label"><?= e($t['rev']) ?></span><strong class="qn-card__value"><?= number_format((float) ($metrics['verified_revenue'] ?? 0), 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('qr', 20) ?></div><div><span class="qn-card__label"><?= e($t['qr']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['qr_total'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--teal" style="margin:0;"><?= Icon::svg('link', 20) ?></div><div><span class="qn-card__label"><?= e($t['dyn']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['qr_dynamic'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--violet" style="margin:0;"><?= Icon::svg('activity', 20) ?></div><div><span class="qn-card__label"><?= e($t['scans']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['qr_scans'] ?? 0) ?></strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('barcode', 20) ?></div><div><span class="qn-card__label"><?= e($t['bar']) ?></span><strong class="qn-card__value"><?= (int) ($metrics['barcodes_total'] ?? 0) ?></strong></div></div>
</div>

<div class="qn-grid qn-grid--2">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.08rem;"><?= e($t['health_t']) ?></h2>
        <div class="qn-kv-list">
            <div class="qn-kv-row"><span class="qn-muted">PHP Version</span><strong><?= e((string) ($health['php_version'] ?? PHP_VERSION)) ?></strong></div>
            <div class="qn-kv-row"><span class="qn-muted">Storage Profile</span><strong><?= e((string) ($health['storage']['deployment_profile'] ?? 'infinityfree')) ?></strong></div>
            <div class="qn-kv-row"><span class="qn-muted">Direct User Uploads</span><strong><?= !empty($health['storage']['effective_user_uploads']) ? 'Enabled' : 'Disabled (Policy)' ?></strong></div>
            <div class="qn-kv-row"><span class="qn-muted">Cron Jobs</span><strong><?= !empty($health['storage']['cron_supported']) ? 'Supported' : 'Manual Maintenance' ?></strong></div>
        </div>
    </section>
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.08rem;"><?= e($t['queue_t']) ?></h2>
        <?php if (empty($pendingQueue)): ?>
            <p class="qn-muted qn-mb-0"><?= e($t['queue_empty']) ?></p>
        <?php else: ?>
            <ul class="qn-activity-list">
                <?php foreach ($pendingQueue as $p): ?>
                    <li>
                        <span class="qn-activity-dot"><?= Icon::svg('credit-card', 14) ?></span>
                        <div>
                            <strong><?= e((string) $p['order_reference']) ?></strong> — <?= e((string) $p['user_email']) ?>
                            <div><code dir="ltr"><?= e((string) $p['transaction_reference']) ?></code></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
