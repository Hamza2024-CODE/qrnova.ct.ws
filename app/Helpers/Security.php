<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Privacy-minimizing security utilities.
 */
final class Security
{
    public static function hashIp(string $ip, string $salt = 'qrnova'): string
    {
        return hash('sha256', $salt . '|' . trim($ip));
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function isStrongPassword(string $password, int $minLength = 8): bool
    {
        if (mb_strlen($password, 'UTF-8') < $minLength) {
            return false;
        }
        $hasLetter = preg_match('/[a-zA-Z]/', $password) === 1;
        $hasDigit = preg_match('/[0-9]/', $password) === 1;
        return $hasLetter && $hasDigit;
    }

    public static function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    public static function detectDeviceType(string $userAgent): string
    {
        $ua = strtolower($userAgent);
        if (strpos($ua, 'ipad') !== false || strpos($ua, 'tablet') !== false) {
            return 'tablet';
        }
        if (strpos($ua, 'mobile') !== false || strpos($ua, 'android') !== false || strpos($ua, 'iphone') !== false) {
            return 'mobile';
        }
        return 'desktop';
    }

    public static function detectBrowserFamily(string $userAgent): string
    {
        $ua = strtolower($userAgent);
        if (strpos($ua, 'edg/') !== false) {
            return 'Edge';
        }
        if (strpos($ua, 'firefox/') !== false) {
            return 'Firefox';
        }
        if (strpos($ua, 'chrome/') !== false || strpos($ua, 'crios/') !== false) {
            return 'Chrome';
        }
        if (strpos($ua, 'safari/') !== false) {
            return 'Safari';
        }
        return 'Other';
    }

    public static function detectOsFamily(string $userAgent): string
    {
        $ua = strtolower($userAgent);
        if (strpos($ua, 'android') !== false) {
            return 'Android';
        }
        if (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false) {
            return 'iOS';
        }
        if (strpos($ua, 'windows') !== false) {
            return 'Windows';
        }
        if (strpos($ua, 'mac os') !== false || strpos($ua, 'macintosh') !== false) {
            return 'macOS';
        }
        if (strpos($ua, 'linux') !== false) {
            return 'Linux';
        }
        return 'Other';
    }
}
