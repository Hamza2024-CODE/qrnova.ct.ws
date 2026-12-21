<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\UnauthorizedException;

/**
 * Protects routes requiring an authenticated user session.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        $userId = $this->app->session()->get('auth_user_id');
        if ($userId === null || $userId === '') {
            if ($request->expectsJson()) {
                throw new UnauthorizedException('Authentication required.');
            }
            $loginUrl = $this->app->router()->hasNamedRoute('login')
                ? $this->app->router()->route('login')
                : '/login';
            return Response::redirect($loginUrl);
        }

        $request->setAttribute('auth_user_id', $userId);
        return $next($request);
    }
}
