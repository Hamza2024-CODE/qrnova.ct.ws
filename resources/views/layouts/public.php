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
    <link rel="icon" type="image/svg+xml" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="apple-touch-icon" href="<?= e(Url::asset('icons/qrnova-icon.svg', $basePath)) ?>">
    <link rel="manifest" href="<?= e($manifestUrl) ?>?v=3" crossorigin="use-credentials">
    <link rel="stylesheet" href="<?= e(Url::asset('css/app.css', $basePath)) ?>?v=3">
</head>
<body class="qn-body">
    <div class="qn-scroll-progress" id="qn-scroll-progress" aria-hidden="true"></div>
    <div class="qn-header-wrap">
        <header class="qn-header" id="qn-header">
            <div class="qn-header__inner">
                <a href="<?= e($router->route('home')) ?>" class="qn-brand">
                    <span class="qn-brand__mark"><?= Icon::svg('qr', 19) ?></span>
                    <span class="qn-brand__text"><?= e($translator->trans('app.name')) ?></span>
                </a>

                <nav class="qn-nav" aria-label="Main navigation">
                    <a href="<?= e($router->route('home')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_home')) ?></a>
                    <a href="<?= e($router->route('page.features')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_features')) ?></a>
                    <a href="<?= e($router->route('pricing')) ?>" class="qn-nav__link"><?= e($currentLocale === 'ar' ? 'الخطط' : $translator->trans('site.nav_pricing')) ?></a>
                    <a href="<?= e($router->route('download')) ?>" class="qn-nav__link"><?= e($currentLocale === 'ar' ? 'التطبيق' : ($currentLocale === 'fr' ? 'App' : 'App')) ?></a>
                    <a href="<?= e($router->route('developer')) ?>" class="qn-nav__link"><?= e($currentLocale === 'ar' ? 'المطور' : ($currentLocale === 'fr' ? 'Développeur' : 'Developer')) ?></a>
                    <a href="<?= e($router->route('contact')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_contact')) ?></a>
                </nav>

                <div class="qn-header__actions">
                    <div class="qn-lang-switcher" aria-label="<?= e($translator->trans('app.language')) ?>">
                        <?php foreach (['ar', 'fr', 'en'] as $code): ?>
                            <a href="<?= e($router->route('locale.switch', ['locale' => $code])) ?>"
                               class="qn-lang-link <?= $currentLocale === $code ? 'is-active' : '' ?>"
                               hreflang="<?= e($code) ?>"><?= e(strtoupper($code)) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-icon-btn" id="qn-theme-toggle" aria-label="<?= e($translator->trans('app.theme_toggle')) ?>">
                        <?= Icon::svg('moon', 16) ?>
                    </button>
                    <div class="qn-header__desktop-cta">
                        <?php if ($session->has('auth_user_id')): ?>
                            <a href="<?= e($router->route('dashboard.home')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= e($translator->trans('site.nav_dashboard')) ?></a>
                        <?php else: ?>
                            <a href="<?= e($router->route('login')) ?>" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($translator->trans('site.nav_login')) ?></a>
                            <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= e($translator->trans('site.nav_register')) ?></a>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="qn-btn qn-btn--outline qn-btn--sm qn-nav-toggle qn-icon-btn" id="qn-nav-toggle" aria-expanded="false" aria-label="Menu">
                        <?= Icon::svg('menu', 18) ?>
                    </button>
                </div>
            </div>
        </header>

        <nav class="qn-mobile-drawer" id="qn-mobile-drawer" aria-label="Mobile menu">
            <a href="<?= e($router->route('home')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_home')) ?></a>
            <a href="<?= e($router->route('page.features')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_features')) ?></a>
            <a href="<?= e($router->route('pricing')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_pricing')) ?></a>
            <a href="<?= e($router->route('download')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_download')) ?></a>
            <a href="<?= e($router->route('developer')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_developer')) ?></a>
            <a href="<?= e($router->route('page.faq')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_faq')) ?></a>
            <a href="<?= e($router->route('contact')) ?>" class="qn-nav__link"><?= e($translator->trans('site.nav_contact')) ?></a>
            <div class="qn-mobile-drawer__actions">
                <?php if ($session->has('auth_user_id')): ?>
                    <a href="<?= e($router->route('dashboard.home')) ?>" class="qn-btn qn-btn--primary qn-btn--sm qn-btn--block"><?= e($translator->trans('site.nav_dashboard')) ?></a>
                <?php else: ?>
                    <a href="<?= e($router->route('login')) ?>" class="qn-btn qn-btn--outline qn-btn--sm" style="flex:1;"><?= e($translator->trans('site.nav_login')) ?></a>
                    <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--sm" style="flex:1;"><?= e($translator->trans('site.nav_register')) ?></a>
                <?php endif; ?>
            </div>
        </nav>
    </div>

    <main class="qn-main">
        <div class="qn-container">
            <?= $content ?>
        </div>
    </main>

    <footer class="qn-footer">
        <div class="qn-container">
            <div class="qn-footer__grid">
                <div>
                    <a href="<?= e($router->route('home')) ?>" class="qn-brand" style="margin-bottom:10px;">
                        <span class="qn-brand__mark"><?= Icon::svg('qr', 18) ?></span>
                        <span><?= e($translator->trans('app.name')) ?></span>
                    </a>
                    <p class="qn-muted" style="margin-top:8px;"><?= e($translator->trans('app.tagline')) ?></p>
                </div>
                <div>
                    <h4 class="qn-footer__title"><?= e($translator->trans('site.nav_features')) ?></h4>
                    <ul class="qn-footer__links">
                        <li><a href="<?= e($router->route('page.features')) ?>"><?= e($translator->trans('site.nav_features')) ?></a></li>
                        <li><a href="<?= e($router->route('pricing')) ?>"><?= e($translator->trans('site.nav_pricing')) ?></a></li>
                        <li><a href="<?= e($router->route('page.how-it-works')) ?>"><?= e($translator->trans('site.nav_how')) ?></a></li>
                        <li><a href="<?= e($router->route('download')) ?>"><?= e($translator->trans('site.nav_download')) ?></a></li>
                        <li><a href="<?= e($router->route('developer')) ?>"><?= e($translator->trans('site.nav_developer')) ?></a></li>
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
                        <li><a href="<?= e($router->route('login')) ?>"><?= e($translator->trans('site.nav_login')) ?></a></li>
                    </ul>
                </div>
            </div>
            <div class="qn-footer__bottom">
                <p class="qn-mb-0"><?= e($translator->trans('app.footer_note')) ?></p>
            </div>
        </div>
    </footer>

    <script src="<?= e(Url::asset('js/app.js', $basePath)) ?>?v=3" defer></script>
</body>
</html>
