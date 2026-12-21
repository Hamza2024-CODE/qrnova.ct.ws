<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Safe URL generation and redirect validation preventing open redirects.
 */
final class Url
{
    public static function to(string $path = '', string $basePath = ''): string
    {
        $base = rtrim($basePath, '/');
        $clean = '/' . ltrim($path, '/');

        if ($base === '') {
            return $clean;
        }

        return $clean === '/' ? $base . '/' : $base . $clean;
    }

    public static function asset(string $path, string $basePath = ''): string
    {
        return self::to('assets/' . ltrim($path, '/'), $basePath);
    }

    public static function isSafeInternalPath(string $url): bool
    {
        if ($url === '' || strpos($url, "\0") !== false) {
            return false;
        }

        if (strpos($url, '//') === 0 || strpos($url, '\\') !== false) {
            return false;
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        return !isset($parsed['scheme']) && !isset($parsed['host']);
    }

    public static function isSafeExternalUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function safeRedirectTarget(string $target, string $fallback = '/'): string
    {
        return self::isSafeInternalPath($target) ? $target : $fallback;
    }
}
