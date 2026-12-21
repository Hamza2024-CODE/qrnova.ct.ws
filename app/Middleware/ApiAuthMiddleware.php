<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\Security;

/**
 * Stateless Bearer-token authentication guard for REST API v1 (/api/v1/*).
 * Tokens are stored SHA-256 hashed in `api_tokens` — plaintext tokens are never persisted.
 */
final class ApiAuthMiddleware implements MiddlewareInterface
{
    private Application $app;

    public function __construct(Application $app, ?string $argument = null)
    {
        $this->app = $app;
    }

    public function handle(Request $request, callable $next): Response
    {
        $authHeader = trim($request->header('authorization'));
        if (stripos($authHeader, 'Bearer ') !== 0) {
            return Response::json([
                'ok' => false,
                'error' => 'Missing Bearer token.',
            ], 401);
        }

        $plainToken = trim(substr($authHeader, 7));
        if (strlen($plainToken) < 20) {
            return Response::json([
                'ok' => false,
                'error' => 'Invalid Bearer token format.',
            ], 401);
        }

        $tokenHash = Security::hashToken($plainToken);
        $db = $this->app->database();
        $row = $db->fetchOne(
            'SELECT t.id AS token_id, t.user_id, t.expires_at, t.revoked_at,
                    u.public_uuid, u.full_name, u.email, u.phone, u.company_name,
                    u.locale, u.theme, u.status, r.slug AS role_slug, r.name AS role_name
             FROM api_tokens t
             INNER JOIN users u ON u.id = t.user_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE t.token_hash = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$tokenHash]
        );

        if ($row === null || !empty($row['revoked_at'])) {
            return Response::json(['ok' => false, 'error' => 'Token is invalid or revoked.'], 401);
        }
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            return Response::json(['ok' => false, 'error' => 'Token has expired.'], 401);
        }
        if ((string) $row['status'] !== 'active') {
            return Response::json(['ok' => false, 'error' => 'Account is not active.'], 403);
        }

        try {
            $db->execute('UPDATE api_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE id = ?', [(int) $row['token_id']]);
        } catch (\Throwable $ignored) {
        }

        $request->setAttribute('api_user', $row);
        $request->setAttribute('api_token_id', (int) $row['token_id']);
        return $next($request);
    }
}
