<?php

declare(strict_types=1);

use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\CsrfException;
use App\Exceptions\ForbiddenException;
use App\Helpers\Csrf;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RoleMiddleware;
use Tests\TestRunner;

return static function (TestRunner $t, callable $bootstrap, string $basePath): void {
    $t->test('CSRF validates genuine tokens and rejects missing/tampered ones', static function (TestRunner $t): void {
        $session = new Session([], true);
        $csrf = new Csrf($session);
        $token = $csrf->token();

        $t->assertTrue($csrf->validate($token));
        $t->assertFalse($csrf->validate('invalid-token'));
        $t->assertFalse($csrf->validate(null));

        $reqValid = new Request('POST', '/test', [], ['_csrf_token' => $token]);
        $t->assertTrue($csrf->validateRequest($reqValid));

        $reqHeader = new Request('POST', '/test', [], [], ['X-CSRF-Token' => $token]);
        $t->assertTrue($csrf->validateRequest($reqHeader));
    });

    $t->test('CsrfMiddleware blocks POST without valid token', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $mw = new CsrfMiddleware($app);

        $t->assertThrows(CsrfException::class, static function () use ($mw): void {
            $mw->handle(new Request('POST', '/submit'), static fn () => Response::html('ok'));
        });
    });

    $t->test('RoleMiddleware and PermissionMiddleware enforce RBAC', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $app->session()->set('auth_user_id', 10);
        $app->session()->set('auth_user_role', 'free_user');

        $roleMw = new RoleMiddleware($app, 'super_admin,admin');
        $t->assertThrows(ForbiddenException::class, static function () use ($roleMw): void {
            $roleMw->handle(new Request('GET', '/admin'), static fn () => Response::html('ok'));
        });

        $permDeny = new PermissionMiddleware($app, 'payments.approve');
        $t->assertThrows(ForbiddenException::class, static function () use ($permDeny): void {
            $permDeny->handle(new Request('POST', '/admin/payments/approve'), static fn () => Response::html('ok'));
        });

        $permAllow = new PermissionMiddleware($app, 'qr.create');
        $resp = $permAllow->handle(new Request('GET', '/qr/new'), static fn () => Response::html('allowed'));
        $t->assertSame(200, $resp->statusCode());
    });

    $t->test('AdminAuthMiddleware expires stale admin sessions', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $app->session()->set('auth_user_id', 1);
        $app->session()->set('auth_user_role', 'super_admin');
        $app->session()->set('admin_last_activity', time() - 7200);

        $mw = new AdminAuthMiddleware($app);
        $t->assertThrows(ForbiddenException::class, static function () use ($mw): void {
            $mw->handle(new Request('GET', '/admin'), static fn () => Response::html('ok'));
        });
    });

    $t->test('Logger redacts sensitive keys before writing to disk', static function (TestRunner $t) use ($basePath): void {
        $logDir = $basePath . '/storage/temporary/test_logs_' . bin2hex(random_bytes(4));
        $logger = new Logger($logDir, 'debug');
        $logger->info('Auth event', [
            'user' => 'test@qrnova.dz',
            'password' => 'SuperSecretPassword!',
            'api_key' => 'sk_live_12345',
            'csrf_token' => 'abc123',
        ]);

        $file = $logDir . '/app-' . gmdate('Y-m-d') . '.log';
        $t->assertTrue(is_file($file));
        $contents = (string) file_get_contents($file);
        $t->assertContains('[REDACTED]', $contents);
        $t->assertFalse(strpos($contents, 'SuperSecretPassword!') !== false, 'Password leaked into log.');
        $t->assertFalse(strpos($contents, 'sk_live_12345') !== false, 'API key leaked into log.');

        @unlink($file);
        @rmdir($logDir);
    });
};
