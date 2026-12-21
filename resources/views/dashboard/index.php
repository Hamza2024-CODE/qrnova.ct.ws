<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var array<string, int> $metrics */
/** @var array<string, mixed> $subscription */
/** @var array<string, mixed>|null $quota */
/** @var array<int, array<string, mixed>> $recentActivity */
/** @var array<int, array<string, mixed>> $recentPayments */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$userName = (string) $session->get('auth_user_name', 'User');

$totalQr = (int) ($metrics['total_qr'] ?? 0);
$activeDyn = (int) ($metrics['active_dynamic'] ?? 0);
$totalBarcodes = (int) ($metrics['total_barcodes'] ?? 0);
$totalScans = (int) ($metrics['total_scans'] ?? 0);
$qrLimit = max(1, (int) ($subscription['active_qr_limit'] ?? 10));
$usagePct = min(100, (int) round(($totalQr / $qrLimit) * 100));
$planSlug = (string) ($subscription['plan_slug'] ?? 'free');
$planLabel = $planSlug === 'free'
    ? ($isAr ? 'المجانية (Free)' : ($isFr ? 'Gratuit (Free)' : 'Free'))
    : (string) ($subscription['plan_name'] ?? 'Pro');
$statusLabel = ((string) ($subscription['status'] ?? 'active')) === 'active'
    ? ($isAr ? 'نشط' : ($isFr ? 'Actif' : 'Active'))
    : (string) ($subscription['status'] ?? 'active');

$t = [
    'welcome' => $isAr ? "مرحباً بك، {$userName}" : ($isFr ? "Bienvenue, {$userName}" : "Welcome back, {$userName}"),
    'welcome_sub' => $isAr
        ? 'أنشئ رموز QR احترافية وPDF ← QR وباركود معتمداً وتابع أداءك من مكان واحد.'
        : ($isFr ? 'Créez vos QR Codes, PDF → QR et codes-barres depuis un espace unifié.' : 'Create QR codes, PDF → QR, and barcodes, and track your performance in one place.'),
    'btn_pdf' => $isAr ? 'تحويل PDF ← QR' : 'PDF → QR',
    'btn_qr' => $isAr ? 'رمز QR جديد' : ($isFr ? 'Nouveau QR' : 'New QR'),
    'btn_bar' => $isAr ? 'باركود جديد' : ($isFr ? 'Nouveau code' : 'New Barcode'),
    'k_qr' => $isAr ? 'إجمالي رموز QR' : ($isFr ? 'Total QR Codes' : 'Total QR Codes'),
    'k_dyn' => $isAr ? 'QR ديناميكي نشط' : ($isFr ? 'QR dynamiques' : 'Active Dynamic QR'),
    'k_bar' => $isAr ? 'إجمالي الباركود' : ($isFr ? 'Total codes-barres' : 'Total Barcodes'),
    'k_scan' => $isAr ? 'إجمالي عمليات المسح' : ($isFr ? 'Total des scans' : 'Total Scans'),
    'quick_t' => $isAr ? 'أدوات سريعة' : ($isFr ? 'Outils rapides' : 'Quick Actions'),
    'q_pdf_t' => $isAr ? 'PDF إلى QR' : 'PDF → QR',
    'q_pdf_s' => $isAr ? 'كتالوجات، قوائم طعام، فواتير' : ($isFr ? 'Menus, catalogues, factures' : 'Menus, catalogs, invoices'),
    'q_qr_t' => $isAr ? 'استوديو QR' : ($isFr ? 'Studio QR' : 'QR Studio'),
    'q_qr_s' => $isAr ? '18 نوعاً وتصميم مخصّص' : ($isFr ? '18 types personnalisés' : '18 types & custom styles'),
    'q_bar_t' => $isAr ? 'استوديو الباركود' : ($isFr ? 'Codes-barres' : 'Barcode Studio'),
    'q_bar_s' => $isAr ? '10 معايير GS1 جاهزة للطباعة' : ($isFr ? '10 formats GS1' : '10 GS1 print standards'),
    'q_ana_t' => $isAr ? 'الإحصائيات' : ($isFr ? 'Statistiques' : 'Analytics'),
    'q_ana_s' => $isAr ? 'الأجهزة والمتصفحات والروابط' : ($isFr ? 'Appareils & navigateurs' : 'Devices & browsers'),
    'sub_t' => $isAr ? 'الاشتراك الحالي والاستهلاك' : ($isFr ? 'Abonnement & Utilisation' : 'Subscription & Usage'),
    'plan_lbl' => $isAr ? 'الخطة الحالية' : ($isFr ? 'Plan actuel' : 'Current Plan'),
    'qr_used' => $isAr ? 'استهلاك رموز QR' : ($isFr ? 'QR utilisés' : 'QR Codes Used'),
    'expires' => $isAr ? 'تاريخ الانتهاء' : ($isFr ? 'Expiration' : 'Expires (UTC)'),
    'no_exp' => $isAr ? 'مفتوحة (مجانية)' : ($isFr ? 'Illimité (Gratuit)' : 'No expiry (Free)'),
    'manage_plan' => $isAr ? 'إدارة أو ترقية الخطة' : ($isFr ? 'Gérer ou mettre à niveau' : 'Manage / Upgrade Plan'),
    'act_t' => $isAr ? 'النشاط الأخير' : ($isFr ? 'Activité récente' : 'Recent Activity'),
    'act_empty' => $isAr ? 'لا يوجد نشاط مسجّل بعد. ابدأ بإنشاء أول رمز QR!' : ($isFr ? 'Aucune activité pour le moment.' : 'No activity yet. Create your first QR code!'),
    'pay_t' => $isAr ? 'آخر المدفوعات' : ($isFr ? 'Derniers paiements' : 'Recent Payments'),
    'quota_lbl' => $isAr ? 'سعة السياسة التخزينية' : ($isFr ? 'Quota politique' : 'Policy Quota'),
];
?>
<!-- Welcome Glass Hero -->
<section class="qn-welcome-banner qn-mb-16">
    <div>
        <span class="qn-badge" style="background:rgba(255,255,255,0.2); color:#FFFFFF;">
            <?= Icon::svg('sparkles', 14) ?> <?= e($planLabel) ?> · <?= e($statusLabel) ?>
        </span>
        <h1 class="qn-mt-0 qn-mb-0" style="margin-top:10px; font-size:clamp(1.35rem, 2.6vw, 1.9rem); font-weight:900; color:#FFFFFF;">
            <?= e($t['welcome']) ?>
        </h1>
        <p style="margin:6px 0 0; color:rgba(255,255,255,0.88); font-size:0.94rem; max-width:600px;">
            <?= e($t['welcome_sub']) ?>
        </p>
    </div>
    <div class="qn-actions-inline">
        <a href="<?= e($router->route('dashboard.pdf_qr')) ?>" class="qn-btn qn-btn--sm" style="background:#FFFFFF; color:#1455A0 !important;">
            <?= Icon::svg('file', 16) ?> <?= e($t['btn_pdf']) ?>
        </a>
        <a href="<?= e($router->route('dashboard.qr.studio')) ?>" class="qn-btn qn-btn--teal qn-btn--sm">
            <?= Icon::svg('plus', 16) ?> <?= e($t['btn_qr']) ?>
        </a>
        <a href="<?= e($router->route('dashboard.barcode.studio')) ?>" class="qn-btn qn-btn--sm" style="background:rgba(255,255,255,0.16); color:#FFFFFF !important; border:1px solid rgba(255,255,255,0.3);">
            <?= Icon::svg('barcode', 16) ?> <?= e($t['btn_bar']) ?>
        </a>
    </div>
