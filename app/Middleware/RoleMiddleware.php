<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;

/**
 * Enforces role-based authorization on routes (e.g. role:super_admin,admin).
 */
final class RoleMiddleware implements MiddlewareInterface
{
    private Application $app;
    /** @var array<int, string> */
    private array $allowedRoles;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
        $this->allowedRoles = $argument !== null
            ? array_filter(array_map('trim', explode(',', $argument)))
            : [];
    }

    public function handle(Request $request, callable $next): Response
    {
        $userRole = (string) $this->app->session()->get('auth_user_role', '');
        if ($userRole === '' || (!empty($this->allowedRoles) && !in_array($userRole, $this->allowedRoles, true))) {
            throw new ForbiddenException('You do not have the required role to access this resource.');
        }

        return $next($request);
    }
}
