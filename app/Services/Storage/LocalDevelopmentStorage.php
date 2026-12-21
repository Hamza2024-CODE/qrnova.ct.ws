<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Exceptions\StorageCapabilityException;

/**
 * Private local storage adapter strictly for local development and automated tests.
 * Never enabled under the `infinityfree` deployment profile.
 */
final class LocalDevelopmentStorage implements StorageInterface
{
    private string $root;
    private bool $allowUploads;

    public function __construct(string $root, bool $allowUploads = false)
    {
        $this->root = rtrim($root, '/\\');
        $this->allowUploads = $allowUploads;
    }

    public function driverName(): string
    {
        return 'local_development';
    }

    public function supportsUserUploads(): bool
    {
        return $this->allowUploads;
    }

    public function supportsPublicDistribution(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function capabilities(): array
    {
        return [
            'driver' => $this->driverName(),
            'user_uploads' => $this->allowUploads,
            'public_distribution' => false,
            'metadata_only' => !$this->allowUploads,
            'external_links_allowed' => true,
            'reason' => $this->allowUploads
                ? 'Private local development storage enabled (non-public).'
                : 'Local uploads disabled by configuration.',
        ];
    }

    public function put(string $storageKey, string $contents, string $mimeType): string
    {
        if (!$this->allowUploads) {
            throw new StorageCapabilityException('Local uploads are disabled in configuration.');
        }

        $target = $this->resolvePath($storageKey);
        $dir = dirname($target);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        if (file_put_contents($target, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Failed to write file to private local storage.');
        }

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
        return is_file($this->resolvePath($storageKey));
    }

    public function delete(string $storageKey): bool
    {
        $target = $this->resolvePath($storageKey);
        return is_file($target) ? @unlink($target) : false;
    }

    private function resolvePath(string $storageKey): string
    {
        if ($storageKey === '' || strpos($storageKey, "\0") !== false || strpos($storageKey, '..') !== false) {
            throw new \InvalidArgumentException('Invalid storage key.');
        }

        $normalized = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $storageKey), DIRECTORY_SEPARATOR);
        return $this->root . DIRECTORY_SEPARATOR . $normalized;
    }
}
