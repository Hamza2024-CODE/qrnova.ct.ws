<?php

declare(strict_types=1);

use App\Core\Request;
use Tests\TestRunner;

return static function (TestRunner $t, callable $bootstrap, string $basePath): void {
    $t->test('GET / renders Arabic RTL foundation page with security headers', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $response = $app->handle(new Request('GET', '/'));

        $t->assertSame(200, $response->statusCode());
        $t->assertContains('dir="rtl"', $response->content());
        $t->assertContains('QRNova', $response->content());
        $t->assertSame('DENY', $response->header('X-Frame-Options'));
        $t->assertSame('nosniff', $response->header('X-Content-Type-Options'));
    });

    $t->test('GET /health returns factual JSON capabilities with uploads disabled', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $response = $app->handle(new Request('GET', '/health'));

        $t->assertSame(200, $response->statusCode());
        $data = json_decode($response->content(), true);
        $t->assertTrue(is_array($data));
        $t->assertSame('QRNova', $data['app'] ?? null);
        $t->assertFalse((bool) ($data['storage']['effective_user_uploads'] ?? true));
        $t->assertFalse((bool) ($data['storage']['effective_public_distribution'] ?? true));
    });

    $t->test('GET /lang/fr switches locale to LTR French and redirects safely', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $response = $app->handle(new Request('GET', '/lang/fr', ['redirect' => 'https://evil.test']));

        $t->assertSame(302, $response->statusCode());
        $t->assertSame('fr', $app->session()->get('locale'));
        $t->assertFalse(strpos($response->header('Location'), 'evil.test') !== false);
    });

    $t->test('GET /dashboard redirects unauthenticated users', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $response = $app->handle(new Request('GET', '/dashboard'));
        $t->assertSame(302, $response->statusCode());
    });

    $t->test('GET /admin denies access to regular free_user', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $app->session()->set('auth_user_id', 99);
        $app->session()->set('auth_user_role', 'free_user');

        $response = $app->handle(new Request('GET', '/admin'));
        $t->assertSame(403, $response->statusCode());
    });

    $t->test('GET unknown route returns 404 JSON when Accept is application/json', static function (TestRunner $t) use ($bootstrap): void {
        $app = $bootstrap(true);
        $response = $app->handle(new Request('GET', '/missing-route', [], [], ['Accept' => 'application/json']));
        $t->assertSame(404, $response->statusCode());
        $data = json_decode($response->content(), true);
        $t->assertTrue((bool) ($data['error'] ?? false));
    });
};
