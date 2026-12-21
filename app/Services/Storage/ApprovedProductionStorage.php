<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Exceptions\StorageCapabilityException;

/**
 * Placeholder adapter for future compliant production storage environments.
 * Not activated by default and never used on InfinityFree.
 */
final class ApprovedProductionStorage implements StorageInterface
{
    private string $root;

    public function __construct(string $root = '')
    {
        $this->root = trim($root);
    }

    public function driverName(): string
    {
        return 'approved_production';
    }

    public function supportsUserUploads(): bool
    {
        return false;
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
            'user_uploads' => false,
            'public_distribution' => false,
            'metadata_only' => true,
            'external_links_allowed' => true,
            'reason' => 'Approved production storage adapter is not implemented in Phase 01.',
        ];
    }

    public function put(string $storageKey, string $contents, string $mimeType): string
    {
        throw new StorageCapabilityException('Approved production storage backend is not configured yet.');
    }

    public function get(string $storageKey): string
    {
        throw new StorageCapabilityException('Approved production storage backend is not configured yet.');
    }

    public function exists(string $storageKey): bool
    {
        return false;
    }

    public function delete(string $storageKey): bool
    {
        return false;
    }
}
