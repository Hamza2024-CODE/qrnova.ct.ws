<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\CsvExporter;
use App\Repositories\BarcodeRepository;
use App\Repositories\BillingRepository;
use App\Repositories\QrRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\BillingService;
use App\Services\HealthService;
use App\Services\MaintenanceService;
use App\Services\ReportService;

/**
 * Enterprise Super Admin Control Center (Phases 11, 12, 13).
 */
final class AdminController extends BaseController
{
    private function adminId(): int
    {
        return (int) $this->app->session()->get('auth_user_id', 0);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        $userRepo = new UserRepository($db);
        $billingRepo = new BillingRepository($db);
        $qrRepo = new QrRepository($db);
        $barRepo = new BarcodeRepository($db);

        $metrics = [
            'users_total' => $userRepo->countAll(),
            'users_active' => $userRepo->countByStatus('active'),
            'users_suspended' => $userRepo->countByStatus('suspended'),
            'subs_free' => $billingRepo->countSubscriptionsByPlanType(false),
            'subs_paid' => $billingRepo->countSubscriptionsByPlanType(true),
            'pending_payments' => $billingRepo->countPendingPayments(),
            'verified_revenue' => $billingRepo->verifiedRevenueTotal(),
            'qr_total' => $qrRepo->countAll(),
            'qr_dynamic' => $qrRepo->countDynamicAll(),
            'qr_scans' => $qrRepo->totalScansAll(),
            'barcodes_total' => $barRepo->countAll(),
        ];

        return $this->render('admin/index', [
            'title' => $this->trans('app.admin_title'),
            'metrics' => $metrics,
            'health' => (new HealthService($this->app))->status(),
            'pendingQueue' => $billingRepo->listPaymentsAdmin('pending', 10),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/admin');
    }

    /** @param array<string, string> $params */
    public function users(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        $search = trim((string) $request->query('q', ''));
        $userRepo = new UserRepository($db);

        return $this->render('admin/users', [
            'title' => 'Users & Roles — Super Admin',
            'users' => $userRepo->listAll($search, 100, 0),
            'roles' => $userRepo->listRoles(),
            'search' => $search,
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/admin');
    }

    /** @param array<string, string> $params */
    public function updateUserStatus(Request $request, array $params = []): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $status = (string) $request->input('status', 'active');
        if (!in_array($status, ['active', 'suspended'], true)) {
            $status = 'active';
        }
        $db = $this->app->database();
        (new UserRepository($db))->updateStatus($id, $status);
        (new SystemRepository($db))->logAudit($this->adminId(), 'admin.user_status', 'user', (string) $id, "Set status to {$status}");
        $this->app->session()->flash('success', "User #{$id} status changed to {$status}.");
        return $this->redirectToRoute('admin.users');
    }

    /** @param array<string, string> $params */
    public function updateUserRole(Request $request, array $params = []): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $roleSlug = trim((string) $request->input('role_slug', 'free_user'));
        $allowed = ['super_admin', 'admin', 'support_agent', 'premium_user', 'free_user'];
        if (!in_array($roleSlug, $allowed, true)) {
            return $this->redirectToRoute('admin.users');
        }
        $db = $this->app->database();
        $userRepo = new UserRepository($db);
        $userRepo->updateRole($id, $userRepo->roleIdBySlug($roleSlug));
        (new SystemRepository($db))->logAudit($this->adminId(), 'admin.user_role', 'user', (string) $id, "Set role to {$roleSlug}");
        $this->app->session()->flash('success', "User #{$id} role changed to {$roleSlug}.");
        return $this->redirectToRoute('admin.users');
    }

    /** @param array<string, string> $params */
    public function updatePlan(Request $request, array $params = []): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $db = $this->app->database();
        (new BillingRepository($db))->updatePlan($id, [
            'name' => trim((string) $request->input('name', 'Plan')),
            'price' => max(0, (float) $request->input('price', 0)),
            'storage_limit_bytes' => max(0, (int) $request->input('storage_limit_mb', 100)) * 1048576,
            'active_qr_limit' => max(1, (int) $request->input('active_qr_limit', 10)),
            'retention_days' => max(1, (int) $request->input('retention_days', 15)),
            'dynamic_qr_enabled' => !empty($request->input('dynamic_qr_enabled')),
            'analytics_enabled' => !empty($request->input('analytics_enabled')),
            'svg_pdf_export_enabled' => !empty($request->input('svg_pdf_export_enabled')),
            'active' => !empty($request->input('active')),
        ]);
        (new SystemRepository($db))->logAudit($this->adminId(), 'admin.plan_updated', 'plan', (string) $id, 'Updated plan limits and pricing.');
        $this->app->session()->flash('success', "Plan #{$id} updated.");
        return $this->redirectToRoute('admin.settings');
    }

    /** @param array<string, string> $params */
    public function replyTicket(Request $request, array $params = []): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $reply = trim((string) $request->input('admin_reply', ''));
        $status = (string) $request->input('status', 'resolved');
        if (!in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            $status = 'resolved';
        }
        if ($reply !== '') {
            $db = $this->app->database();
            (new SystemRepository($db))->replyTicket($id, $this->adminId(), $reply, $status);
            (new SystemRepository($db))->logAudit($this->adminId(), 'admin.ticket_replied', 'support_ticket', (string) $id, "Status set to {$status}");
            $this->app->session()->flash('success', "Ticket #{$id} updated.");
        }
        return $this->redirectToRoute('admin.settings');
    }