</section>

<!-- 4 Clean KPI Cards -->
<div class="qn-grid qn-grid--4 qn-mb-16">
    <div class="qn-card qn-stat-card qn-card--hover">
        <div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('qr', 22) ?></div>
        <div>
            <span class="qn-card__label"><?= e($t['k_qr']) ?></span>
            <strong class="qn-card__value"><?= number_format($totalQr) ?></strong>
        </div>
    </div>
    <div class="qn-card qn-stat-card qn-card--hover">
        <div class="qn-stat-icon qn-stat-icon--teal" style="margin:0;"><?= Icon::svg('link', 22) ?></div>
        <div>
            <span class="qn-card__label"><?= e($t['k_dyn']) ?></span>
            <strong class="qn-card__value"><?= number_format($activeDyn) ?></strong>
        </div>
    </div>
    <div class="qn-card qn-stat-card qn-card--hover">
        <div class="qn-stat-icon qn-stat-icon--violet" style="margin:0;"><?= Icon::svg('barcode', 22) ?></div>
        <div>
            <span class="qn-card__label"><?= e($t['k_bar']) ?></span>
            <strong class="qn-card__value"><?= number_format($totalBarcodes) ?></strong>
        </div>
    </div>
    <div class="qn-card qn-stat-card qn-card--hover">
        <div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('activity', 22) ?></div>
        <div>
            <span class="qn-card__label"><?= e($t['k_scan']) ?></span>
            <strong class="qn-card__value"><?= number_format($totalScans) ?></strong>
        </div>
    </div>
</div>

