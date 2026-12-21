<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Config $config */
/** @var \App\Core\Session $session */
/** @var string $title */
/** @var string $content */
use App\Helpers\Icon;
use App\Helpers\Url;

$basePath = (string) $config->get('app.base_path', '');
$currentLocale = $translator->locale();
$direction = $translator->direction();
$locales = (array) $config->get('app.locale.labels', ['ar' => 'AR', 'fr' => 'FR', 'en' => 'EN']);
$swUrl = Url::to('sw.js', $basePath);
$manifestUrl = Url::to('manifest.webmanifest', $basePath);
?>
<!doctype html>
<html lang="<?= e($currentLocale) ?>" dir="<?= e($direction) ?>" data-theme="light" data-sw-url="<?= e($swUrl) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1455A0">
    <meta name="description" content="<?= e($translator->trans('site.hero_desc')) ?>">
    <title><?= e($title ?? $translator->trans('app.name')) ?></title>
    <link rel="manifest" href="<?= e($manifestUrl) ?>">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>">
</head>
<body class="qn-body">
    <header class="qn-header">
        <div class="qn-container qn-header__inner">
            <a href="<?= e($router->route('home')) ?>" class="qn-brand">
                <span class="qn-brand__mark"><?= Icon::svg('qr', 20) ?></span>
                <span class="qn-brand__text"><?= e($translator->trans('app.name')) ?></span>
            </a>

            <nav class="qn-nav" aria-label="Main navigation">
                <a href="<?= e($router->route('home')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_home')) ?></a>
                <a href="<?= e($router->route('page.features')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_features')) ?></a>
                <a href="<?= e($router->route('pricing')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_pricing')) ?></a>
                <a href="<?= e($router->route('page.how-it-works')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_how')) ?></a>
                <a href="<?= e($router->route('page.faq')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_faq')) ?></a>
                <a href="<?= e($router->route('contact')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_contact')) ?></a>
            </nav>

            <div class="qn-header__actions">
                <div class="qn-lang-switcher" aria-label="<?= e($translator->trans('app.language')) ?>">
                    <?php foreach ($locales as $code => $label): ?>
                        <a href="<?= e($router->route('locale.switch', ['locale' => (string) $code])) ?>"
                           class="qn-lang-link <?= $currentLocale === $code ? 'is-active' : '' ?>"
                           hreflang="<?= e((string) $code) ?>"><?= e(strtoupper((string) $code)) ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="qn-btn qn-btn--outline qn-btn--sm" id="qn-theme-toggle" aria-label="<?= e($translator->trans('app.theme_toggle')) ?>">
                    <?= Icon::svg('moon', 16) ?>
                </button>
                <?php if ($session->has('auth_user_id')): ?>
                    <a href="<?= e($router->route('dashboard.home')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= e($translator->trans('site.nav_dashboard')) ?></a>
                <?php else: ?>
                    <a href="<?= e($router->route('login')) ?>" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($translator->trans('site.nav_login')) ?></a>
                    <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= e($translator->trans('site.nav_register')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="qn-main">
        <div class="qn-container">
            <?= $content ?>
        </div>
    </main>

    <footer class="qn-footer">
        <div class="qn-container">
            <div class="qn-footer__grid">
                <div>
                    <h3 class="qn-footer__title"><?= e($translator->trans('app.name')) ?></h3>
                    <p class="qn-muted"><?= e($translator->trans('app.tagline')) ?></p>
                </div>
                <div>
                    <h4 class="qn-footer__title"><?= e($translator->trans('site.nav_features')) ?></h4>
                    <ul class="qn-footer__links">
                        <li><a href="<?= e($router->route('page.features')) ?>"><?= e($translator->trans('site.nav_features')) ?></a></li>
                        <li><a href="<?= e($router->route('pricing')) ?>"><?= e($translator->trans('site.nav_pricing')) ?></a></li>
                        <li><a href="<?= e($router->route('page.how-it-works')) ?>"><?= e($translator->trans('site.nav_how')) ?></a></li>
                        <li><a href="<?= e($router->route('page.about')) ?>"><?= e($translator->trans('site.nav_about')) ?></a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="qn-footer__title"><?= e($translator->trans('site.nav_privacy')) ?></h4>
                    <ul class="qn-footer__links">
                        <li><a href="<?= e($router->route('page.privacy')) ?>"><?= e($translator->trans('site.nav_privacy')) ?></a></li>
                        <li><a href="<?= e($router->route('page.terms')) ?>"><?= e($translator->trans('site.nav_terms')) ?></a></li>
                        <li><a href="<?= e($router->route('page.cookies')) ?>"><?= e($translator->trans('site.nav_cookies')) ?></a></li>
                        <li><a href="<?= e($router->route('page.file-retention')) ?>"><?= e($translator->trans('site.nav_retention')) ?></a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="qn-footer__title"><?= e($translator->trans('site.nav_contact')) ?></h4>
                    <ul class="qn-footer__links">
                        <li><a href="<?= e($router->route('contact')) ?>"><?= e($translator->trans('site.nav_contact')) ?></a></li>
                        <li><a href="<?= e($router->route('page.faq')) ?>"><?= e($translator->trans('site.nav_faq')) ?></a></li>
                        <li><a href="<?= e($router->route('health')) ?>">System Health (JSON)</a></li>
                    </ul>
                </div>
            </div>
            <div class="qn-footer__bottom">
                <p class="qn-mb-0"><?= e($translator->trans('app.footer_note')) ?></p>
            </div>
        </div>
    </footer>

    <script src="<?= e(Url::asset('js/app.js', $basePath)) ?>" defer></script>
</body>
</html>
