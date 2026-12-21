<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Authenticated symmetric encryption helper (AES-256-GCM) for secrets at rest (e.g. MFA secrets).
 */
final class SecretCipher
{
    private const PREFIX = 'enc:v1:';

    public static function encrypt(string $plaintext, string $appKey): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = self::deriveKey($appKey);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new \RuntimeException('Failed to encrypt sensitive secret.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $stored, string $appKey): string
    {
        if ($stored === '') {
            return '';
        }
        // Fail closed on unencrypted legacy values? Return plaintext only if legacy prefix absent during transition
        if (strpos($stored, self::PREFIX) !== 0) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) <= 28) {
            throw new \RuntimeException('Corrupted encrypted secret payload.');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $key = self::deriveKey($appKey);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new \RuntimeException('Failed to decrypt sensitive secret (invalid APP_KEY or tampered data).');
        }
        return $plaintext;
    }

    public static function isEncrypted(string $stored): bool
    {
        return strpos($stored, self::PREFIX) === 0;
    }

    private static function deriveKey(string $appKey): string
    {
        if (trim($appKey) === '') {
            throw new \RuntimeException('APP_KEY must be configured before encrypting MFA secrets.');
        }
        return hash('sha256', 'qrnova-mfa-v1|' . $appKey, true);
    }
}
