<?php

declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\AuthController;
use App\Controllers\HomeController;

$router->get('/', [HomeController::class, 'index'], 'home');
$router->get('/health', [HomeController::class, 'health'], 'health');
$router->get('/offline', [HomeController::class, 'offline'], 'offline');
$router->get('/sitemap.xml', [HomeController::class, 'sitemap'], 'sitemap');
$router->get('/manifest.webmanifest', [HomeController::class, 'manifest'], 'pwa.manifest');
$router->get('/sw.js', [HomeController::class, 'serviceWorker'], 'pwa.sw');
$router->get('/lang/{locale}', [HomeController::class, 'switchLocale'], 'locale.switch');
$router->get('/r/{uuid}', [HomeController::class, 'redirectQr'], 'qr.redirect');
$router->get('/pdf/{uuid}', [HomeController::class, 'servePdf'], 'pdf.serve');

$router->get('/pricing', [HomeController::class, 'pricing'], 'pricing');
$router->get('/developer', [HomeController::class, 'developer'], 'developer');
$router->get('/download', [HomeController::class, 'download'], 'download');
$router->get('/download/apk', [HomeController::class, 'downloadApk'], 'download.apk');
$router->get('/contact', [HomeController::class, 'contact'], 'contact');
$router->post('/contact', [HomeController::class, 'submitContact'], 'contact.submit', ['csrf']);

foreach (['features', 'how-it-works', 'about', 'faq', 'privacy', 'terms', 'cookies', 'file-retention'] as $staticPage) {
    $router->get('/' . $staticPage, static function (\App\Core\Request $req, array $params, \App\Core\Application $app) use ($staticPage) {
        $req->setAttribute('page_name', $staticPage);
        return (new HomeController($app))->page($req, $params);
    }, 'page.' . $staticPage);
}

// Guest Auth Routes
$router->get('/login', [AuthController::class, 'showLogin'], 'login', ['guest']);
$router->post('/login', [AuthController::class, 'login'], 'login.submit', ['guest', 'csrf']);
$router->get('/register', [AuthController::class, 'showRegister'], 'register', ['guest']);
$router->post('/register', [AuthController::class, 'register'], 'register.submit', ['guest', 'csrf']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], 'password.forgot', ['guest']);
$router->post('/forgot-password', [AuthController::class, 'sendForgot'], 'password.forgot.submit', ['guest', 'csrf']);
$router->get('/reset-password', [AuthController::class, 'showReset'], 'password.reset', ['guest']);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], 'password.reset.submit', ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], 'logout', ['auth', 'csrf']);
