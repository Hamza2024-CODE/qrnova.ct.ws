<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;

/**
 * Enforces granular permission checks backed by config/permissions.php and session permissions.
 */
final class PermissionMiddleware implements MiddlewareInterface
{
    private Application $app;
    private string $permission;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
        $this->permission = trim((string) $argument);
    }

    public function handle(Request $request, callable $next): Response
    {
        $role = (string) $this->app->session()->get('auth_user_role', '');
        $roleMap = (array) $this->app->config()->get('permissions.role_permissions', []);
        $granted = (array) ($roleMap[$role] ?? []);

        $sessionPerms = (array) $this->app->session()->get('auth_user_permissions', []);
        $all = array_unique(array_merge($granted, $sessionPerms));

        if ($this->permission === '' || (!in_array('*', $all, true) && !in_array($this->permission, $all, true))) {
            throw new ForbiddenException('Missing required permission.');
        }

        return $next($request);
    }
}
