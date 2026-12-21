<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\BaseRepository;

final class QrRepository extends BaseRepository
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $this->db->execute(
            'INSERT INTO qr_codes (user_id, category_id, file_id, public_uuid, type, title, payload, destination_url, qr_configuration, is_dynamic, status, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $data['user_id'],
                $data['category_id'] ?? null,
                $data['file_id'] ?? null,
                $data['public_uuid'],
                $data['type'],
                $data['title'],
                $data['payload'],
                $data['destination_url'] ?? null,
                $data['qr_configuration'] ?? null,
                !empty($data['is_dynamic']) ? 1 : 0,
                $data['status'] ?? 'active',
                $data['expires_at'] ?? null,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM qr_codes WHERE public_uuid = ? AND deleted_at IS NULL LIMIT 1',
            [$uuid]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuidForUser(string $uuid, int $userId): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM qr_codes WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1',
            [$uuid, $userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId, string $search = '', string $status = '', int $limit = 15, int $offset = 0): array
    {
        $where = ['user_id = ?', 'deleted_at IS NULL'];
        $params = [$userId];

        if ($search !== '') {
            $where[] = '(title LIKE ? OR type LIKE ? OR payload LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll(
            'SELECT * FROM qr_codes WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT ? OFFSET ?',
            $params
        );
    }

    public function countByUser(int $userId, bool $activeOnly = false): int
    {
        $sql = 'SELECT COUNT(*) AS cnt FROM qr_codes WHERE user_id = ? AND deleted_at IS NULL';
        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }
        $row = $this->db->fetchOne($sql, [$userId]);
        return (int) ($row['cnt'] ?? 0);
    }

    public function countDynamicByUser(int $userId): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM qr_codes WHERE user_id = ? AND is_dynamic = 1 AND status = 'active' AND deleted_at IS NULL",
            [$userId]
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public function totalScansByUser(int $userId): int
    {
        $row = $this->db->fetchOne(
            'SELECT COALESCE(SUM(scan_count), 0) AS total FROM qr_codes WHERE user_id = ? AND deleted_at IS NULL',
            [$userId]
        );
        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function updateForUser(string $uuid, int $userId, array $fields): int
    {
        return $this->db->execute(
            'UPDATE qr_codes SET title = ?, payload = ?, destination_url = ?, qr_configuration = ?, status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL',
            [
                $fields['title'],
                $fields['payload'],
                $fields['destination_url'] ?? null,
                $fields['qr_configuration'] ?? null,
                $fields['status'] ?? 'active',
                $uuid,
                $userId,
            ]
        );
    }

    public function toggleStatusForUser(string $uuid, int $userId, string $status): int
    {
        return $this->db->execute(
            'UPDATE qr_codes SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL',
            [$status, $uuid, $userId]
        );
    }

    public function softDeleteForUser(string $uuid, int $userId): int
    {
        return $this->db->execute(
            "UPDATE qr_codes SET status = 'deleted', deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE public_uuid = ? AND user_id = ? AND deleted_at IS NULL",
            [$uuid, $userId]
        );
    }

    /**
     * @param array<string, mixed> $scan
     */
    public function recordScan(int $qrId, array $scan): void
    {
        $this->db->execute(
            'INSERT INTO qr_scans (qr_id, country_code, device_type, browser_family, os_family, referrer_domain, visitor_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $qrId,
                $scan['country_code'] ?? null,
                $scan['device_type'] ?? 'desktop',
                $scan['browser_family'] ?? 'Other',
                $scan['os_family'] ?? 'Other',
                $scan['referrer_domain'] ?? null,
                $scan['visitor_hash'] ?? null,
            ]
        );
        $this->db->execute('UPDATE qr_codes SET scan_count = scan_count + 1 WHERE id = ?', [$qrId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topQrForUser(int $userId, int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT public_uuid, title, type, scan_count, is_dynamic, status
             FROM qr_codes WHERE user_id = ? AND deleted_at IS NULL
             ORDER BY scan_count DESC, created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function scanBreakdownByColumn(int $userId, string $column): array
    {
        $allowed = ['device_type', 'browser_family', 'os_family', 'referrer_domain'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }
        return $this->db->fetchAll(
            "SELECT COALESCE(s.{$column}, 'Unknown') AS label, COUNT(*) AS cnt
             FROM qr_scans s
             INNER JOIN qr_codes q ON q.id = s.qr_id
             WHERE q.user_id = ? AND q.deleted_at IS NULL
             GROUP BY label ORDER BY cnt DESC LIMIT 10",
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTemplates(): array
    {
        return $this->db->fetchAll('SELECT * FROM qr_templates WHERE active = 1 ORDER BY is_premium ASC, id ASC');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllAdmin(int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT q.*, u.email AS owner_email
             FROM qr_codes q
             INNER JOIN users u ON u.id = q.user_id
             WHERE q.deleted_at IS NULL
             ORDER BY q.created_at DESC LIMIT ?',
            [$limit]
        );
    }

    public function countAll(): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM qr_codes WHERE deleted_at IS NULL');
        return (int) ($row['cnt'] ?? 0);
    }

    public function countDynamicAll(): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM qr_codes WHERE is_dynamic = 1 AND deleted_at IS NULL');
        return (int) ($row['cnt'] ?? 0);
    }

    public function totalScansAll(): int
    {
        $row = $this->db->fetchOne('SELECT COALESCE(SUM(scan_count), 0) AS total FROM qr_codes WHERE deleted_at IS NULL');
        return (int) ($row['total'] ?? 0);
    }
}
