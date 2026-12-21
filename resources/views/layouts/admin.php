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
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$currentPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin'), PHP_URL_PATH) ?? '/admin');
$isActive = static function (string $routeUrl, bool $exact = false) use ($currentPath): string {
    $path = (string) (parse_url($routeUrl, PHP_URL_PATH) ?? '');
    if ($exact) {
        return rtrim($currentPath, '/') === rtrim($path, '/') ? 'is-active' : '';
    }
    return ($path !== '' && strpos($currentPath, rtrim($path, '/')) === 0) ? 'is-active' : '';
};

$nav = [
    'g_ctrl' => $isAr ? 'مركز التحكم' : ($isFr ? 'Centre de contrôle' : 'Control Center'),
    'g_exp' => $isAr ? 'التقارير والتصدير' : ($isFr ? 'Exports' : 'Exports'),
    'g_links' => $isAr ? 'روابط سريعة' : ($isFr ? 'Liens' : 'Links'),
    'overview' => $isAr ? 'نظرة عامة' : ($isFr ? 'Aperçu' : 'Overview'),
    'users' => $isAr ? 'المستخدمون والصلاحيات' : ($isFr ? 'Utilisateurs & Rôles' : 'Users & Roles'),
    'payments' => $isAr ? 'مراجعة المدفوعات' : ($isFr ? 'Paiements BaridiMob' : 'Payment Verification'),
    'catalog' => $isAr ? 'سجل QR والباركود' : ($isFr ? 'Catalogue QR & Codes' : 'QR & Barcode Catalog'),
    'settings' => $isAr ? 'الإعدادات والتدقيق' : ($isFr ? 'Paramètres & Audit' : 'Settings & Audit'),
    'exp_u' => $isAr ? 'تصدير المستخدمين CSV' : 'Users CSV',
    'exp_p' => $isAr ? 'تصدير المدفوعات CSV' : 'Payments CSV',
    'exp_q' => $isAr ? 'تصدير رموز QR CSV' : 'QR CSV',
    'exp_b' => $isAr ? 'تصدير الباركود CSV' : 'Barcodes CSV',
    'exp_pdf' => $isAr ? 'تقرير المنصة PDF' : 'Report PDF',
    'user_dash' => $isAr ? 'لوحة المستخدم' : ($isFr ? 'Espace utilisateur' : 'User Dashboard'),
    'site' => $isAr ? 'الموقع العام' : ($isFr ? 'Site public' : 'Public Site'),
];
?>
<!doctype html>
<html lang="<?= e($loc) ?>" dir="<?= e($translator->direction()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $csrf->metaTag() ?>
    <title><?= e($title ?? $translator->trans('app.admin_title')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=5">
</head>
<body class="qn-body">
<div class="qn-sidebar-backdrop" id="qn-sidebar-backdrop"></div>
<div class="qn-shell">
    <aside class="qn-sidebar" id="qn-sidebar">
        <div class="qn-sidebar__brand">
            <a href="<?= e($router->route('admin.home')) ?>" class="qn-brand">
                <span class="qn-brand__mark" style="background:linear-gradient(135deg,#0D1527,#009688);"><?= Icon::svg('shield', 19) ?></span>
                <span>QRNova Admin</span>
            </a>
        </div>
        <nav class="qn-sidebar__nav">
            <span class="qn-sidebar__group"><?= e($nav['g_ctrl']) ?></span>
            <a class="qn-sidebar__link <?= $isActive($router->route('admin.home'), true) ?>" href="<?= e($router->route('admin.home')) ?>"><?= Icon::svg('activity', 18) ?> <span><?= e($nav['overview']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('admin.users')) ?>" href="<?= e($router->route('admin.users')) ?>"><?= Icon::svg('users', 18) ?> <span><?= e($nav['users']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('admin.payments')) ?>" href="<?= e($router->route('admin.payments')) ?>"><?= Icon::svg('credit-card', 18) ?> <span><?= e($nav['payments']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('admin.catalog')) ?>" href="<?= e($router->route('admin.catalog')) ?>"><?= Icon::svg('qr', 18) ?> <span><?= e($nav['catalog']) ?></span></a>
            <a class="qn-sidebar__link <?= $isActive($router->route('admin.settings')) ?>" href="<?= e($router->route('admin.settings')) ?>"><?= Icon::svg('settings', 18) ?> <span><?= e($nav['settings']) ?></span></a>

            <span class="qn-sidebar__group"><?= e($nav['g_exp']) ?></span>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'users'])) ?>"><?= Icon::svg('download', 17) ?> <span><?= e($nav['exp_u']) ?></span></a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'payments'])) ?>"><?= Icon::svg('download', 17) ?> <span><?= e($nav['exp_p']) ?></span></a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'qr'])) ?>"><?= Icon::svg('download', 17) ?> <span><?= e($nav['exp_q']) ?></span></a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'barcodes'])) ?>"><?= Icon::svg('download', 17) ?> <span><?= e($nav['exp_b']) ?></span></a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.pdf')) ?>"><?= Icon::svg('file', 17) ?> <span><?= e($nav['exp_pdf']) ?></span></a>

            <span class="qn-sidebar__group"><?= e($nav['g_links']) ?></span>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('grid', 17) ?> <span><?= e($nav['user_dash']) ?></span></a>
            <a class="qn-sidebar__link" href="<?= e($router->route('home')) ?>"><?= Icon::svg('globe', 17) ?> <span><?= e($nav['site']) ?></span></a>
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
                <span class="qn-badge qn-badge--teal"><?= e((string) $session->get('auth_user_role', 'admin')) ?></span>
                <strong class="qn-topbar__name"><?= e((string) $session->get('auth_user_name', 'Administrator')) ?></strong>
            </div>
            <div class="qn-actions-inline" style="flex-wrap:nowrap;">
                <div class="qn-lang-switcher">
                    <?php foreach (['ar', 'fr', 'en'] as $code): ?>
                        <a href="<?= e($router->route('locale.switch', ['locale' => $code])) ?>?redirect=<?= e(urlencode($currentPath)) ?>"
                           class="qn-lang-link <?= $loc === $code ? 'is-active' : '' ?>"><?= e(strtoupper($code)) ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-icon-btn" id="qn-theme-toggle" aria-label="Theme">
                    <?= Icon::svg('moon', 16) ?>
                </button>
            </div>
        </header>

        <main class="qn-content">
            <?= $content ?>
        </main>
    </div>
</div>
<script src="<?= e(Url::asset('js/app.js', $basePath)) ?>?v=5" defer></script>
</body>
</html>
