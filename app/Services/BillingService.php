<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Core\BaseService;
use App\Exceptions\ValidationException;
use App\Helpers\Uuid;
use App\Repositories\BillingRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;

/**
 * Subscription Engine & Manual BaridiMob Payment Verification Service (Phases 10 & 11).
 * Never activates a paid subscription before authorized administrator verification.
 */
final class BillingService extends BaseService
{
    private Application $app;
    private BillingRepository $billing;
    private UserRepository $users;
    private SystemRepository $system;

    public function __construct(Application $app)
    {
        $this->app = $app;
        $db = $app->database();
        $this->billing = new BillingRepository($db);
        $this->users = new UserRepository($db);
        $this->system = new SystemRepository($db);
    }

    /**
     * Submits a manual BaridiMob / bank transfer payment request awaiting admin review.
     *
     * @return array<string, mixed>
     */
    public function submitManualPayment(int $userId, int $planId, string $method, string $txReference, string $senderNote = ''): array
    {
        $plan = $this->billing->findPlanById($planId);
        if ($plan === null || empty($plan['active'])) {
            throw new ValidationException(['plan_id' => ['Selected subscription plan is not available.']]);
        }

        if ((float) $plan['price'] <= 0.0) {
            throw new ValidationException(['plan_id' => ['Free plan does not require a payment transaction.']]);
        }

        if (!in_array($method, ['baridimob', 'bank_transfer'], true)) {
            $method = 'baridimob';
        }

        $txReference = strtoupper(trim($txReference));
        if (strlen($txReference) < 4) {
            throw new ValidationException(['transaction_reference' => ['Please provide a valid transaction reference.']]);
        }

        if ($this->billing->txReferenceExists($method, $txReference)) {
            throw new ValidationException(['transaction_reference' => ['This transaction reference has already been submitted.']]);
        }

        $orderRef = Uuid::orderRef('QRN');
        $paymentId = $this->billing->createPayment([
            'order_reference' => $orderRef,
            'user_id' => $userId,
            'plan_id' => $planId,
            'amount' => (float) $plan['price'],
            'currency' => (string) ($plan['currency'] ?? 'DZD'),
            'method' => $method,
            'transaction_reference' => $txReference,
            'sender_note' => substr(trim($senderNote), 0, 500),
            'status' => 'pending',
        ]);

        $this->system->notify(
            $userId,
            'payment_submitted',
            'Payment request received',
            "Order {$orderRef} (ref: {$txReference}) is pending administrator verification."
        );
        $this->system->logActivity($userId, 'payment_submitted', "Submitted {$method} payment reference {$txReference} for {$plan['name']}.");
        $this->system->logAudit($userId, 'payment.submitted', 'payment', (string) $paymentId, "Order {$orderRef}, plan {$plan['slug']}, tx {$txReference}");

        $payment = $this->billing->findPaymentById($paymentId);
        return $payment ?? ['id' => $paymentId, 'order_reference' => $orderRef];
    }

    /**
     * Atomically verifies a pending payment, activates the subscription, updates quota,
     * issues a transaction-safe sequential invoice, notifies the user, and writes an audit log.
     *
     * @return array<string, mixed>
     */
    public function approvePayment(int $paymentId, int $reviewerId, string $adminNote = ''): array
    {
        return $this->app->database()->transaction(function () use ($paymentId, $reviewerId, $adminNote): array {
            $payment = $this->billing->findPaymentById($paymentId);
            if ($payment === null) {
                throw new \RuntimeException('Payment record not found.');
            }
            if (!in_array((string) $payment['status'], ['pending', 'under_review'], true)) {
                throw new \RuntimeException('Payment has already been processed (idempotency guard).');
            }

            $userId = (int) $payment['user_id'];
            $planId = (int) $payment['plan_id'];
            $plan = $this->billing->findPlanById($planId);
            if ($plan === null) {
                throw new \RuntimeException('Associated subscription plan not found.');
            }

            $now = gmdate('Y-m-d H:i:s');
            $duration = ((string) ($plan['billing_period'] ?? 'monthly')) === 'yearly' ? '+365 days' : '+30 days';
            $endsAt = gmdate('Y-m-d H:i:s', strtotime($duration) ?: (time() + 2592000));

            // 1. Atomic status guard prevents double approval under concurrency
            $this->billing->expireOtherActiveSubscriptions($userId);
            $subId = $this->billing->createSubscription($userId, $planId, 'active', $now, $endsAt);

            $updated = $this->billing->updatePaymentStatusAtomic($paymentId, 'verified', $reviewerId, $subId, null, $adminNote);
            if ($updated !== 1) {
                throw new \RuntimeException('Payment approval conflict — already processed.');
            }

            // 2. Recalculate storage quota metadata safely without deleting user data
            $this->billing->upsertQuota($userId, (int) $plan['storage_limit_bytes']);

            // 3. Upgrade role to premium_user if currently free_user (never downgrade admins!)
            $user = $this->users->findById($userId);
            if ($user !== null && (string) $user['role_slug'] === 'free_user') {
                $this->users->updateRole($userId, $this->users->roleIdBySlug('premium_user'));
            }

            // 4. Generate sequential invoice number inside transaction
            $invoiceNumber = $this->billing->nextInvoiceNumber((int) gmdate('Y'));
            $invoiceId = $this->billing->createInvoice([
                'invoice_number' => $invoiceNumber,
                'payment_id' => $paymentId,
                'user_id' => $userId,
                'plan_name' => (string) $plan['name'],
                'amount' => (float) $payment['amount'],
                'currency' => (string) ($payment['currency'] ?? 'DZD'),
                'billing_period_start' => $now,
                'billing_period_end' => $endsAt,
            ]);

            $this->system->notify(
                $userId,
                'payment_verified',
                'Payment Verified',
                "Your {$plan['name']} subscription is active until {$endsAt}. Invoice: {$invoiceNumber}."
            );
            $this->system->logActivity($userId, 'subscription_activated', "Plan {$plan['name']} activated (invoice {$invoiceNumber}).");
            $this->system->logAudit($reviewerId, 'payment.approved', 'payment', (string) $paymentId, "Verified payment, activated sub #{$subId}, issued {$invoiceNumber}.");

            return [
                'payment_id' => $paymentId,
                'subscription_id' => $subId,
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'ends_at' => $endsAt,
            ];
        });
    }

