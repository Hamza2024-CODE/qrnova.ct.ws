<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;

/**
 * Redirects already-authenticated users away from guest-only pages.
 */
final class GuestMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($this->app->session()->has('auth_user_id')) {
            $dashboardUrl = $this->app->router()->hasNamedRoute('dashboard.home')
                ? $this->app->router()->route('dashboard.home')
                : '/dashboard';
            return Response::redirect($dashboardUrl);
        }

        return $next($request);
    }
}
