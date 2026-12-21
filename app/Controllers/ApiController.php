<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ValidationException;
use App\Helpers\Security;
use App\Helpers\Uuid;
use App\Repositories\BarcodeRepository;
use App\Repositories\BillingRepository;
use App\Repositories\QrRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\Barcode\BarcodeEncoder;
use App\Services\BillingService;
use App\Services\FileLifecycleService;
use App\Services\HealthService;
use App\Services\Qr\QrPayloadBuilder;
use App\Services\Qr\QrService;
use App\Validators\Validator;

/**
 * Complete stateless REST API v1 (/api/v1/*) for the Flutter Android/iOS application.
 * Uses SHA-256 hashed Bearer tokens in `api_tokens`.
 */
final class ApiController extends BaseController
{
    /** @return array<string, mixed> */
    private function apiUser(Request $request): array
    {
        $user = $request->attribute('api_user');
        return is_array($user) ? $user : [];
    }

    private function apiUserId(Request $request): int
    {
        return (int) ($this->apiUser($request)['user_id'] ?? 0);
    }

    private function isAdmin(Request $request): bool
    {
        $role = (string) ($this->apiUser($request)['role_slug'] ?? '');
        return in_array($role, ['super_admin', 'admin', 'support_agent'], true);
    }

    /** @return array<string, mixed> */
    private function formatUser(array $user): array
    {
        return [
            'uuid' => (string) ($user['public_uuid'] ?? ''),
            'full_name' => (string) ($user['full_name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'phone' => (string) ($user['phone'] ?? ''),
            'company_name' => (string) ($user['company_name'] ?? ''),
            'role' => (string) ($user['role_slug'] ?? 'free_user'),
            'locale' => (string) ($user['locale'] ?? 'ar'),
            'theme' => (string) ($user['theme'] ?? 'light'),
            'status' => (string) ($user['status'] ?? 'active'),
        ];
    }

    private function issueToken(int $userId, string $deviceName = 'QRNova Mobile'): string
    {
        $plain = 'qnr_' . bin2hex(random_bytes(28));
        $hash = Security::hashToken($plain);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + (86400 * 60)); // 60 days

        $this->app->database()->execute(
            'INSERT INTO api_tokens (user_id, name, token_hash, scopes, expires_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, substr(trim($deviceName) ?: 'QRNova Mobile', 0, 120), $hash, '*', $expiresAt]
        );
        return $plain;
    }

    /** @param array<string, string> $params */
    public function health(Request $request, array $params = []): Response
    {
        $status = (new HealthService($this->app))->status();
        return $this->json([
            'ok' => true,
            'api_version' => 'v1',
            'app' => $status['app'],
            'storage' => $status['storage'],
        ]);
    }

    /** @param array<string, string> $params */
    public function register(Request $request, array $params = []): Response
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'password' => 'required|min:8',
        ]);
        if ($validator->fails()) {
            return $this->json(['ok' => false, 'error' => 'Invalid name, email, or password (8+ chars with letters & digits).'], 422);
        }

        try {
            $user = (new AuthService($this->app))->register(
                (string) $request->input('full_name', ''),
                (string) $request->input('email', ''),
                (string) $request->input('password', ''),
                (string) $request->input('locale', 'ar'),
                $request->ip(),
                $request->userAgent()
            );
            $token = $this->issueToken((int) $user['id'], (string) $request->input('device_name', 'QRNova Android'));
            return $this->json([
                'ok' => true,
                'token' => $token,
                'user' => $this->formatUser($user),
            ], 201);
        } catch (ValidationException $e) {
            $first = reset($e->errors());
            $msg = is_array($first) && isset($first[0]) ? $first[0] : 'Registration failed.';
            return $this->json(['ok' => false, 'error' => $msg], 422);
        }
    }

    /** @param array<string, string> $params */
    public function login(Request $request, array $params = []): Response
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        if ($email === '' || $password === '') {
            return $this->json(['ok' => false, 'error' => 'Email and password are required.'], 422);
        }

        $db = $this->app->database();
        $userRepo = new UserRepository($db);
        $sysRepo = new SystemRepository($db);
        $salt = (string) $this->app->config()->get('app.key', 'qrnova');
        $ipHash = Security::hashIp($request->ip(), $salt);
        $since = gmdate('Y-m-d H:i:s', time() - 900);

        if ($userRepo->countRecentFailedAttempts($email, $ipHash, $since) >= 5) {
            return $this->json(['ok' => false, 'error' => 'Too many failed attempts. Please wait 15 minutes.'], 429);
        }

        $user = $userRepo->findByEmail($email);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $userRepo->recordLoginAttempt($email, $ipHash, false);
            return $this->json(['ok' => false, 'error' => 'Invalid email or password.'], 401);
        }
        if ((string) $user['status'] !== 'active') {
            return $this->json(['ok' => false, 'error' => 'Account is suspended or inactive.'], 403);
        }

        $userRepo->recordLoginAttempt($email, $ipHash, true);
        $userRepo->touchLastLogin((int) $user['id']);
        $token = $this->issueToken((int) $user['id'], (string) $request->input('device_name', 'QRNova Android'));
        $sysRepo->logAudit((int) $user['id'], 'api.login', 'user', (string) $user['public_uuid'], 'Bearer token issued for mobile client.', $ipHash, $request->userAgent());

        return $this->json([
            'ok' => true,
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    /** @param array<string, string> $params */
    public function logout(Request $request, array $params = []): Response
    {
        $tokenId = (int) $request->attribute('api_token_id', 0);
        if ($tokenId > 0) {
            $this->app->database()->execute('UPDATE api_tokens SET revoked_at = CURRENT_TIMESTAMP WHERE id = ?', [$tokenId]);
        }
        return $this->json(['ok' => true]);
    }

    /** @param array<string, string> $params */
    public function me(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $db = $this->app->database();
        $qrRepo = new QrRepository($db);
        $barRepo = new BarcodeRepository($db);
        $billingRepo = new BillingRepository($db);
        $sysRepo = new SystemRepository($db);

        return $this->json([
            'ok' => true,
            'user' => $this->formatUser($this->apiUser($request)),
            'subscription' => (new BillingService($this->app))->entitlementsForUser($uid),
            'quota' => $billingRepo->quotaForUser($uid),
            'metrics' => [
                'total_qr' => $qrRepo->countByUser($uid),
                'active_dynamic' => $qrRepo->countDynamicByUser($uid),
                'total_barcodes' => $barRepo->countByUser($uid),
                'total_scans' => $qrRepo->totalScansByUser($uid),
                'unread_notifications' => $sysRepo->countUnreadNotifications($uid),
            ],
            'storage_capabilities' => $this->app->storage()->capabilityReport(),
        ]);
    }

    /** @param array<string, string> $params */
    public function updateProfile(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $current = $this->apiUser($request);
        $locale = (string) $request->input('locale', $current['locale'] ?? 'ar');
        $theme = (string) $request->input('theme', $current['theme'] ?? 'light');
        if (!in_array($locale, ['ar', 'fr', 'en'], true)) {
            $locale = 'ar';
        }
        if (!in_array($theme, ['light', 'dark'], true)) {
            $theme = 'light';
        }
        $fullName = trim((string) $request->input('full_name', $current['full_name'] ?? ''));
        if (mb_strlen($fullName, 'UTF-8') < 2) {
            return $this->json(['ok' => false, 'error' => 'Full name is required.'], 422);
        }

        $userRepo = new UserRepository($this->app->database());
        $userRepo->updateProfile($uid, [
            'full_name' => $fullName,
            'phone' => trim((string) $request->input('phone', $current['phone'] ?? '')),
            'company_name' => trim((string) $request->input('company_name', $current['company_name'] ?? '')),
            'locale' => $locale,
            'theme' => $theme,
        ]);
        $updated = $userRepo->findById($uid) ?? $current;
        return $this->json(['ok' => true, 'user' => $this->formatUser($updated)]);
    }

    /** @param array<string, string> $params */
    public function listQr(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $search = trim((string) $request->query('q', ''));
        $items = (new QrRepository($this->app->database()))->listByUser($uid, $search, '', 50, 0);
        return $this->json(['ok' => true, 'items' => $items]);
    }

    /** @param array<string, string> $params */
    public function createQr(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $db = $this->app->database();
        $qrRepo = new QrRepository($db);
        $ent = (new BillingService($this->app))->entitlementsForUser($uid);

        $limit = (int) ($ent['active_qr_limit'] ?? 10);
        if ($qrRepo->countByUser($uid, true) >= $limit) {
            return $this->json(['ok' => false, 'error' => "Plan active QR limit reached ({$limit})."], 422);
        }

        $type = (string) $request->input('type', 'url');
        $title = trim((string) $request->input('title', 'Untitled QR'));
        $isDynamic = !empty($request->input('is_dynamic')) && !empty($ent['dynamic_qr_enabled']);

        try {
            $payload = QrPayloadBuilder::build($type, $request->all());
            $config = [
                'fg' => QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0'),
                'bg' => QrService::sanitizeHex((string) $request->input('bg', '#FFFFFF'), '#FFFFFF'),
                'ec' => strtoupper((string) $request->input('ec', 'M')),
                'dot_style' => (string) $request->input('dot_style', 'square'),
                'frame' => trim((string) $request->input('frame', '')),
                'margin' => 4,
            ];
            $uuid = Uuid::v4();
            $encodePayload = $isDynamic
                ? rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/r/' . $uuid
                : $payload;

            $qrRepo->create([
                'user_id' => $uid,
                'public_uuid' => $uuid,
                'type' => $type,
                'title' => $title !== '' ? $title : 'Untitled QR',
                'payload' => $payload,
                'destination_url' => $isDynamic ? $payload : null,
                'qr_configuration' => (string) json_encode($config),
                'is_dynamic' => $isDynamic ? 1 : 0,
                'status' => 'active',
            ]);

            (new SystemRepository($db))->logActivity($uid, 'qr_created_api', "Created QR via Mobile API: {$title}");
            return $this->json([
                'ok' => true,
                'uuid' => $uuid,
                'encode_payload' => $encodePayload,
                'payload' => $payload,
                'is_dynamic' => $isDynamic,
            ], 201);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function toggleQr(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $uuid = (string) ($params['uuid'] ?? '');
        $qrRepo = new QrRepository($this->app->database());
        $qr = $qrRepo->findByUuidForUser($uuid, $uid);
        if ($qr === null) {
            return $this->json(['ok' => false, 'error' => 'QR Code not found.'], 404);
        }
        $next = (string) $qr['status'] === 'active' ? 'disabled' : 'active';
        $qrRepo->toggleStatusForUser($uuid, $uid, $next);
        return $this->json(['ok' => true, 'status' => $next]);
    }

    /** @param array<string, string> $params */
    public function deleteQr(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        (new QrRepository($this->app->database()))->softDeleteForUser((string) ($params['uuid'] ?? ''), $uid);
        return $this->json(['ok' => true]);
    }

    /** @param array<string, string> $params */
    public function uploadPdfQr(Request $request, array $params = []): Response
    {
        if (!$this->app->storage()->canUploadUserFiles()) {
            return $this->json(['ok' => false, 'error' => 'Direct PDF upload is disabled on this server configuration.'], 501);
        }

        $file = $_FILES['pdf_file'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->json(['ok' => false, 'error' => 'Please attach a valid PDF file (field: pdf_file).'], 422);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $origName = basename((string) ($file['name'] ?? 'document.pdf'));
        $contents = ($tmpPath !== '' && is_file($tmpPath)) ? file_get_contents($tmpPath) : false;
        if (!is_string($contents) || $contents === '') {
            return $this->json(['ok' => false, 'error' => 'Could not read uploaded PDF file.'], 422);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        if ((string) $finfo->buffer($contents) !== 'application/pdf') {
            return $this->json(['ok' => false, 'error' => 'Only genuine PDF files (application/pdf) are accepted.'], 422);
        }

        $uid = $this->apiUserId($request);
        $ent = (new BillingService($this->app))->entitlementsForUser($uid);
        $title = trim((string) $request->input('title', pathinfo($origName, PATHINFO_FILENAME)));
        $fg = QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0');

        try {
            $fileSvc = new FileLifecycleService($this->app);
            $stored = $fileSvc->storePrivateFile($uid, $origName, $contents, 'application/pdf', (int) ($ent['retention_days'] ?? 15));
            $fileId = $fileSvc->findFileIdByUuid((string) $stored['public_uuid']);
            $targetUrl = rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/pdf/' . $stored['public_uuid'];

            $qrUuid = Uuid::v4();
            $config = ['fg' => $fg, 'bg' => '#FFFFFF', 'ec' => 'M', 'dot_style' => 'rounded', 'frame' => 'SCAN PDF', 'margin' => 4];
            (new QrRepository($this->app->database()))->create([
                'user_id' => $uid,
                'file_id' => $fileId,
                'public_uuid' => $qrUuid,
                'type' => 'pdf',
                'title' => $title !== '' ? $title : $origName,
                'payload' => $targetUrl,
                'destination_url' => $targetUrl,
                'qr_configuration' => (string) json_encode($config),
                'is_dynamic' => 1,
                'status' => 'active',
                'expires_at' => $stored['expires_at'],
            ]);

            (new SystemRepository($this->app->database()))->logActivity($uid, 'pdf_qr_uploaded_api', "Uploaded PDF via Mobile API: {$origName}");
            return $this->json([
                'ok' => true,
                'qr_uuid' => $qrUuid,
                'file_uuid' => $stored['public_uuid'],
                'pdf_url' => $targetUrl,
                'title' => $title !== '' ? $title : $origName,
                'expires_at' => $stored['expires_at'],
            ], 201);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function listBarcodes(Request $request, array $params = []): Response
    {
        $items = (new BarcodeRepository($this->app->database()))->listByUser($this->apiUserId($request), 50, 0);
        return $this->json(['ok' => true, 'items' => $items]);
    }

    /** @param array<string, string> $params */
    public function createBarcode(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $format = trim((string) $request->input('format', 'Code 128'));
        $payload = trim((string) $request->input('payload', ''));
        $title = trim((string) $request->input('title', 'Barcode'));

        try {
            $encoded = BarcodeEncoder::encode($format, $payload);
            $barRepo = new BarcodeRepository($this->app->database());
            if ($barRepo->existsDuplicateForUser($uid, $encoded['format'], $encoded['display'])) {
                return $this->json(['ok' => false, 'error' => 'Duplicate barcode already exists.'], 409);
            }
            $uuid = Uuid::v4();
            $barRepo->create([
                'user_id' => $uid,
                'public_uuid' => $uuid,
                'format' => $encoded['format'],
                'title' => $title !== '' ? $title : $encoded['format'],
                'payload' => $encoded['display'],
                'configuration' => (string) json_encode(['fg' => '#0F172A', 'bg' => '#FFFFFF', 'height' => 80, 'width' => 2, 'show_text' => true]),
            ]);
            return $this->json([
                'ok' => true,
                'uuid' => $uuid,
                'format' => $encoded['format'],
                'display' => $encoded['display'],
            ], 201);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function deleteBarcode(Request $request, array $params = []): Response
    {
        (new BarcodeRepository($this->app->database()))->softDeleteForUser((string) ($params['uuid'] ?? ''), $this->apiUserId($request));
        return $this->json(['ok' => true]);
    }

    /** @param array<string, string> $params */
    public function billing(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $db = $this->app->database();
        $billingRepo = new BillingRepository($db);
        $sysRepo = new SystemRepository($db);

        return $this->json([
            'ok' => true,
            'plans' => $billingRepo->listActivePlans(),
            'active_subscription' => (new BillingService($this->app))->entitlementsForUser($uid),
            'baridimob' => [
                'rip' => $sysRepo->getSetting('baridimob_rip', ''),
                'account_holder' => $sysRepo->getSetting('baridimob_account_holder', 'QRNova'),
                'instructions' => $sysRepo->getSetting('baridimob_instructions', ''),
            ],
            'payments' => $billingRepo->listPaymentsByUser($uid),
            'invoices' => $billingRepo->listInvoicesByUser($uid),
        ]);
    }

    /** @param array<string, string> $params */
    public function submitPayment(Request $request, array $params = []): Response
    {
        try {
            $res = (new BillingService($this->app))->submitManualPayment(
                $this->apiUserId($request),
                (int) $request->input('plan_id', 0),
                (string) $request->input('method', 'baridimob'),
                (string) $request->input('transaction_reference', ''),
                (string) $request->input('sender_note', '')
            );
            return $this->json(['ok' => true, 'payment' => $res], 201);
        } catch (ValidationException $e) {
            $first = reset($e->errors());
            $msg = is_array($first) && isset($first[0]) ? $first[0] : 'Payment submission failed.';
            return $this->json(['ok' => false, 'error' => $msg], 422);
        }
    }

    /** @param array<string, string> $params */
    public function notifications(Request $request, array $params = []): Response
    {
        $uid = $this->apiUserId($request);
        $sysRepo = new SystemRepository($this->app->database());
        return $this->json([
            'ok' => true,
            'notifications' => $sysRepo->listNotifications($uid, 30),
            'tickets' => $sysRepo->listTicketsByUser($uid),
        ]);
    }

    /** @param array<string, string> $params */
    public function createTicket(Request $request, array $params = []): Response
    {
        $subject = trim((string) $request->input('subject', ''));
        $message = trim((string) $request->input('message', ''));
        if ($subject === '' || $message === '') {
            return $this->json(['ok' => false, 'error' => 'Subject and message are required.'], 422);
        }
        $ref = Uuid::orderRef('TKT');
        (new SystemRepository($this->app->database()))->createTicket($ref, $this->apiUserId($request), $subject, $message, 'normal');
        return $this->json(['ok' => true, 'ticket_ref' => $ref], 201);
    }

    // ---- Admin REST API (super_admin, admin, support_agent) ----

    /** @param array<string, string> $params */
    public function adminOverview(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        $db = $this->app->database();
        $userRepo = new UserRepository($db);
        $billingRepo = new BillingRepository($db);
        $qrRepo = new QrRepository($db);
        $barRepo = new BarcodeRepository($db);

        return $this->json([
            'ok' => true,
            'metrics' => [
                'users_total' => $userRepo->countAll(),
                'subs_paid' => $billingRepo->countSubscriptionsByPlanType(true),
                'pending_payments' => $billingRepo->countPendingPayments(),
                'verified_revenue' => $billingRepo->verifiedRevenueTotal(),
                'qr_total' => $qrRepo->countAll(),
                'qr_dynamic' => $qrRepo->countDynamicAll(),
                'qr_scans' => $qrRepo->totalScansAll(),
                'barcodes_total' => $barRepo->countAll(),
            ],
            'pending_queue' => $billingRepo->listPaymentsAdmin('pending', 20),
        ]);
    }

    /** @param array<string, string> $params */
    public function adminPayments(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        $status = trim((string) $request->query('status', ''));
        return $this->json([
            'ok' => true,
            'payments' => (new BillingRepository($this->app->database()))->listPaymentsAdmin($status, 100),
        ]);
    }

    /** @param array<string, string> $params */
    public function adminApprovePayment(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        try {
            $res = (new BillingService($this->app))->approvePayment(
                (int) ($params['id'] ?? 0),
                $this->apiUserId($request),
                (string) $request->input('admin_note', 'Approved via Mobile API')
            );
            return $this->json(['ok' => true, 'result' => $res]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function adminRejectPayment(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        try {
            (new BillingService($this->app))->rejectPayment(
                (int) ($params['id'] ?? 0),
                $this->apiUserId($request),
                (string) $request->input('rejection_reason', 'Unverified transaction reference'),
                (string) $request->input('admin_note', '')
            );
            return $this->json(['ok' => true]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function adminUsers(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        $search = trim((string) $request->query('q', ''));
        return $this->json([
            'ok' => true,
            'users' => (new UserRepository($this->app->database()))->listAll($search, 100, 0),
        ]);
    }

    /** @param array<string, string> $params */
    public function adminUpdateUserStatus(Request $request, array $params = []): Response
    {
        if (!$this->isAdmin($request)) {
            return $this->json(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        $id = (int) ($params['id'] ?? 0);
        $status = (string) $request->input('status', 'active');
        if (!in_array($status, ['active', 'suspended'], true)) {
            return $this->json(['ok' => false, 'error' => 'Invalid status.'], 422);
        }
        $db = $this->app->database();
        (new UserRepository($db))->updateStatus($id, $status);
        (new SystemRepository($db))->logAudit($this->apiUserId($request), 'api.admin_user_status', 'user', (string) $id, "Set status to {$status}");
        return $this->json(['ok' => true, 'status' => $status]);
    }
}
