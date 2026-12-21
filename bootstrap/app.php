<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Autoloader;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\ApiAuthMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\LocaleMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;

$basePath = dirname(__DIR__);

require_once $basePath . '/app/Core/Autoloader.php';
require_once $basePath . '/app/Helpers/functions.php';

$autoloader = new Autoloader();
$autoloader->addNamespace('App', $basePath . '/app');
$autoloader->register();

return static function (bool $memorySession = false) use ($basePath): Application {
    $app = new Application($basePath, $memorySession);

    $app->registerMiddleware('security_headers', SecurityHeadersMiddleware::class);
    $app->registerMiddleware('locale', LocaleMiddleware::class);
    $app->registerMiddleware('csrf', CsrfMiddleware::class);
    $app->registerMiddleware('auth', AuthMiddleware::class);
    $app->registerMiddleware('guest', GuestMiddleware::class);
    $app->registerMiddleware('role', RoleMiddleware::class);
    $app->registerMiddleware('permission', PermissionMiddleware::class);
    $app->registerMiddleware('admin_auth', AdminAuthMiddleware::class);
    $app->registerMiddleware('api_auth', ApiAuthMiddleware::class);

    $app->addGlobalMiddleware('security_headers');
    $app->addGlobalMiddleware('locale');

    $app->loadRoutes($basePath . '/routes/web.php');
    $app->loadRoutes($basePath . '/routes/user.php');
    $app->loadRoutes($basePath . '/routes/admin.php');
    $app->loadRoutes($basePath . '/routes/api.php');

    return $app;
};
