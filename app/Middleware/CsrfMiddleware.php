<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\CsrfException;
use App\Helpers\Csrf;

/**
 * Verifies CSRF tokens on state-changing POST requests.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $csrf = new Csrf(
                $this->app->session(),
                (string) $this->app->config()->get('security.csrf.token_name', '_csrf_token'),
                (string) $this->app->config()->get('security.csrf.header_name', 'X-CSRF-Token'),
                (int) $this->app->config()->get('security.csrf.ttl', 7200)
            );

            if (!$csrf->validateRequest($request)) {
                throw new CsrfException('Invalid or expired CSRF token.');
            }
        }

        return $next($request);
    }
}