    public function rejectPayment(int $paymentId, int $reviewerId, string $reason, string $adminNote = ''): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new ValidationException(['rejection_reason' => ['Rejection reason is required.']]);
        }

        $this->app->database()->transaction(function () use ($paymentId, $reviewerId, $reason, $adminNote): void {
            $payment = $this->billing->findPaymentById($paymentId);
            if ($payment === null) {
                throw new \RuntimeException('Payment record not found.');
            }
            $updated = $this->billing->updatePaymentStatusAtomic($paymentId, 'rejected', $reviewerId, null, $reason, $adminNote);
            if ($updated !== 1) {
                throw new \RuntimeException('Payment has already been processed.');
            }

            $userId = (int) $payment['user_id'];
            $this->system->notify(
                $userId,
                'payment_rejected',
                'Payment Rejected',
                "Order {$payment['order_reference']} was rejected. Reason: {$reason}"
            );
            $this->system->logAudit($reviewerId, 'payment.rejected', 'payment', (string) $paymentId, "Rejected: {$reason}");
        });
    }

    /**
     * Switches user back to Free plan metadata without deleting their QR/barcode records.
     */
    public function cancelActiveSubscription(int $userId): bool
    {
        $active = $this->billing->activeSubscriptionForUser($userId);
        if ($active === null || (string) $active['plan_slug'] === 'free') {
            return false;
        }

        $this->app->database()->transaction(function () use ($userId, $active): void {
            $this->billing->cancelSubscription((int) $active['id'], $userId);
            $freePlan = $this->billing->findPlanBySlug('free');
            if ($freePlan !== null) {
                $this->billing->createSubscription($userId, (int) $freePlan['id'], 'active', gmdate('Y-m-d H:i:s'), null);
                $this->billing->upsertQuota($userId, (int) $freePlan['storage_limit_bytes']);
            }
            $this->system->logActivity($userId, 'subscription_cancelled', "Cancelled {$active['plan_name']} subscription.");
            $this->system->logAudit($userId, 'subscription.cancelled', 'subscription', (string) $active['id'], 'Cancelled by user.');
        });

        return true;
    }

    /**
     * Returns effective entitlements for a user (falls back safely to Free plan limits).
     *
     * @return array<string, mixed>
     */
    public function entitlementsForUser(int $userId): array
    {
        $sub = $this->billing->activeSubscriptionForUser($userId);
        if ($sub !== null) {
            return $sub;
        }
        $free = $this->billing->findPlanBySlug('free');
        return [
            'plan_name' => $free['name'] ?? 'Free',
            'plan_slug' => 'free',
            'storage_limit_bytes' => (int) ($free['storage_limit_bytes'] ?? 104857600),
            'active_qr_limit' => (int) ($free['active_qr_limit'] ?? 10),
            'retention_days' => (int) ($free['retention_days'] ?? 15),
            'dynamic_qr_enabled' => 0,
            'analytics_enabled' => 0,
            'svg_pdf_export_enabled' => 0,
            'status' => 'active',
            'ends_at' => null,
        ];
    }
}
