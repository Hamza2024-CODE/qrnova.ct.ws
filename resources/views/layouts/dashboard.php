<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Config $config */
/** @var \App\Core\Session $session */
/** @var string $title */
/** @var string $content */
use App\Helpers\Csrf;
use App\Helpers\Icon;
use App\Helpers\Url;

$basePath = (string) $config->get('app.base_path', '');
$csrf = new Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$isAdmin = in_array((string) $session->get('auth_user_role', ''), ['super_admin', 'admin', 'support_agent'], true);
$userName = (string) $session->get('auth_user_name', 'User');
$userInitial = mb_strtoupper(mb_substr(trim($userName) !== '' ? trim($userName) : 'Q', 0, 1, 'UTF-8'), 'UTF-8');
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$currentPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/dashboard'), PHP_URL_PATH) ?? '/dashboard');
$isActive = static function (string $routeUrl, bool $exact = false) use ($currentPath): string {
    $path = (string) (parse_url($routeUrl, PHP_URL_PATH) ?? '');
    if ($exact) {
        return rtrim($currentPath, '/') === rtrim($path, '/') ? 'is-active' : '';
    }
    return ($path !== '' && strpos($currentPath, rtrim($path, '/')) === 0) ? 'is-active' : '';
};

$nav = [
    'g_workspace' => $isAr ? 'مساحة العمل' : ($isFr ? 'Espace de travail' : 'Workspace'),
    'g_account' => $isAr ? 'الحساب والفوترة' : ($isFr ? 'Compte & Facturation' : 'Account'),
    'g_admin' => $isAr ? 'الإدارة' : ($isFr ? 'Administration' : 'Administration'),
    'overview' => $isAr ? 'نظرة عامة' : ($isFr ? 'Aperçu' : 'Overview'),
    'pdf_qr' => $isAr ? 'PDF ← رمز QR' : 'PDF → QR Code',
    'qr_studio' => $isAr ? 'استوديو QR' : ($isFr ? 'Studio QR' : 'QR Studio'),
    'my_qr' => $isAr ? 'رموز QR الخاصة بي' : ($isFr ? 'Mes QR Codes' : 'My QR Codes'),
    'barcode' => $isAr ? 'استوديو الباركود' : ($isFr ? 'Studio Codes-barres' : 'Barcode Studio'),
    'files' => $isAr ? 'ملفاتي' : ($isFr ? 'Mes fichiers' : 'My Files'),
    'analytics' => $isAr ? 'الإحصائيات' : ($isFr ? 'Statistiques' : 'Analytics'),
    'billing' => $isAr ? 'الخطط وبريدي موب' : ($isFr ? 'Plans & BaridiMob' : 'Plans & BaridiMob'),
    'notif' => $isAr ? 'الإشعارات والدعم' : ($isFr ? 'Notifications & Support' : 'Notifications & Support'),
    'profile' => $isAr ? 'الحساب والأمان' : ($isFr ? 'Profil & Sécurité' : 'Profile & Security'),
    'admin' => $isAr ? 'لوحة تحكم المطور' : ($isFr ? 'Console Super Admin' : 'Super Admin Panel'),
    'm_home' => $isAr ? 'الرئيسية' : ($isFr ? 'Accueil' : 'Home'),
    'm_qr' => 'QR',
    'm_pdf' => 'PDF',
    'm_plans' => $isAr ? 'الخطط' : ($isFr ? 'Plans' : 'Plans'),
    'm_profile' => $isAr ? 'حسابي' : ($isFr ? 'Profil' : 'Profile'),
];
?>
<!doctype html>
<html lang="<?= e($loc) ?>" dir="<?= e($translator->direction()) ?>" data-theme="light" data-sw-url="<?= e(Url::to('sw.js', $basePath)) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1455A0">
    <?= $csrf->metaTag() ?>
    <title><?= e($title ?? $translator->trans('app.dashboard_title')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="apple-touch-icon" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="manifest" href="<?= e(Url::to('manifest.webmanifest', $basePath)) ?>?v=5" crossorigin="use-credentials">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=5">
</head>
<body class="qn-body">
<div class="qn-sidebar-backdrop" id="qn-sidebar-backdrop"></div>
<div class="qn-shell">
    <aside class="qn-sidebar" id="qn-sidebar">
        <div class="qn-sidebar__brand">
            <a href="<?= e($router->route('home')) ?>" class="qn-brand">
                <span class="qn-brand__mark"><?= Icon::svg('qr', 19) ?></span>
                <span>QRNova</span>
            </a>
        </div>
        <nav class="qn-sidebar__nav">
            <span class="qn-sidebar__group"><?= e($nav['g_workspace']) ?></span>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.home'), true) ?>" href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('home', 18) ?> <span><?= e($nav['overview']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.pdf_qr')) ?>" href="<?= e($router->route('dashboard.pdf_qr')) ?>"><?= Icon::svg('file', 18) ?> <span><?= e($nav['pdf_qr']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.qr.studio')) ?>" href="<?= e($router->route('dashboard.qr.studio')) ?>"><?= Icon::svg('plus', 18) ?> <span><?= e($nav['qr_studio']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.qr.list'), true) ?>" href="<?= e($router->route('dashboard.qr.list')) ?>"><?= Icon::svg('qr', 18) ?> <span><?= e($nav['my_qr']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.barcode.studio')) ?>" href="<?= e($router->route('dashboard.barcode.studio')) ?>"><?= Icon::svg('barcode', 18) ?> <span><?= e($nav['barcode']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.files')) ?>" href="<?= e($router->route('dashboard.files')) ?>"><?= Icon::svg('folder', 18) ?> <span><?= e($nav['files']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.analytics')) ?>" href="<?= e($router->route('dashboard.analytics')) ?>"><?= Icon::svg('chart', 18) ?> <span><?= e($nav['analytics']) ?></span></a>

            <span class="qn-sidebar__group"><?= e($nav['g_account']) ?></span>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.billing')) ?>" href="<?= e($router->route('dashboard.billing')) ?>"><?= Icon::svg('credit-card', 18) ?> <span><?= e($nav['billing']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.notifications')) ?>" href="<?= e($router->route('dashboard.notifications')) ?>"><?= Icon::svg('bell', 18) ?> <span><?= e($nav['notif']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('dashboard.profile')) ?>" href="<?= e($router->route('dashboard.profile')) ?>"><?= Icon::svg('user', 18) ?> <span><?= e($nav['profile']) ?></span></a>

            <?php if ($isAdmin): ?>
                <span class="qn-sidebar__group"><?= e($nav['g_admin']) ?></span>
                <a class="qn-sidebar__link" href="<?= e($router->route('admin.home')) ?>"><?= Icon::svg('shield', 18) ?> <span><?= e($nav['admin']) ?></span></a>
            <?php endif; ?>
        </nav>
        <div class="qn-sidebar__foot">
            <form method="post" action="<?= e($router->route('logout')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm qn-btn--block">
                    <?= Icon::svg('logout', 16) ?> <?= e($translator->trans('site.logout')) ?>
                </button>
            </form>
        </div>
    </aside>

    <div class="qn-shell__body">
        <header class="qn-topbar">
            <div class="qn-topbar__user">
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-mobile-toggle qn-icon-btn" id="qn-sidebar-toggle" aria-label="Menu">
                    <?= Icon::svg('menu', 18) ?>
                </button>
                <a href="<?= e($router->route('dashboard.profile')) ?>" class="qn-topbar__profile-link" title="<?= e($nav['profile']) ?>">
                    <span class="qn-avatar-chip"><?= e($userInitial) ?></span>
                    <strong class="qn-topbar__name"><?= e($userName) ?></strong>
                </a>
            </div>
            <div class="qn-actions-inline" style="flex-wrap:nowrap;">
                <div class="qn-lang-switcher">
                    <?php foreach (['ar', 'fr', 'en'] as $code): ?>
                        <a href="<?= e($router->route('locale.switch', ['locale' => $code])) ?>?redirect=<?= e(urlencode($currentPath)) ?>"
                           class="qn-lang-link <?= $loc === $code ? 'is-active' : '' ?>"><?= e(strtoupper($code)) ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-icon-btn" id="qn-theme-toggle" aria-label="<?= e($translator->trans('app.theme_toggle')) ?>">
                    <?= Icon::svg('moon', 16) ?>
                </button>
            </div>
        </header>

        <main class="qn-content">
            <?= $content ?>
        </main>
    </div>
