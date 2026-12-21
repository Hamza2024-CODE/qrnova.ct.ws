<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Exceptions\StorageCapabilityException;

/**
 * InfinityFree-compliant storage adapter that explicitly disables file hosting,
 * user uploads, public downloads, and file distribution.
 */
final class DisabledInfinityFreeStorage implements StorageInterface
{
    public function driverName(): string
    {
        return 'infinityfree_disabled';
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
            'reason' => 'User file hosting, sharing, and distribution are disabled on InfinityFree to comply with Terms of Service.',
        ];
    }

    public function put(string $storageKey, string $contents, string $mimeType): string
    {
        throw new StorageCapabilityException(
            'File upload is disabled on InfinityFree deployment profile. Hosting and distributing user files violates InfinityFree Terms of Service.'
        );
    }

    public function get(string $storageKey): string
    {
        throw new StorageCapabilityException(
            'File retrieval and distribution are disabled on InfinityFree deployment profile.'
        );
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
