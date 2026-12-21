<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Daily file logger with severity filtering and sensitive-key redaction.
 */
final class Logger
{
    private const LEVELS = [
        'debug' => 100,
        'info' => 200,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
    ];

    /** @var array<int, string> */
    private const REDACT_KEYS = [
        'password', 'password_hash', 'token', 'secret', 'api_key',
        'authorization', 'cookie', 'csrf', '_csrf_token', 'otp', 'pin',
        'card_number', 'db_password', 'mfa_secret', 'recovery_code', 'totp',
    ];

    private string $logDir;
    private int $minLevel;

    public function __construct(string $logDir, string $level = 'warning')
    {
        $this->logDir = rtrim($logDir, '/\\');
        $this->minLevel = self::LEVELS[strtolower($level)] ?? self::LEVELS['warning'];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $message, array $context = []): void
    {
        $levelKey = strtolower($level);
        $numeric = self::LEVELS[$levelKey] ?? self::LEVELS['info'];

        if ($numeric < $this->minLevel) {
            return;
        }

        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0750, true);
        }

        if (!is_dir($this->logDir) || !is_writable($this->logDir)) {
            return;
        }

        $safeContext = $this->redact($context);
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $encoded = !empty($safeContext)
            ? ' ' . json_encode($safeContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : '';

        $line = sprintf("[%s] %s: %s%s%s", $timestamp, strtoupper($levelKey), $this->sanitizeLine($message), $encoded, PHP_EOL);
        $file = $this->logDir . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log';

        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if ($this->shouldRedact($normalizedKey)) {
                $result[$key] = '[REDACTED]';
                continue;
            }
            if (is_array($value)) {
                $result[$key] = $this->redact($value);
                continue;
            }
            $result[$key] = $value;
        }

        return $result;
    }

    private function shouldRedact(string $key): bool
    {
        foreach (self::REDACT_KEYS as $sensitive) {
            if (strpos($key, $sensitive) !== false) {
                return true;
            }
        }
        return false;
    }

    private function sanitizeLine(string $message): string
    {
        return str_replace(["\r", "\n"], ' ', $message);
    }
}
