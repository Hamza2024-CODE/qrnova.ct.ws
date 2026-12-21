<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\BaseRepository;

final class UserRepository extends BaseRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [strtolower(trim($email))]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.public_uuid = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$uuid]
        );
    }

    public function roleIdBySlug(string $slug): int
    {
        $row = $this->db->fetchOne('SELECT id FROM roles WHERE slug = ? LIMIT 1', [$slug]);
        if ($row === null) {
            throw new \RuntimeException("Role not found: {$slug}");
        }
        return (int) $row['id'];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $this->db->execute(
            'INSERT INTO users (public_uuid, role_id, full_name, email, password_hash, phone, company_name, locale, theme, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['public_uuid'],
                (int) $data['role_id'],
                $data['full_name'],
                strtolower(trim((string) $data['email'])),
                $data['password_hash'],
                $data['phone'] ?? null,
                $data['company_name'] ?? null,
                $data['locale'] ?? 'ar',
                $data['theme'] ?? 'light',
                $data['status'] ?? 'active',
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function updateProfile(int $userId, array $fields): void
    {
        $this->db->execute(
            'UPDATE users SET full_name = ?, phone = ?, company_name = ?, locale = ?, theme = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?',
            [
                $fields['full_name'],
                $fields['phone'] ?? null,
                $fields['company_name'] ?? null,
                $fields['locale'] ?? 'ar',
                $fields['theme'] ?? 'light',
                $userId,
            ]
        );
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $this->db->execute(
            'UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$passwordHash, $userId]
        );
    }

    public function updateStatus(int $userId, string $status): void
    {
        $this->db->execute(
            'UPDATE users SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$status, $userId]
        );
    }

    public function updateRole(int $userId, int $roleId): void
    {
        $this->db->execute(
            'UPDATE users SET role_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$roleId, $userId]
        );
    }

    public function touchLastLogin(int $userId): void
    {
        $this->db->execute('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?', [$userId]);
    }

    public function requestDeletion(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET deletion_requested_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$userId]
        );
    }

    public function enableMfa(int $userId, string $secret, string $recoveryCodesJson): void
    {
        $this->db->execute(
            'UPDATE users SET mfa_enabled = 1, mfa_secret = ?, mfa_recovery_codes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$secret, $recoveryCodesJson, $userId]
        );
    }

    public function recordLoginAttempt(string $email, string $ipHash, bool $succeeded): void
    {
        $this->db->execute(
            'INSERT INTO login_attempts (email, ip_hash, succeeded) VALUES (?, ?, ?)',
            [strtolower(trim($email)), $ipHash, $succeeded ? 1 : 0]
        );
    }

    public function countRecentFailedAttempts(string $email, string $ipHash, string $sinceUtc): int
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt FROM login_attempts
             WHERE (email = ? OR ip_hash = ?) AND succeeded = 0 AND attempted_at >= ?',
            [strtolower(trim($email)), $ipHash, $sinceUtc]
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public function createPasswordReset(int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->db->execute(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, $tokenHash, $expiresAt]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findValidPasswordReset(string $tokenHash): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM password_reset_tokens
             WHERE token_hash = ? AND used_at IS NULL AND expires_at >= ?
             LIMIT 1',
            [$tokenHash, gmdate('Y-m-d H:i:s')]
        );
    }

    public function markPasswordResetUsed(int $id): void
    {
        $this->db->execute(
            'UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP WHERE id = ?',
            [$id]
        );
    }

    public function createSession(int $userId, string $tokenHash, string $type, string $ipHash, string $userAgent, string $expiresAt): void
    {
        $this->db->execute(
            'INSERT INTO user_sessions (user_id, token_hash, session_type, ip_hash, user_agent, expires_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $tokenHash, $type, $ipHash, substr($userAgent, 0, 255), $expiresAt]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findValidSessionByTokenHash(string $tokenHash): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM user_sessions WHERE token_hash = ? AND expires_at >= ? LIMIT 1',
            [$tokenHash, gmdate('Y-m-d H:i:s')]
        );
    }

    public function deleteSessionByTokenHash(string $tokenHash): void
    {
        $this->db->execute('DELETE FROM user_sessions WHERE token_hash = ?', [$tokenHash]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveSessions(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT id, session_type, user_agent, expires_at, last_active_at, created_at
             FROM user_sessions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20',
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(string $search = '', int $limit = 50, int $offset = 0): array
    {
        if ($search !== '') {
            $like = '%' . $search . '%';
            return $this->db->fetchAll(
                'SELECT u.id, u.public_uuid, u.full_name, u.email, u.status, u.locale, u.created_at, u.last_login_at, u.deletion_requested_at,
                        r.slug AS role_slug, r.name AS role_name
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 WHERE u.deleted_at IS NULL AND (u.full_name LIKE ? OR u.email LIKE ?)
                 ORDER BY u.created_at DESC LIMIT ? OFFSET ?',
                [$like, $like, $limit, $offset]
            );
        }

        return $this->db->fetchAll(
            'SELECT u.id, u.public_uuid, u.full_name, u.email, u.status, u.locale, u.created_at, u.last_login_at, u.deletion_requested_at,
                    r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.deleted_at IS NULL
             ORDER BY u.created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public function countAll(): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM users WHERE deleted_at IS NULL');
        return (int) ($row['cnt'] ?? 0);
    }

    public function countByStatus(string $status): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM users WHERE status = ? AND deleted_at IS NULL', [$status]);
        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRoles(): array
    {
        return $this->db->fetchAll('SELECT * FROM roles ORDER BY id ASC');
    }
}
