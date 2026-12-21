<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\BaseRepository;

final class BillingRepository extends BaseRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActivePlans(): array
    {
        return $this->db->fetchAll('SELECT * FROM plans WHERE active = 1 ORDER BY sort_order ASC, price ASC');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAllPlans(): array
    {
        return $this->db->fetchAll('SELECT * FROM plans ORDER BY sort_order ASC, id ASC');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPlanById(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM plans WHERE id = ? LIMIT 1', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPlanBySlug(string $slug): ?array
    {
        return $this->db->fetchOne('SELECT * FROM plans WHERE slug = ? LIMIT 1', [$slug]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function updatePlan(int $id, array $fields): void
    {
        $this->db->execute(
            'UPDATE plans SET name = ?, price = ?, storage_limit_bytes = ?, active_qr_limit = ?, retention_days = ?,
                dynamic_qr_enabled = ?, analytics_enabled = ?, svg_pdf_export_enabled = ?, active = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?',
            [
                $fields['name'],
                (float) $fields['price'],
                (int) $fields['storage_limit_bytes'],
                (int) $fields['active_qr_limit'],
                (int) $fields['retention_days'],
                !empty($fields['dynamic_qr_enabled']) ? 1 : 0,
                !empty($fields['analytics_enabled']) ? 1 : 0,
                !empty($fields['svg_pdf_export_enabled']) ? 1 : 0,
                !empty($fields['active']) ? 1 : 0,
                $id,
            ]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function activeSubscriptionForUser(int $userId): ?array
    {
        return $this->db->fetchOne(
            "SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.price AS plan_price, p.currency AS plan_currency,
                    p.storage_limit_bytes, p.active_qr_limit, p.retention_days, p.dynamic_qr_enabled, p.analytics_enabled,
                    p.svg_pdf_export_enabled
             FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.user_id = ? AND s.status IN ('active', 'grace_period')
             ORDER BY s.id DESC LIMIT 1",
            [$userId]
        );
    }

    public function createSubscription(int $userId, int $planId, string $status, ?string $startsAt, ?string $endsAt): int
    {
        $this->db->execute(
            'INSERT INTO subscriptions (user_id, plan_id, status, starts_at, ends_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $planId, $status, $startsAt, $endsAt]
        );
        return (int) $this->db->lastInsertId();
    }

    public function expireOtherActiveSubscriptions(int $userId, int $exceptId = 0): void
    {
        if ($exceptId > 0) {
            $this->db->execute(
                "UPDATE subscriptions SET status = 'expired', updated_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND status IN ('active', 'grace_period') AND id != ?",
                [$userId, $exceptId]
            );
        } else {
            $this->db->execute(
                "UPDATE subscriptions SET status = 'expired', updated_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND status IN ('active', 'grace_period')",
                [$userId]
            );
        }
    }

    public function cancelSubscription(int $subscriptionId, int $userId): int
    {
        return $this->db->execute(
            "UPDATE subscriptions SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND user_id = ?",
            [$subscriptionId, $userId]
        );
    }

    public function expireOverdueSubscriptions(string $nowUtc): int
    {
        return $this->db->execute(
            "UPDATE subscriptions SET status = 'expired', updated_at = CURRENT_TIMESTAMP
             WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at < ?",
            [$nowUtc]
        );
    }

    public function countSubscriptionsByPlanType(bool $paid): int
    {
        $op = $paid ? '>' : '=';
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.status = 'active' AND p.price {$op} 0"
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public function upsertQuota(int $userId, int $allocatedBytes): void
    {
        $existing = $this->db->fetchOne('SELECT id FROM storage_quotas WHERE user_id = ? LIMIT 1', [$userId]);
        if ($existing === null) {
            $this->db->execute(
                'INSERT INTO storage_quotas (user_id, allocated_bytes, used_bytes, reserved_bytes) VALUES (?, ?, 0, 0)',
                [$userId, $allocatedBytes]
            );
        } else {
            $this->db->execute(
                'UPDATE storage_quotas SET allocated_bytes = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?',
                [$allocatedBytes, $userId]
            );
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function quotaForUser(int $userId): ?array
    {
        return $this->db->fetchOne('SELECT * FROM storage_quotas WHERE user_id = ? LIMIT 1', [$userId]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPayment(array $data): int
    {
        $this->db->execute(
            'INSERT INTO payments (order_reference, user_id, plan_id, amount, currency, method, transaction_reference, sender_note, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['order_reference'],
                (int) $data['user_id'],
                (int) $data['plan_id'],
                (float) $data['amount'],
                $data['currency'] ?? 'DZD',
                $data['method'] ?? 'baridimob',
                $data['transaction_reference'],
                $data['sender_note'] ?? null,
                $data['status'] ?? 'pending',
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function txReferenceExists(string $method, string $txRef): bool
    {
        $row = $this->db->fetchOne(
            'SELECT id FROM payments WHERE method = ? AND transaction_reference = ? LIMIT 1',
            [$method, trim($txRef)]
        );
        return $row !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPaymentById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT pay.*, u.full_name AS user_name, u.email AS user_email, p.name AS plan_name, p.storage_limit_bytes, p.billing_period
             FROM payments pay
             INNER JOIN users u ON u.id = pay.user_id
             LEFT JOIN plans p ON p.id = pay.plan_id
             WHERE pay.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPaymentsByUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT pay.*, p.name AS plan_name
             FROM payments pay
             LEFT JOIN plans p ON p.id = pay.plan_id
             WHERE pay.user_id = ?
             ORDER BY pay.created_at DESC LIMIT 50',
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPaymentsAdmin(string $status = '', int $limit = 50): array
    {
        if ($status !== '') {
            return $this->db->fetchAll(
                'SELECT pay.*, u.full_name AS user_name, u.email AS user_email, p.name AS plan_name
                 FROM payments pay
                 INNER JOIN users u ON u.id = pay.user_id
                 LEFT JOIN plans p ON p.id = pay.plan_id
                 WHERE pay.status = ?
                 ORDER BY pay.created_at DESC LIMIT ?',
                [$status, $limit]
            );
        }

        return $this->db->fetchAll(
            'SELECT pay.*, u.full_name AS user_name, u.email AS user_email, p.name AS plan_name
             FROM payments pay
             INNER JOIN users u ON u.id = pay.user_id
             LEFT JOIN plans p ON p.id = pay.plan_id
             ORDER BY pay.created_at DESC LIMIT ?',
            [$limit]
        );
    }

    public function updatePaymentStatusAtomic(
        int $paymentId,
        string $newStatus,
        int $reviewerId,
        ?int $subscriptionId = null,
        ?string $rejectionReason = null,
        ?string $adminNote = null
    ): int {
        return $this->db->execute(
            "UPDATE payments
             SET status = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP, subscription_id = COALESCE(?, subscription_id),
                 rejection_reason = ?, admin_note = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status IN ('pending', 'under_review')",
            [$newStatus, $reviewerId, $subscriptionId, $rejectionReason, $adminNote, $paymentId]
        );
    }

    public function countPendingPayments(): int
    {
        $row = $this->db->fetchOne("SELECT COUNT(*) AS cnt FROM payments WHERE status IN ('pending', 'under_review')");
        return (int) ($row['cnt'] ?? 0);
    }

    public function verifiedRevenueTotal(): float
    {
        $row = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'verified'");
        return (float) ($row['total'] ?? 0.0);
    }

    public function nextInvoiceNumber(int $year): string
    {
        $driver = $this->db->driver();
        if ($driver === 'mysql') {
            // Zero-deadlock atomic sequence upsert using direct X-lock and connection-scoped LAST_INSERT_ID()
            $this->db->execute(
                'INSERT INTO invoice_sequences (year, last_number)
                 VALUES (?, LAST_INSERT_ID(1))
                 ON DUPLICATE KEY UPDATE
                     last_number = LAST_INSERT_ID(last_number + 1),
                     updated_at = CURRENT_TIMESTAMP',
                [$year]
            );
            $next = (int) ($this->db->fetchOne('SELECT LAST_INSERT_ID() AS seq')['seq'] ?? 0);
            if ($next <= 0) {
                throw new \RuntimeException('Failed to allocate sequential invoice number.');
            }
        } else {
            $this->db->execute(
                'INSERT OR IGNORE INTO invoice_sequences (year, last_number) VALUES (?, 0)',
                [$year]
            );
            $row = $this->db->fetchOne('SELECT last_number FROM invoice_sequences WHERE year = ? LIMIT 1', [$year]);
            $next = ((int) ($row['last_number'] ?? 0)) + 1;
            $this->db->execute(
                'UPDATE invoice_sequences SET last_number = ?, updated_at = CURRENT_TIMESTAMP WHERE year = ?',
                [$next, $year]
            );
        }

        return sprintf('INV-%d-%06d', $year, $next);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createInvoice(array $data): int
    {
        $this->db->execute(
            'INSERT INTO invoices (invoice_number, payment_id, user_id, plan_name, amount, currency, billing_period_start, billing_period_end)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['invoice_number'],
                (int) $data['payment_id'],
                (int) $data['user_id'],
                $data['plan_name'],
                (float) $data['amount'],
                $data['currency'] ?? 'DZD',
                $data['billing_period_start'] ?? null,
                $data['billing_period_end'] ?? null,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findInvoiceByNumber(string $number): ?array
    {
        return $this->db->fetchOne(
            'SELECT i.*, u.full_name AS user_name, u.email AS user_email, u.company_name,
                    pay.order_reference, pay.transaction_reference, pay.method, pay.status AS payment_status
             FROM invoices i
             INNER JOIN users u ON u.id = i.user_id
             INNER JOIN payments pay ON pay.id = i.payment_id
             WHERE i.invoice_number = ? LIMIT 1',
            [$number]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listInvoicesByUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT i.*, pay.transaction_reference, pay.status AS payment_status
             FROM invoices i
             INNER JOIN payments pay ON pay.id = i.payment_id
             WHERE i.user_id = ? ORDER BY i.issued_at DESC LIMIT 50',
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listInvoicesAdmin(int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT i.*, u.email AS user_email, pay.transaction_reference, pay.status AS payment_status
             FROM invoices i
             INNER JOIN users u ON u.id = i.user_id
             INNER JOIN payments pay ON pay.id = i.payment_id
             ORDER BY i.issued_at DESC LIMIT ?',
            [$limit]
        );
    }
}
