<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Core\BaseService;
use App\Exceptions\ForbiddenException;
use App\Exceptions\StorageCapabilityException;
use App\Helpers\Uuid;
use App\Repositories\BillingRepository;
use App\Repositories\SystemRepository;

/**
 * File Lifecycle & Quota Reservation Service (Phase 08).
 * Strictly enforces InfinityFree deployment capabilities:
 * Under `infinityfree` profile, upload/retrieval/distribution ALWAYS throw StorageCapabilityException.
 */
final class FileLifecycleService extends BaseService
{
    /** @var array<int, string> */
    private const ALLOWED_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'docx', 'mp3', 'mp4'];

    /** @var array<int, string> */
    private const ALLOWED_MIMES = [
        'application/pdf', 'image/png', 'image/jpeg', 'image/webp',
        'text/plain', 'text/csv',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'audio/mpeg', 'video/mp4',
    ];

    private Application $app;
    private BillingRepository $billing;
    private SystemRepository $system;

    public function __construct(Application $app)
    {
        $this->app = $app;
        $db = $app->database();
        $this->billing = new BillingRepository($db);
        $this->system = new SystemRepository($db);
    }

    /**
     * Stores a file ONLY when the active deployment profile permits uploads (never on InfinityFree).
     *
     * @return array<string, mixed>
     */
    public function storePrivateFile(int $userId, string $originalFilename, string $contents, string $mimeType, int $retentionDays = 15): array
    {
        $storage = $this->app->storage();
        if (!$storage->canUploadUserFiles()) {
            throw new StorageCapabilityException(
                'User file uploads are disabled under the active deployment profile (' . $storage->deploymentProfile() . ').'
            );
        }

        $sizeBytes = strlen($contents);
        $maxFileSize = (int) $this->app->config()->get('storage.limits.max_file_size_bytes', 52428800);
        if ($sizeBytes <= 0 || $sizeBytes > $maxFileSize) {
            throw new \InvalidArgumentException('File size exceeds allowed limit.');
        }

        $ext = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true) || !in_array(strtolower($mimeType), self::ALLOWED_MIMES, true)) {
            throw new \InvalidArgumentException('Unsupported file type or MIME type.');
        }

        // Strict magic-byte validation for PDF uploads prevents disguised scripts/executables
        if ($ext === 'pdf' && strncmp($contents, '%PDF-', 5) !== 0) {
            throw new \InvalidArgumentException('Invalid PDF file header. Only genuine PDF documents are accepted.');
        }

        $quota = $this->reserveQuota($userId, $sizeBytes);
        $uuid = Uuid::v4();
        $storageKey = $userId . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        $checksum = hash('sha256', $contents);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + (max(1, $retentionDays) * 86400));

        try {
            $storage->adapter()->put($storageKey, $contents, $mimeType);
            $providerId = $this->ensureProviderId($storage->adapter()->driverName());

            $this->app->database()->execute(
                'INSERT INTO file_metadata (public_uuid, user_id, provider_id, original_filename, storage_key, mime_type, size_bytes, checksum_sha256, status, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$uuid, $userId, $providerId, basename($originalFilename), $storageKey, $mimeType, $sizeBytes, $checksum, 'active', $expiresAt]
            );
            $this->commitQuota($userId, $sizeBytes);
            $this->system->logAudit($userId, 'file.stored_private', 'file', $uuid, "Stored {$sizeBytes} bytes on {$storage->adapter()->driverName()}.");

            return [
                'public_uuid' => $uuid,
                'storage_key' => $storageKey,
                'size_bytes' => $sizeBytes,
                'checksum_sha256' => $checksum,
                'expires_at' => $expiresAt,
                'status' => 'active',
                'allocated_bytes' => $quota['allocated_bytes'],
            ];
        } catch (\Throwable $e) {
            $this->releaseReservation($userId, $sizeBytes);
            throw $e;
        }
    }

    public function readPrivateFileForOwner(string $publicUuid, int $requesterId): string
    {
        if (!$this->app->storage()->canUploadUserFiles()) {
            throw new StorageCapabilityException('File retrieval is disabled on this deployment profile.');
        }

        $row = $this->app->database()->fetchOne(
            'SELECT * FROM file_metadata WHERE public_uuid = ? AND deleted_at IS NULL LIMIT 1',
            [$publicUuid]
        );
        if ($row === null) {
            throw new \RuntimeException('File metadata not found.');
        }
        if ((int) $row['user_id'] !== $requesterId) {
            throw new ForbiddenException('You do not own this file.');
        }
        if ((string) $row['status'] !== 'active') {
            throw new ForbiddenException('File is not active (status: ' . $row['status'] . ').');
        }
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            throw new ForbiddenException('File has expired.');
        }

        return $this->app->storage()->adapter()->get((string) $row['storage_key']);
    }

    /**
     * Returns metadata + file contents for a PDF record ONLY when public distribution is explicitly permitted
     * by the active deployment profile (NEVER on InfinityFree).
     *
     * @return array{metadata: array<string, mixed>, contents: string}
     */
    public function readDistributedPdf(string $publicUuid): array
    {
        if (!$this->app->storage()->canDistributePublicly()) {
            throw new StorageCapabilityException('Public PDF distribution is disabled on this hosting profile.');
        }

        $row = $this->app->database()->fetchOne(
            "SELECT * FROM file_metadata WHERE public_uuid = ? AND mime_type = 'application/pdf' AND deleted_at IS NULL LIMIT 1",
            [$publicUuid]
        );
        if ($row === null || (string) $row['status'] !== 'active') {
            throw new \RuntimeException('PDF document not found or inactive.');
        }
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            throw new ForbiddenException('PDF link has expired.');
        }

        $contents = $this->app->storage()->adapter()->get((string) $row['storage_key']);
        $this->app->database()->execute(
            'UPDATE file_metadata SET download_count = download_count + 1, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [(int) $row['id']]
        );
        return ['metadata' => $row, 'contents' => $contents];
    }

    public function findFileIdByUuid(string $publicUuid): ?int
    {
        $row = $this->app->database()->fetchOne(
            'SELECT id FROM file_metadata WHERE public_uuid = ? AND deleted_at IS NULL LIMIT 1',
            [$publicUuid]
        );
        return $row !== null ? (int) $row['id'] : null;
    }

    public function markDeletedForOwner(string $publicUuid, int $requesterId): void
    {
        $row = $this->app->database()->fetchOne(
            'SELECT * FROM file_metadata WHERE public_uuid = ? AND deleted_at IS NULL LIMIT 1',
            [$publicUuid]
        );
        if ($row === null) {
            return;
        }
        if ((int) $row['user_id'] !== $requesterId) {
            throw new ForbiddenException('You do not own this file.');
        }

        $this->app->database()->execute(
            "UPDATE file_metadata SET status = 'deleted', deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
            [(int) $row['id']]
        );
        $this->app->database()->execute(
            'UPDATE storage_quotas
             SET used_bytes = CASE WHEN used_bytes >= ? THEN used_bytes - ? ELSE 0 END,
                 updated_at = CURRENT_TIMESTAMP
             WHERE user_id = ?',
            [(int) $row['size_bytes'], (int) $row['size_bytes'], $requesterId]
        );
        if ($this->app->storage()->canUploadUserFiles() && !empty($row['storage_key'])) {
            $this->app->storage()->adapter()->delete((string) $row['storage_key']);
        }
    }

    /**
     * Atomically reserves storage quota without allowing concurrent over-reservation.
     *
     * @return array{allocated_bytes: int, used_bytes: int, reserved_bytes: int}
     */
    public function reserveQuota(int $userId, int $bytes): array
    {
        if ($bytes <= 0) {
            throw new \InvalidArgumentException('Reservation size must be positive.');
        }

        return $this->app->database()->transaction(function () use ($userId, $bytes): array {
            $db = $this->app->database();
            // Race-safe first-time quota row initialization
            if ($db->driver() === 'mysql') {
                $db->execute(
                    'INSERT IGNORE INTO storage_quotas (user_id, allocated_bytes, used_bytes, reserved_bytes) VALUES (?, 104857600, 0, 0)',
                    [$userId]
                );
            } else {
                $db->execute(
                    'INSERT OR IGNORE INTO storage_quotas (user_id, allocated_bytes, used_bytes, reserved_bytes) VALUES (?, 104857600, 0, 0)',
                    [$userId]
                );
            }

            // Single atomic conditional UPDATE prevents concurrent over-reservation on InnoDB and SQLite
            $affected = $db->execute(
                'UPDATE storage_quotas
                 SET reserved_bytes = reserved_bytes + ?, updated_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND (used_bytes + reserved_bytes + ?) <= allocated_bytes',
                [$bytes, $userId, $bytes]
            );

            if ($affected !== 1) {
                throw new \RuntimeException('Storage quota exceeded.');
            }

            $updated = $this->billing->quotaForUser($userId);
            return [
                'allocated_bytes' => (int) ($updated['allocated_bytes'] ?? 104857600),
                'used_bytes' => (int) ($updated['used_bytes'] ?? 0),
                'reserved_bytes' => (int) ($updated['reserved_bytes'] ?? 0),
            ];
        });
    }

    public function commitQuota(int $userId, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }
        // Only commit bytes that are actually reserved (prevents used_bytes drift on repeated commit)
        $affected = $this->app->database()->execute(
            'UPDATE storage_quotas
             SET reserved_bytes = reserved_bytes - ?,
                 used_bytes = used_bytes + ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE user_id = ? AND reserved_bytes >= ?',
            [$bytes, $bytes, $userId, $bytes]
        );
        if ($affected !== 1) {
            throw new \RuntimeException('Cannot commit quota: insufficient reserved bytes.');
        }
    }

    public function releaseReservation(int $userId, int $bytes): void
    {
        $this->app->database()->execute(
            'UPDATE storage_quotas
             SET reserved_bytes = CASE WHEN reserved_bytes >= ? THEN reserved_bytes - ? ELSE 0 END,
                 updated_at = CURRENT_TIMESTAMP
             WHERE user_id = ?',
            [$bytes, $bytes, $userId]
        );
    }

    private function ensureProviderId(string $driverCode): int
    {
        $row = $this->app->database()->fetchOne('SELECT id FROM storage_providers WHERE code = ? LIMIT 1', [$driverCode]);
        if ($row !== null) {
            return (int) $row['id'];
        }
        $this->app->database()->execute(
            'INSERT INTO storage_providers (code, name, supports_uploads, supports_public_distribution, is_active) VALUES (?, ?, 1, 0, 1)',
            [$driverCode, ucfirst(str_replace('_', ' ', $driverCode))]
        );
        return (int) $this->app->database()->lastInsertId();
    }
}
