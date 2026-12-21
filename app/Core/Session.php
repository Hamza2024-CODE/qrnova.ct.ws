<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Secure PHP session manager with flash messages and cookie hardening.
 */
final class Session
{
    /** @var array<string, mixed> */
    private array $config;

    private bool $started = false;

    /** @var array<string, mixed> */
    private array $memoryStore = [];

    private bool $useMemory;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [], bool $useMemory = false)
    {
        $this->config = $config;
        $this->useMemory = $useMemory;
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->useMemory) {
            $this->started = true;
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (!headers_sent()) {
            $name = (string) ($this->config['name'] ?? 'QRNOVA_SESSID');
            $lifetime = (int) ($this->config['lifetime'] ?? 7200);
            $secure = (bool) ($this->config['secure'] ?? false);
            $httpOnly = (bool) ($this->config['http_only'] ?? true);
            $sameSite = (string) ($this->config['same_site'] ?? 'Lax');
            $path = (string) ($this->config['path'] ?? '/');

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', $httpOnly ? '1' : '0');

            session_name($name);
            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path' => $path,
                'secure' => $secure,
                'httponly' => $httpOnly,
                'samesite' => $sameSite,
            ]);
        }

        @session_start();
        $this->started = true;
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        $this->ensureStarted();
        $store = &$this->store();
        return $store[$key] ?? $default;
    }

    /**
     * @param mixed $value
     */
    public function set(string $key, $value): void
    {
        $this->ensureStarted();
        $store = &$this->store();
        $store[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->ensureStarted();
        $store = &$this->store();
        return array_key_exists($key, $store);
    }

    public function remove(string $key): void
    {
        $this->ensureStarted();
        $store = &$this->store();
        unset($store[$key]);
    }

    /**
     * @param mixed $value
     */
    public function flash(string $key, $value): void
    {
        $this->ensureStarted();
        $store = &$this->store();
        $store['_flash'][$key] = $value;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function getFlash(string $key, $default = null)
    {
        $this->ensureStarted();
        $store = &$this->store();
        if (!isset($store['_flash']) || !array_key_exists($key, $store['_flash'])) {
            return $default;
        }
        $value = $store['_flash'][$key];
        unset($store['_flash'][$key]);
        return $value;
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->ensureStarted();
        if (!$this->useMemory && session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id($deleteOldSession);
        }
    }

    public function destroy(): void
    {
        if ($this->useMemory) {
            $this->memoryStore = [];
            $this->started = false;
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (!headers_sent()) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            @session_destroy();
        }

        $this->started = false;
    }

    /**
     * @return array<string, mixed>
     */
    private function &store(): array
    {
        if ($this->useMemory) {
            return $this->memoryStore;
        }
        return $_SESSION;
    }

    private function ensureStarted(): void
    {
        if (!$this->started) {
            $this->start();
        }
    }
}
