<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Translator;
use App\Exceptions\NotFoundException;
use App\Helpers\Paginator;
use App\Helpers\Url;
use App\Validators\Validator;
use Tests\TestRunner;

return static function (TestRunner $t, callable $bootstrap, string $basePath): void {
    $t->test('Env handles booleans, integers, and defaults', static function (TestRunner $t): void {
        Env::reset();
        Env::set('TEST_BOOL_TRUE', 'true');
        Env::set('TEST_BOOL_FALSE', '0');
        Env::set('TEST_INT', '42');
        $t->assertTrue(Env::bool('TEST_BOOL_TRUE', false));
        $t->assertFalse(Env::bool('TEST_BOOL_FALSE', true));
        $t->assertSame(42, Env::int('TEST_INT', 0));
        $t->assertSame('fallback', Env::get('TEST_MISSING', 'fallback'));
        Env::reset();
    });

    $t->test('Config supports dot notation get/set/has', static function (TestRunner $t): void {
        $config = new Config(['app' => ['name' => 'QRNova']]);
        $t->assertSame('QRNova', $config->get('app.name'));
        $t->assertTrue($config->has('app.name'));
        $t->assertFalse($config->has('app.missing'));
        $config->set('app.locale.default', 'fr');
        $t->assertSame('fr', $config->get('app.locale.default'));
    });

    $t->test('Router matches GET/POST, parameters, groups, and named routes', static function (TestRunner $t): void {
        $router = new Router('/code-qr/public');
        $router->group(['prefix' => 'qr', 'middleware' => ['auth']], static function (Router $r): void {
            $r->get('/{uuid}', static fn () => Response::html('ok'), 'qr.show');
            $r->post('/create', static fn () => Response::html('created'), 'qr.create');
        });

        $match = $router->match(new Request('GET', '/qr/abc-123'));
        $t->assertSame('abc-123', $match['params']['uuid']);
        $t->assertSame(['auth'], $match['route']['middleware']);
        $t->assertSame('/code-qr/public/qr/abc-123', $router->route('qr.show', ['uuid' => 'abc-123']));

        $postMatch = $router->match(new Request('POST', '/qr/create'));
        $t->assertSame('POST', $postMatch['route']['method']);

        $t->assertThrows(NotFoundException::class, static function () use ($router): void {
            $router->match(new Request('GET', '/non-existent'));
        });
    });

    $t->test('Translator supports AR RTL, FR/EN LTR, interpolation, and fallback', static function (TestRunner $t) use ($basePath): void {
        $translator = new Translator($basePath . '/resources/lang', 'ar', 'en');
        $t->assertSame('rtl', $translator->direction());
        $t->assertTrue($translator->isRtl());
        $t->assertContains('404', $translator->trans('app.error_title', ['code' => '404']));

        $translator->setLocale('fr');
        $t->assertSame('ltr', $translator->direction());
        $t->assertFalse($translator->isRtl());
        $t->assertContains('Phase 01', $translator->trans('app.phase_badge'));

        $t->assertSame('app.does_not_exist', $translator->trans('app.does_not_exist'));
    });

    $t->test('Validator validates required, email, min, in, url, uuid, and confirmed', static function (TestRunner $t): void {
        $valid = Validator::make([
            'email' => 'dev@qrnova.dz',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'locale' => 'ar',
            'url' => 'https://example.com',
            'uuid' => '550e8400-e29b-41d4-a716-446655440000',
        ], [
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
            'locale' => 'required|in:ar,fr,en',
            'url' => 'required|url',
            'uuid' => 'required|uuid',
        ]);
        $t->assertFalse($valid->fails());

        $invalid = Validator::make([
            'email' => 'not-an-email',
            'url' => 'javascript:alert(1)',
            'locale' => 'de',
        ], [
            'email' => 'required|email',
            'url' => 'required|url',
            'locale' => 'required|in:ar,fr,en',
        ]);
        $t->assertTrue($invalid->fails());
        $errors = $invalid->errors();
        $t->assertTrue(isset($errors['email'], $errors['url'], $errors['locale']));
    });

    $t->test('Paginator calculates safe offsets and bounds', static function (TestRunner $t): void {
        $p = new Paginator(100, 15, 999);
        $t->assertSame(7, $p->totalPages());
        $t->assertSame(7, $p->currentPage());
        $t->assertSame(90, $p->offset());
        $t->assertTrue($p->hasPrevious());
        $t->assertFalse($p->hasNext());

        $pZero = new Paginator(0, 15, -5);
        $t->assertSame(1, $pZero->currentPage());
        $t->assertSame(0, $pZero->offset());
    });

    $t->test('Url helper rejects unsafe external and protocol-relative redirects', static function (TestRunner $t): void {
        $t->assertTrue(Url::isSafeInternalPath('/dashboard'));
        $t->assertFalse(Url::isSafeInternalPath('https://evil.test'));
        $t->assertFalse(Url::isSafeInternalPath('//evil.test/path'));
        $t->assertFalse(Url::isSafeInternalPath('/\\evil.test'));
        $t->assertSame('/', Url::safeRedirectTarget('https://evil.test', '/'));
        $t->assertTrue(Url::isSafeExternalUrl('https://qrnova.dz'));
        $t->assertFalse(Url::isSafeExternalUrl('javascript:alert(1)'));
    });
};