    /** @param array<string, string> $params */
    public function catalog(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        return $this->render('admin/catalog', [
            'title' => 'Global QR & Barcode Catalog — Super Admin',
            'qrCodes' => (new QrRepository($db))->listAllAdmin(100),
            'barcodes' => (new BarcodeRepository($db))->listAllAdmin(100),
        ], 'layouts/admin');
    }

    /** @param array<string, string> $params */
    public function payments(Request $request, array $params = []): Response
    {
        $status = trim((string) $request->query('status', ''));
        $billingRepo = new BillingRepository($this->app->database());

        return $this->render('admin/payments', [
            'title' => 'Payment Verification Queue — Super Admin',
            'payments' => $billingRepo->listPaymentsAdmin($status, 100),
            'statusFilter' => $status,
            'invoices' => $billingRepo->listInvoicesAdmin(30),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/admin');
    }

    /** @param array<string, string> $params */
    public function approvePayment(Request $request, array $params = []): Response
    {
        $paymentId = (int) ($params['id'] ?? 0);
        try {
            $res = (new BillingService($this->app))->approvePayment(
                $paymentId,
                $this->adminId(),
                (string) $request->input('admin_note', '')
            );
            $this->app->session()->flash('success', "Payment approved. Subscription active until {$res['ends_at']}. Invoice {$res['invoice_number']} issued.");
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }
        return $this->redirectToRoute('admin.payments');
    }

    /** @param array<string, string> $params */
    public function rejectPayment(Request $request, array $params = []): Response
    {
        $paymentId = (int) ($params['id'] ?? 0);
        try {
            (new BillingService($this->app))->rejectPayment(
                $paymentId,
                $this->adminId(),
                (string) $request->input('rejection_reason', 'Unverified transaction reference'),
                (string) $request->input('admin_note', '')
            );
            $this->app->session()->flash('success', "Payment #{$paymentId} rejected.");
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }
        return $this->redirectToRoute('admin.payments');
    }

    /** @param array<string, string> $params */
    public function settings(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        $sysRepo = new SystemRepository($db);
        $billingRepo = new BillingRepository($db);

        return $this->render('admin/settings', [
            'title' => 'System Settings & Maintenance — Super Admin',
            'settings' => $sysRepo->getAllSettings(),
            'plans' => $billingRepo->listAllPlans(),
            'jobs' => $sysRepo->listCleanupJobs(),
            'auditLogs' => $sysRepo->listAuditLogs(40),
            'contactMessages' => $sysRepo->listContactMessages(30),
            'tickets' => $sysRepo->listTicketsAdmin(30),
            'mfaSetup' => $this->app->session()->getFlash('mfa_setup'),
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/admin');
    }

    /** @param array<string, string> $params */
    public function saveSettings(Request $request, array $params = []): Response
    {
        $sysRepo = new SystemRepository($this->app->database());
        $allowedKeys = [
            'platform_name', 'contact_email', 'default_locale', 'registration_enabled',
            'maintenance_mode', 'baridimob_rip', 'baridimob_account_holder',
            'baridimob_instructions', 'free_retention_days',
            'app_apk_url', 'app_apk_version', 'app_apk_size', 'app_apk_sha256',
        ];
        foreach ($allowedKeys as $key) {
            if ($request->input($key) !== null) {
                $sysRepo->setSetting($key, trim((string) $request->input($key)));
            }
        }
        $sysRepo->logAudit($this->adminId(), 'admin.settings_updated', 'settings', null, 'System settings saved.');
        $this->app->session()->flash('success', 'System settings updated.');
        return $this->redirectToRoute('admin.settings');
    }

    /** @param array<string, string> $params */
    public function runMaintenance(Request $request, array $params = []): Response
    {
        $res = (new MaintenanceService($this->app))->runAll($this->adminId());
        $this->app->session()->flash('success', 'Manual maintenance completed: ' . json_encode($res));
        return $this->redirectToRoute('admin.settings');
    }

    /** @param array<string, string> $params */
    public function setupMfa(Request $request, array $params = []): Response
    {
        $setup = (new AuthService($this->app))->setupMfa($this->adminId());
        $this->app->session()->flash('mfa_setup', $setup);
        $this->app->session()->flash('success', 'TOTP MFA secret generated. Save recovery codes securely.');
        return $this->redirectToRoute('admin.settings');
    }

    /** @param array<string, string> $params */
    public function exportCsv(Request $request, array $params = []): Response
    {
        $type = (string) ($params['type'] ?? 'users');
        $db = $this->app->database();

        if ($type === 'payments') {
            $rows = [];
            foreach ((new BillingRepository($db))->listPaymentsAdmin('', 500) as $p) {
                $rows[] = [$p['order_reference'], $p['user_email'], $p['plan_name'], $p['amount'], $p['currency'], $p['method'], $p['transaction_reference'], $p['status'], $p['created_at']];
            }
            return CsvExporter::download('qrnova-payments.csv', ['Order Ref', 'User', 'Plan', 'Amount', 'Currency', 'Method', 'Tx Ref', 'Status', 'Created UTC'], $rows);
        }

        if ($type === 'qr') {
            $rows = [];
            foreach ((new QrRepository($db))->listAllAdmin(500) as $q) {
                $rows[] = [$q['public_uuid'], $q['owner_email'], $q['title'], $q['type'], $q['is_dynamic'], $q['status'], $q['scan_count'], $q['created_at']];
            }
            return CsvExporter::download('qrnova-qr-codes.csv', ['UUID', 'Owner', 'Title', 'Type', 'Dynamic', 'Status', 'Scans', 'Created UTC'], $rows);
        }

        if ($type === 'barcodes') {
            $rows = [];
            foreach ((new BarcodeRepository($db))->listAllAdmin(500) as $b) {
                $rows[] = [$b['public_uuid'], $b['owner_email'], $b['title'], $b['format'], $b['payload'], $b['status'], $b['created_at']];
            }
            return CsvExporter::download('qrnova-barcodes.csv', ['UUID', 'Owner', 'Title', 'Format', 'Payload', 'Status', 'Created UTC'], $rows);
        }

        $rows = [];
        foreach ((new UserRepository($db))->listAll('', 500, 0) as $u) {
            $rows[] = [$u['public_uuid'], $u['full_name'], $u['email'], $u['role_slug'], $u['status'], $u['locale'], $u['created_at']];
        }
        return CsvExporter::download('qrnova-users.csv', ['UUID', 'Name', 'Email', 'Role', 'Status', 'Locale', 'Created UTC'], $rows);
    }

    /** @param array<string, string> $params */
    public function exportReportPdf(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        $metrics = [
            'Registered Users' => (new UserRepository($db))->countAll(),
            'Active Subscriptions (Free)' => (new BillingRepository($db))->countSubscriptionsByPlanType(false),
            'Active Subscriptions (Paid)' => (new BillingRepository($db))->countSubscriptionsByPlanType(true),
            'Pending Payments' => (new BillingRepository($db))->countPendingPayments(),
            'Verified Revenue (DZD)' => number_format((new BillingRepository($db))->verifiedRevenueTotal(), 2),
            'Total QR Codes' => (new QrRepository($db))->countAll(),
            'Total Dynamic QR' => (new QrRepository($db))->countDynamicAll(),
            'Total QR Scans' => (new QrRepository($db))->totalScansAll(),
            'Total Barcodes' => (new BarcodeRepository($db))->countAll(),
        ];
        $pdf = (new ReportService())->buildPlatformReportPdf($metrics);
        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="qrnova-platform-report.pdf"',
        ]);
    }
}
