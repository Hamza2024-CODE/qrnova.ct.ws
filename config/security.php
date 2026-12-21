<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'session' => [
        'name' => (string) Env::get('SESSION_NAME', 'QRNOVA_SESSID'),
        'lifetime' => Env::int('SESSION_LIFETIME', 7200),
        'secure' => Env::bool('SESSION_SECURE', false),
        'http_only' => Env::bool('SESSION_HTTP_ONLY', true),
        'same_site' => (string) Env::get('SESSION_SAME_SITE', 'Lax'),
        'path' => '/',
    ],
    'csrf' => [
        'token_name' => (string) Env::get('CSRF_TOKEN_NAME', '_csrf_token'),
        'header_name' => 'X-CSRF-Token',
        'ttl' => Env::int('CSRF_TOKEN_TTL', 7200),
    ],
    'headers' => [
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(self)',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';",
    ],
    'auth' => [
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'admin_session_lifetime' => 1800,
    ],
    'password' => [
        'min_length' => 8,
    ],
];
