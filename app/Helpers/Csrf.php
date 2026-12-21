<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Request;
use App\Core\Session;

/**
 * CSRF token generator and constant-time validator.
 */
final class Csrf
{
    private Session $session;
    private string $tokenName;
    private string $headerName;
    private int $ttl;

    public function __construct(
        Session $session,
        string $tokenName = '_csrf_token',
        string $headerName = 'X-CSRF-Token',
        int $ttl = 7200
    ) {
        $this->session = $session;
        $this->tokenName = $tokenName;
        $this->headerName = $headerName;
        $this->ttl = $ttl;
    }

    public function token(): string
    {
        $stored = $this->session->get('_csrf_data');
        $now = time();

        if (is_array($stored) && isset($stored['token'], $stored['expires_at']) && $stored['expires_at'] > $now) {
            return (string) $stored['token'];
        }

        $token = bin2hex(random_bytes(32));
        $this->session->set('_csrf_data', [
            'token' => $token,
            'expires_at' => $now + $this->ttl,
        ]);

        return $token;
    }

    public function validate(?string $submitted): bool
    {
        if ($submitted === null || $submitted === '') {
            return false;
        }

        $stored = $this->session->get('_csrf_data');
        if (!is_array($stored) || !isset($stored['token'], $stored['expires_at'])) {
            return false;
        }

        if ((int) $stored['expires_at'] < time()) {
            $this->session->remove('_csrf_data');
            return false;
        }

        return hash_equals((string) $stored['token'], $submitted);
    }

    public function validateRequest(Request $request): bool
    {
        $token = $request->input($this->tokenName);
        if (!is_string($token) || $token === '') {
            $token = $request->header($this->headerName);
        }

        return $this->validate(is_string($token) ? $token : null);
    }

    public function inputField(): string
    {
        $name = htmlspecialchars($this->tokenName, ENT_QUOTES, 'UTF-8');
        $token = htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . $name . '" value="' . $token . '">';
    }

    public function metaTag(): string
    {
        $token = htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8');
        return '<meta name="csrf-token" content="' . $token . '">';
    }

    public function tokenName(): string
    {
        return $this->tokenName;
    }
}
