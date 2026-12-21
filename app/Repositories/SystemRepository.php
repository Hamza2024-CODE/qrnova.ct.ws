<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\BaseRepository;

final class SystemRepository extends BaseRepository
{
    public function saveContactMessage(string $fullName, string $email, string $subject, string $message, string $locale): int
    {
        $this->db->execute(
            'INSERT INTO contact_messages (full_name, email, subject, message, locale) VALUES (?, ?, ?, ?, ?)',
            [$fullName, strtolower(trim($email)), $subject, $message, $locale]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listContactMessages(int $limit = 50): array
    {
        return $this->db->fetchAll('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ?', [$limit]);
    }

    public function notify(int $userId, string $type, string $title, string $message): void
    {
        $this->db->execute(
            'INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)',
            [$userId, $type, $title, $message]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listNotifications(int $userId, int $limit = 30): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    public function countUnreadNotifications(int $userId): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
        return (int) ($row['cnt'] ?? 0);
    }

    public function markAllNotificationsRead(int $userId): void
    {
        $this->db->execute(
            'UPDATE notifications SET is_read = 1, read_at = CURRENT_TIMESTAMP WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
    }

    public function createTicket(string $ticketRef, int $userId, string $subject, string $message, string $priority = 'normal'): int
    {
        $this->db->execute(
            'INSERT INTO support_tickets (ticket_ref, user_id, subject, message, priority) VALUES (?, ?, ?, ?, ?)',
            [$ticketRef, $userId, $subject, $message, $priority]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTicketsByUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 30',
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listTicketsAdmin(int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT t.*, u.email AS user_email
             FROM support_tickets t
             INNER JOIN users u ON u.id = t.user_id
             ORDER BY t.created_at DESC LIMIT ?',
            [$limit]
        );
    }

    public function replyTicket(int $ticketId, int $adminId, string $reply, string $status): void
    {
        $this->db->execute(
            'UPDATE support_tickets SET admin_reply = ?, replied_by = ?, replied_at = CURRENT_TIMESTAMP, status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?',
            [$reply, $adminId, $status, $ticketId]
        );
    }

    public function logAudit(?int $actorUserId, string $action, string $entityType, ?string $entityId, string $details, ?string $ipHash = null, ?string $userAgent = null): void
    {
        $this->db->execute(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details, ip_hash, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$actorUserId, $action, $entityType, $entityId, substr($details, 0, 1000), $ipHash, $userAgent !== null ? substr($userAgent, 0, 255) : null]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAuditLogs(int $limit = 80): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, u.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             ORDER BY a.created_at DESC LIMIT ?',
            [$limit]
        );
    }

    public function logActivity(int $userId, string $eventType, string $description): void
    {
        $this->db->execute(
            'INSERT INTO user_activity (user_id, event_type, description) VALUES (?, ?, ?)',
            [$userId, $eventType, substr($description, 0, 255)]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActivity(int $userId, int $limit = 15): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM user_activity WHERE user_id = ? ORDER BY created_at DESC LIMIT ?',
            [$userId, $limit]
        );
    }

    public function getSetting(string $key, string $default = ''): string
    {
        $row = $this->db->fetchOne('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1', [$key]);
        return $row !== null && $row['setting_value'] !== null ? (string) $row['setting_value'] : $default;
    }

    /**
     * @return array<string, string>
     */
    public function getAllSettings(): array
    {
        $rows = $this->db->fetchAll('SELECT setting_key, setting_value FROM system_settings ORDER BY setting_key ASC');
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $out;
    }

    public function setSetting(string $key, string $value): void
    {
        $existing = $this->db->fetchOne('SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1', [$key]);
        if ($existing === null) {
            $this->db->execute('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)', [$key, $value]);
        } else {
            $this->db->execute(
                'UPDATE system_settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?',
                [$value, $key]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCleanupJobs(): array
    {
        return $this->db->fetchAll('SELECT * FROM cleanup_jobs ORDER BY id ASC');
    }

    public function updateCleanupJob(string $name, string $status, int $items, string $summary): void
    {
        $this->db->execute(
            'UPDATE cleanup_jobs SET last_run_at = CURRENT_TIMESTAMP, last_status = ?, items_processed = ?, summary = ?, updated_at = CURRENT_TIMESTAMP
             WHERE job_name = ?',
            [$status, $items, substr($summary, 0, 500), $name]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFileMetadataByUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT fm.*, sp.code AS provider_code, sp.name AS provider_name
             FROM file_metadata fm
             INNER JOIN storage_providers sp ON sp.id = fm.provider_id
             WHERE fm.user_id = ? AND fm.deleted_at IS NULL
             ORDER BY fm.created_at DESC LIMIT 50',
            [$userId]
        );
    }

    public function expireFileMetadata(string $nowUtc): int
    {
        return $this->db->execute(
            "UPDATE file_metadata SET status = 'expired', updated_at = CURRENT_TIMESTAMP
             WHERE status = 'active' AND expires_at IS NOT NULL AND expires_at < ?",
            [$nowUtc]
        );
    }

    public function purgeOldLoginAttempts(string $beforeUtc): int
    {
        return $this->db->execute('DELETE FROM login_attempts WHERE attempted_at < ?', [$beforeUtc]);
    }

    public function purgeExpiredPasswordResets(string $nowUtc): int
    {
        return $this->db->execute('DELETE FROM password_reset_tokens WHERE expires_at < ? OR used_at IS NOT NULL', [$nowUtc]);
    }
}
