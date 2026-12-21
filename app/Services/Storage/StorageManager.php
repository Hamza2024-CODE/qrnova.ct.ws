<?php

declare(strict_types=1);

namespace App\Services\Storage;

/**
 * Resolves the active storage adapter strictly according to deployment capabilities.
 */
final class StorageManager
{
    /** @var array<string, mixed> */
    private array $config;

    private StorageInterface $adapter;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->adapter = $this->resolveAdapter();
    }

    public function adapter(): StorageInterface
    {
        return $this->adapter;
    }

    public function deploymentProfile(): string
    {
        return (string) ($this->config['deployment_profile'] ?? 'infinityfree');
    }

    public function isInfinityFree(): bool
    {
        return strtolower($this->deploymentProfile()) === 'infinityfree';
    }

    public function canUploadUserFiles(): bool
    {
        if ($this->isInfinityFree()) {
            return false;
        }
        return (bool) ($this->config['capabilities']['allow_user_uploads'] ?? false)
            && $this->adapter->supportsUserUploads();
    }

    public function canDistributePublicly(): bool
    {
        if ($this->isInfinityFree()) {
            return false;
        }
        return (bool) ($this->config['capabilities']['allow_public_distribution'] ?? false)
            && $this->adapter->supportsPublicDistribution();
    }

    public function isCronSupported(): bool
    {
        if ($this->isInfinityFree()) {
            return false;
        }
        return (bool) ($this->config['capabilities']['cron_supported'] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function capabilityReport(): array
    {
        return array_merge($this->adapter->capabilities(), [
            'deployment_profile' => $this->deploymentProfile(),
            'cron_supported' => $this->isCronSupported(),
            'effective_user_uploads' => $this->canUploadUserFiles(),
            'effective_public_distribution' => $this->canDistributePublicly(),
        ]);
    }

    private function resolveAdapter(): StorageInterface
    {
        // Hard safety gate: InfinityFree profile ALWAYS resolves to the disabled adapter.
        if ($this->isInfinityFree()) {
            return new DisabledInfinityFreeStorage();
        }

        $driver = (string) ($this->config['driver'] ?? 'infinityfree_disabled');
        $allowUploads = (bool) ($this->config['capabilities']['allow_user_uploads'] ?? false);

        if ($driver === 'local_development') {
            $root = (string) ($this->config['drivers']['local_development']['root'] ?? '');
            return new LocalDevelopmentStorage($root, $allowUploads);
        }

        if ($driver === 'approved_production') {
            $root = (string) ($this->config['drivers']['approved_production']['root'] ?? '');
            $allowPublic = (bool) ($this->config['capabilities']['allow_public_distribution'] ?? false);
            return new ApprovedProductionStorage($root, $allowUploads, $allowPublic);
        }

        return new DisabledInfinityFreeStorage();
    }
}
