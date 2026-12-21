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
?>
<!doctype html>
<html lang="<?= e($translator->locale()) ?>" dir="<?= e($translator->direction()) ?>" data-theme="light" data-sw-url="<?= e(Url::to('sw.js', $basePath)) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1455A0">
    <?= $csrf->metaTag() ?>
    <title><?= e($title ?? $translator->trans('app.dashboard_title')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="apple-touch-icon" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="manifest" href="<?= e(Url::to('manifest.webmanifest', $basePath)) ?>?v=3" crossorigin="use-credentials">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=3">
</head>
<body class="qn-body">
<div class="qn-shell">
    <aside class="qn-sidebar" id="qn-sidebar">
        <div class="qn-sidebar__brand">
            <a href="<?= e($router->route('home')) ?>" class="qn-brand">
                <span class="qn-brand__mark"><?= Icon::svg('qr', 20) ?></span>
                <span>QRNova</span>
            </a>
        </div>
        <nav class="qn-sidebar__nav">
            <span class="qn-sidebar__group">Workspace</span>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('home') ?> Overview</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.pdf_qr')) ?>"><?= Icon::svg('file') ?> PDF &rarr; QR Code</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.qr.studio')) ?>"><?= Icon::svg('plus') ?> QR Studio</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.qr.list')) ?>"><?= Icon::svg('qr') ?> My QR Codes</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.barcode.studio')) ?>"><?= Icon::svg('barcode') ?> Barcode Studio</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.files')) ?>"><?= Icon::svg('folder') ?> My Files</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.analytics')) ?>"><?= Icon::svg('chart') ?> Analytics</a>

            <span class="qn-sidebar__group">Account</span>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.billing')) ?>"><?= Icon::svg('credit-card') ?> Plans &amp; BaridiMob</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.notifications')) ?>"><?= Icon::svg('bell') ?> Notifications &amp; Support</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.profile')) ?>"><?= Icon::svg('user') ?> Profile &amp; Security</a>
            <?php if ($isAdmin): ?>
                <span class="qn-sidebar__group">Administration</span>
                <a class="qn-sidebar__link" href="<?= e($router->route('admin.home')) ?>"><?= Icon::svg('shield') ?> Super Admin Panel</a>
            <?php endif; ?>
        </nav>
        <div style="padding:12px; border-top:1px solid var(--qn-border);">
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
            <div class="qn-actions-inline">
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-mobile-toggle" id="qn-sidebar-toggle" aria-label="Menu">
                    <?= Icon::svg('menu', 18) ?>
                </button>
                <strong><?= e((string) $session->get('auth_user_name', 'User')) ?></strong>
            </div>
            <div class="qn-actions-inline">
                <div class="qn-lang-switcher">
                    <?php foreach (['ar', 'fr', 'en'] as $code): ?>
                        <a href="<?= e($router->route('locale.switch', ['locale' => $code])) ?>"
                           class="qn-lang-link <?= $translator->locale() === $code ? 'is-active' : '' ?>"><?= e(strtoupper($code)) ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm" id="qn-theme-toggle" aria-label="Theme">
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
    <a href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('home', 18) ?><span>Home</span></a>
    <a href="<?= e($router->route('dashboard.qr.studio')) ?>"><?= Icon::svg('qr', 18) ?><span>QR</span></a>
    <a href="<?= e($router->route('dashboard.barcode.studio')) ?>"><?= Icon::svg('barcode', 18) ?><span>Barcode</span></a>
    <a href="<?= e($router->route('dashboard.billing')) ?>"><?= Icon::svg('credit-card', 18) ?><span>Plans</span></a>
    <a href="<?= e($router->route('dashboard.profile')) ?>"><?= Icon::svg('user', 18) ?><span>Profile</span></a>
</nav>
<script src="<?= e(Url::asset('js/app.js', $basePath)) ?>?v=3" defer></script>
</body>
</html>
