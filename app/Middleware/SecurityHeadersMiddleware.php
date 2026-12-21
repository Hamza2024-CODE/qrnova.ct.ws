<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;

/**
 * Applies defensive HTTP security headers to every outgoing response.
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        $response = $next($request);
        $headers = (array) $this->app->config()->get('security.headers', []);

        foreach ($headers as $name => $value) {
            if ($response->header((string) $name) === '') {
                $response = $response->withHeader((string) $name, (string) $value);
            }
        }

        if ($request->isSecure() && $response->header('Strict-Transport-Security') === '') {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