<!-- Quick Tools -->
<h2 style="font-size:1.05rem; margin:22px 0 12px; font-weight:800;"><?= e($t['quick_t']) ?></h2>
<div class="qn-grid qn-grid--4 qn-mb-16">
    <a href="<?= e($router->route('dashboard.pdf_qr')) ?>" class="qn-cat-tile qn-cat-tile--teal qn-card--hover" style="text-decoration:none; color:inherit;">
        <div class="qn-stat-icon qn-stat-icon--teal" style="margin-bottom:2px;"><?= Icon::svg('file', 20) ?></div>
        <strong style="font-size:1rem;"><?= e($t['q_pdf_t']) ?></strong>
        <span class="qn-muted" style="font-size:0.84rem;"><?= e($t['q_pdf_s']) ?></span>
    </a>
    <a href="<?= e($router->route('dashboard.qr.studio')) ?>" class="qn-cat-tile qn-cat-tile--blue qn-card--hover" style="text-decoration:none; color:inherit;">
        <div class="qn-stat-icon" style="margin-bottom:2px;"><?= Icon::svg('qr', 20) ?></div>
        <strong style="font-size:1rem;"><?= e($t['q_qr_t']) ?></strong>
        <span class="qn-muted" style="font-size:0.84rem;"><?= e($t['q_qr_s']) ?></span>
    </a>
    <a href="<?= e($router->route('dashboard.barcode.studio')) ?>" class="qn-cat-tile qn-cat-tile--violet qn-card--hover" style="text-decoration:none; color:inherit;">
        <div class="qn-stat-icon qn-stat-icon--violet" style="margin-bottom:2px;"><?= Icon::svg('barcode', 20) ?></div>
        <strong style="font-size:1rem;"><?= e($t['q_bar_t']) ?></strong>
        <span class="qn-muted" style="font-size:0.84rem;"><?= e($t['q_bar_s']) ?></span>
    </a>
    <a href="<?= e($router->route('dashboard.analytics')) ?>" class="qn-cat-tile qn-cat-tile--sky qn-card--hover" style="text-decoration:none; color:inherit;">
        <div class="qn-stat-icon" style="margin-bottom:2px;"><?= Icon::svg('chart', 20) ?></div>
        <strong style="font-size:1rem;"><?= e($t['q_ana_t']) ?></strong>
        <span class="qn-muted" style="font-size:0.84rem;"><?= e($t['q_ana_s']) ?></span>
    </a>
</div>

<!-- Subscription Usage & Recent Activity -->
<div class="qn-grid qn-grid--2">
    <section class="qn-card" style="display:flex; flex-direction:column;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:14px;">
            <h2 class="qn-mt-0 qn-mb-0" style="font-size:1.08rem;"><?= e($t['sub_t']) ?></h2>
            <span class="qn-badge qn-badge--success"><?= e($statusLabel) ?></span>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:6px;">
            <span class="qn-muted" style="font-size:0.88rem;"><?= e($t['plan_lbl']) ?></span>
            <strong style="font-size:1.05rem; color:var(--qn-primary);"><?= e($planLabel) ?></strong>
        </div>

        <div style="display:flex; justify-content:space-between; font-size:0.86rem; margin-top:10px; margin-bottom:6px;">
            <span class="qn-muted"><?= e($t['qr_used']) ?></span>
            <strong><?= $totalQr ?> / <?= $qrLimit ?> (<?= $usagePct ?>%)</strong>
        </div>
        <div class="qn-progress" role="progressbar" aria-valuenow="<?= $usagePct ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="qn-progress__fill" style="width:<?= $usagePct ?>%;"></div>
        </div>

        <div class="qn-kv-list qn-mt-16" style="flex:1;">
            <div class="qn-kv-row">
                <span class="qn-muted"><?= e($t['quota_lbl']) ?></span>
                <strong><?= round(((int) ($quota['allocated_bytes'] ?? 104857600)) / 1048576) ?> MB</strong>
            </div>
            <div class="qn-kv-row">
                <span class="qn-muted"><?= e($t['expires']) ?></span>
                <strong><?= e((string) ($subscription['ends_at'] ?? $t['no_exp'])) ?></strong>
            </div>
        </div>

        <a href="<?= e($router->route('dashboard.billing')) ?>" class="qn-btn qn-btn--primary qn-btn--sm qn-btn--block qn-mt-16">
            <?= Icon::svg('credit-card', 16) ?> <?= e($t['manage_plan']) ?>
        </a>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.08rem; margin-bottom:12px;"><?= e($t['act_t']) ?></h2>
        <?php if (empty($recentActivity)): ?>
            <div class="qn-empty" style="padding:26px 12px;">
                <p class="qn-mb-0"><?= e($t['act_empty']) ?></p>
            </div>
        <?php else: ?>
            <ul class="qn-activity-list">
                <?php foreach ($recentActivity as $act): ?>
                    <li>
                        <span class="qn-activity-dot"><?= Icon::svg('activity', 14) ?></span>
                        <div style="min-width:0;">
                            <div style="font-size:0.9rem; font-weight:600;"><?= e((string) $act['description']) ?></div>
                            <small class="qn-muted"><?= e(substr((string) $act['created_at'], 0, 16)) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
