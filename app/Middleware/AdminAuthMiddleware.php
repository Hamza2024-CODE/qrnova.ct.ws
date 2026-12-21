<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;

/**
 * Dedicated authorization guard for the Developer/Super Admin control panel.
 */
final class AdminAuthMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        $session = $this->app->session();
        if (!$session->has('auth_user_id')) {
            if ($request->expectsJson()) {
                throw new ForbiddenException('Administrator authentication required.');
            }
            $loginUrl = $this->app->router()->hasNamedRoute('admin.login')
                ? $this->app->router()->route('admin.login')
                : '/admin/login';
            return Response::redirect($loginUrl);
        }

        $role = (string) $session->get('auth_user_role', '');
        if (!in_array($role, ['super_admin', 'admin', 'support_agent'], true)) {
            throw new ForbiddenException('Administrator privileges required.');
        }

        $lastActivity = (int) $session->get('admin_last_activity', 0);
        $maxLifetime = (int) $this->app->config()->get('security.auth.admin_session_lifetime', 1800);
        if ($lastActivity > 0 && (time() - $lastActivity) > $maxLifetime) {
            $session->remove('auth_user_id');
            $session->remove('auth_user_role');
            $session->remove('admin_last_activity');
            throw new ForbiddenException('Administrator session expired.');
        }

        $session->set('admin_last_activity', time());
        return $next($request);
    }
}
