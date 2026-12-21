<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\BaseRepository;

final class BarcodeRepository extends BaseRepository
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $this->db->execute(
            'INSERT INTO barcode_records (user_id, public_uuid, format, title, payload, configuration, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $data['user_id'],
                $data['public_uuid'],
                $data['format'],
                $data['title'],
                $data['payload'],
                $data['configuration'] ?? null,
                'active',
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuidForUser(string $uuid, int $userId): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM barcode_records WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1',
            [$uuid, $userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId, int $limit = 30, int $offset = 0): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM barcode_records WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        );
    }

    public function countByUser(int $userId): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt FROM barcode_records WHERE user_id = ? AND deleted_at IS NULL',
            [$userId]
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public function countAll(): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM barcode_records WHERE deleted_at IS NULL');
        return (int) ($row['cnt'] ?? 0);
    }

    public function existsDuplicateForUser(int $userId, string $format, string $payload): bool
    {
        $row = $this->db->fetchOne(
            'SELECT id FROM barcode_records WHERE user_id = ? AND format = ? AND payload = ? AND deleted_at IS NULL LIMIT 1',
            [$userId, $format, $payload]
        );
        return $row !== null;
    }

    public function softDeleteForUser(string $uuid, int $userId): int
    {
        return $this->db->execute(
            "UPDATE barcode_records SET status = 'deleted', deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL",
            [$uuid, $userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllAdmin(int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT b.*, u.email AS owner_email
             FROM barcode_records b
             INNER JOIN users u ON u.id = b.user_id
             WHERE b.deleted_at IS NULL
             ORDER BY b.created_at DESC LIMIT ?',
            [$limit]
        );
    }
}
