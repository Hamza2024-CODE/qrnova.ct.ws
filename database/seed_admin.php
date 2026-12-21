<?php

declare(strict_types=1);

/**
 * CLI-only helper to generate the first Super Admin SQL INSERT statement safely
 * (never embeds a hardcoded password and refuses HTTP execution).
 *
 * Usage:
 *   C:\xampp\php\php.exe database\seed_admin.php "Admin Name" "admin@example.com" "StrongPass123!"
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

$name = $argv[1] ?? '';
$email = strtolower(trim($argv[2] ?? ''));
$password = $argv[3] ?? '';

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 10) {
    fwrite(STDERR, "Usage: php database/seed_admin.php \"Admin Name\" \"admin@example.com\" \"StrongPassword10+\"\n");
    exit(1);
}

$bytes = random_bytes(16);
$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
$hex = bin2hex($bytes);
$uuid = sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
$hash = password_hash($password, PASSWORD_DEFAULT);

$safeName = addslashes($name);
$safeEmail = addslashes($email);
$safeHash = addslashes($hash);

echo "INSERT INTO users (public_uuid, role_id, full_name, email, password_hash, locale, theme, status)\n";
echo "VALUES ('{$uuid}', (SELECT id FROM roles WHERE slug = 'super_admin' LIMIT 1), '{$safeName}', '{$safeEmail}', '{$safeHash}', 'ar', 'light', 'active');\n";
