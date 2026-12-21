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
?>
<!doctype html>
<html lang="<?= e($translator->locale()) ?>" dir="<?= e($translator->direction()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $csrf->metaTag() ?>
    <title><?= e($title ?? $translator->trans('app.admin_title')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=3">
</head>
<body class="qn-body">
<div class="qn-shell">
    <aside class="qn-sidebar" id="qn-sidebar">
        <div class="qn-sidebar__brand">
            <a href="<?= e($router->route('admin.home')) ?>" class="qn-brand">
                <span class="qn-brand__mark"><?= Icon::svg('shield', 20) ?></span>
                <span>QRNova Admin</span>
            </a>
        </div>
        <nav class="qn-sidebar__nav">
            <span class="qn-sidebar__group">Control Center</span>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.home')) ?>"><?= Icon::svg('activity') ?> Overview</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.users')) ?>"><?= Icon::svg('users') ?> Users &amp; Roles</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.payments')) ?>"><?= Icon::svg('credit-card') ?> Payment Verification</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.catalog')) ?>"><?= Icon::svg('qr') ?> QR &amp; Barcode Catalog</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.settings')) ?>"><?= Icon::svg('settings') ?> Settings &amp; Audit</a>

            <span class="qn-sidebar__group">Exports</span>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'users'])) ?>"><?= Icon::svg('download') ?> Users CSV</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'payments'])) ?>"><?= Icon::svg('download') ?> Payments CSV</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'qr'])) ?>"><?= Icon::svg('download') ?> QR CSV</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.csv', ['type' => 'barcodes'])) ?>"><?= Icon::svg('download') ?> Barcodes CSV</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('admin.export.pdf')) ?>"><?= Icon::svg('file') ?> Report PDF</a>

            <span class="qn-sidebar__group">Links</span>
            <a class="qn-sidebar__link" href="<?= e($router->route('dashboard.home')) ?>"><?= Icon::svg('grid') ?> User Dashboard</a>
            <a class="qn-sidebar__link" href="<?= e($router->route('home')) ?>"><?= Icon::svg('globe') ?> Public Site</a>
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
                <span class="qn-badge qn-badge--primary"><?= e((string) $session->get('auth_user_role', 'admin')) ?></span>
                <strong><?= e((string) $session->get('auth_user_name', 'Administrator')) ?></strong>
            </div>
            <button type="button" class="qn-btn qn-btn--outline qn-btn--sm" id="qn-theme-toggle" aria-label="Theme">
                <?= Icon::svg('moon', 16) ?>
            </button>
        </header>

        <main class="qn-content">
            <?= $content ?>
        </main>
    </div>
</div>
<script src="<?= e(Url::asset('js/app.js', $basePath)) ?>" defer></script>
</body>
</html>
