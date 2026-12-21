<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Exceptions\StorageCapabilityException;

/**
 * Production filesystem storage adapter for compliant hosts (VPS / cPanel / Cloud / Local).
 * Stores files safely outside the public webroot (or inside a script-execution-blocked folder),
 * with path-traversal protection and atomic writes.
 *
 * Strictly NEVER instantiated under DEPLOYMENT_PROFILE=infinityfree.
 */
final class ApprovedProductionStorage implements StorageInterface
{
    private string $root;
    private bool $allowUploads;
    private bool $allowPublicDistribution;

    public function __construct(string $root = '', bool $allowUploads = false, bool $allowPublicDistribution = false)
    {
        $this->root = rtrim(trim($root), '/\\');
        $this->allowUploads = $allowUploads && $this->root !== '';
        $this->allowPublicDistribution = $allowPublicDistribution && $this->root !== '';
    }

    public function driverName(): string
    {
        return 'approved_production';
    }

    public function supportsUserUploads(): bool
    {
        return $this->allowUploads;
    }

    public function supportsPublicDistribution(): bool
    {
        return $this->allowPublicDistribution;
    }

    /**
     * @return array<string, mixed>
     */
    public function capabilities(): array
    {
        return [
            'driver' => $this->driverName(),
            'user_uploads' => $this->allowUploads,
            'public_distribution' => $this->allowPublicDistribution,
            'metadata_only' => !$this->allowUploads,
            'external_links_allowed' => true,
            'reason' => $this->root === ''
                ? 'APPROVED_STORAGE_ROOT is not configured.'
                : ($this->allowUploads ? 'Approved production storage active.' : 'Uploads disabled in configuration.'),
        ];
    }

    public function put(string $storageKey, string $contents, string $mimeType): string
    {
        if (!$this->allowUploads) {
            throw new StorageCapabilityException('Production uploads are disabled or APPROVED_STORAGE_ROOT is missing.');
        }

        $target = $this->resolvePath($storageKey);
        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Failed to create storage directory.');
        }

        $this->ensureHtaccessGuard();

        if (file_put_contents($target, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Failed to write file to production storage.');
        }
        @chmod($target, 0640);

        return $storageKey;
    }

    public function get(string $storageKey): string
    {
        $target = $this->resolvePath($storageKey);
        if (!is_file($target)) {
            throw new \RuntimeException('Stored file not found.');
        }

        $data = file_get_contents($target);
        if ($data === false) {
            throw new \RuntimeException('Failed to read stored file.');
        }

        return $data;
    }

    public function exists(string $storageKey): bool
    {
        return $this->root !== '' && is_file($this->resolvePath($storageKey));
    }

    public function delete(string $storageKey): bool
    {
        if ($this->root === '') {
            return false;
        }
        $target = $this->resolvePath($storageKey);
        return is_file($target) ? @unlink($target) : false;
    }

    private function ensureHtaccessGuard(): void
    {
        if (!is_dir($this->root)) {
            return;
        }
        $guard = $this->root . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($guard)) {
            $rules = "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|sh|py)$\">\n    Require all denied\n</FilesMatch>\n";
            @file_put_contents($guard, $rules, LOCK_EX);
        }
    }

    private function resolvePath(string $storageKey): string
    {
        if ($this->root === '') {
            throw new StorageCapabilityException('APPROVED_STORAGE_ROOT is not configured.');
        }
        if ($storageKey === '' || strpos($storageKey, "\0") !== false || strpos($storageKey, '..') !== false) {
            throw new \InvalidArgumentException('Invalid storage key.');
        }

        $normalized = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $storageKey), DIRECTORY_SEPARATOR);
        return $this->root . DIRECTORY_SEPARATOR . $normalized;
    }
}
