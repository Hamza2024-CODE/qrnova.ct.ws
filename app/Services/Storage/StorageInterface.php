<?php

declare(strict_types=1);

namespace App\Services\Storage;

/**
 * Contract for file-storage adapters decoupled from InfinityFree hosting.
 */
interface StorageInterface
{
    public function driverName(): string;

    public function supportsUserUploads(): bool;

    public function supportsPublicDistribution(): bool;

    /**
     * @return array<string, mixed>
     */
    public function capabilities(): array;

    /**
     * Stores a file on a permitted storage backend and returns its storage key.
     */
    public function put(string $storageKey, string $contents, string $mimeType): string;

    /**
     * Retrieves file contents when permitted by the active adapter.
     */
    public function get(string $storageKey): string;

    public function exists(string $storageKey): bool;

    public function delete(string $storageKey): bool;
}
