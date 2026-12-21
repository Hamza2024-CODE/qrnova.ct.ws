<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Cryptographically random UUID v4 generator and public reference helper.
 */
final class Uuid
{
    public static function v4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    public static function orderRef(string $prefix = 'ORD'): string
    {
        return strtoupper($prefix) . '-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