</div>

<nav class="qn-bottom-nav" aria-label="Mobile navigation">
    <a class="<?= $isActive($router->route('dashboard.home'), true) ?>" href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('home', 19) ?><span><?= e($nav['m_home']) ?></span></a>
    <a class="<?= $isActive($router->route('dashboard.pdf_qr')) ?>" href="<?= e($router->route('dashboard.pdf_qr')) ?>"><?= Icon::svg('file', 19) ?><span><?= e($nav['m_pdf']) ?></span></a>
    <a class="<?= $isActive($router->route('dashboard.qr.studio')) ?>" href="<?= e($router->route('dashboard.qr.studio')) ?>"><?= Icon::svg('qr', 19) ?><span><?= e($nav['m_qr']) ?></span></a>
    <a class="<?= $isActive($router->route('dashboard.billing')) ?>" href="<?= e($router->route('dashboard.billing')) ?>"><?= Icon::svg('credit-card', 19) ?><span><?= e($nav['m_plans']) ?></span></a>
    <a class="<?= $isActive($router->route('dashboard.profile')) ?>" href="<?= e($router->route('dashboard.profile')) ?>"><?= Icon::svg('user', 19) ?><span><?= e($nav['m_profile']) ?></span></a>
</nav>
<script src="<?= e(Url::asset('js/app.js', $basePath)) ?>?v=5" defer></script>
</body>
</html>
