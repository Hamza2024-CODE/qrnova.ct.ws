<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Config $config */
/** @var string $title */
/** @var string $content */
use App\Helpers\Icon;
use App\Helpers\Url;
$basePath = (string) $config->get('app.base_path', '');
?>
<!doctype html>
<html lang="<?= e($translator->locale()) ?>" dir="<?= e($translator->direction()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1455A0">
    <title><?= e($title ?? 'QRNova') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=3">
</head>
<body class="qn-body qn-body--centered">
    <main class="qn-auth-shell">
        <div style="text-align:center; margin-bottom:18px;">
            <a href="<?= e($router->route('home')) ?>" class="qn-brand">
                <span class="qn-brand__mark"><?= Icon::svg('qr', 20) ?></span>
                <span>QRNova</span>
            </a>
        </div>
        <?= $content ?>
        <div style="text-align:center; margin-top:14px;">
            <button type="button" class="qn-btn qn-btn--outline qn-btn--sm" id="qn-theme-toggle">
                <?= Icon::svg('moon', 15) ?> <?= e($translator->trans('app.theme_toggle')) ?>
            </button>
        </div>
    </main>
    <script src="<?= e(Url::asset('js/app.js', $basePath)) ?>" defer></script>
</body>
</html>
