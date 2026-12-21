<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Helpers\Paginator;
use App\Helpers\Uuid;
use App\Repositories\BarcodeRepository;
use App\Repositories\BillingRepository;
use App\Repositories\QrRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\Barcode\BarcodeEncoder;
use App\Services\Barcode\BarcodeService;
use App\Services\BillingService;
use App\Services\Qr\QrPayloadBuilder;
use App\Services\Qr\QrService;
use App\Services\ReportService;

/**
 * Complete User Dashboard Controller (Phases 06, 07, 08, 09, 10, 11, 13).
 */
final class DashboardController extends BaseController
{
    private function userId(): int
    {
        return (int) $this->app->session()->get('auth_user_id', 0);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        $qrRepo = new QrRepository($db);
        $barRepo = new BarcodeRepository($db);
        $billingRepo = new BillingRepository($db);
        $sysRepo = new SystemRepository($db);
        $billingSvc = new BillingService($this->app);

        return $this->render('dashboard/index', [
            'title' => $this->trans('app.dashboard_title'),
            'metrics' => [
                'total_qr' => $qrRepo->countByUser($uid),
                'active_dynamic' => $qrRepo->countDynamicByUser($uid),
                'total_barcodes' => $barRepo->countByUser($uid),
                'total_scans' => $qrRepo->totalScansByUser($uid),
                'unread_notifications' => $sysRepo->countUnreadNotifications($uid),
            ],
            'subscription' => $billingSvc->entitlementsForUser($uid),
            'quota' => $billingRepo->quotaForUser($uid),
            'recentActivity' => $sysRepo->listActivity($uid, 8),
            'recentPayments' => array_slice($billingRepo->listPaymentsByUser($uid), 0, 5),
            'storageCapabilities' => $this->app->storage()->capabilityReport(),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function pdfQr(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        $storage = $this->app->storage();
        $entitlements = (new BillingService($this->app))->entitlementsForUser($uid);
        $pdfItems = (new QrRepository($db))->listByUser($uid, 'pdf', '', 20, 0);

        return $this->render('dashboard/pdf_qr', [
            'title' => 'PDF → QR Code — QRNova',
            'canUpload' => $storage->canUploadUserFiles(),
            'canDistribute' => $storage->canDistributePublicly(),
            'capabilities' => $storage->capabilityReport(),
            'maxMb' => (int) round(((int) $this->app->config()->get('storage.limits.max_file_size_bytes', 52428800)) / 1048576),
            'entitlements' => $entitlements,
            'pdfItems' => $pdfItems,
            'previewSvg' => $this->app->session()->getFlash('pdf_qr_preview_svg'),
            'lastUuid' => $this->app->session()->getFlash('pdf_qr_last_uuid'),
            'lastFileName' => $this->app->session()->getFlash('pdf_qr_last_name'),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /**
     * Handles real drag-and-drop PDF uploads (up to 50 MB) ONLY on approved/local hosts.
     * On InfinityFree, strictly returns 501 StorageCapabilityException without storing files.
     *
     * @param array<string, string> $params
     */
    public function uploadPdfQr(Request $request, array $params = []): Response
    {
        $storage = $this->app->storage();
        if (!$storage->canUploadUserFiles()) {
            throw new \App\Exceptions\StorageCapabilityException(
                'Direct PDF upload is disabled on InfinityFree hosting to comply with Terms of Service (10 MB limit & no file hosting). Use the PDF Link → QR tab with Google Drive, Dropbox, or OneDrive.'
            );
        }

        $uid = $this->userId();
        $file = $_FILES['pdf_file'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->app->session()->flash('error', 'Please select a valid PDF file (max 50 MB).');
            return $this->redirectToRoute('dashboard.pdf_qr');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $origName = basename((string) ($file['name'] ?? 'document.pdf'));
        $contents = ($tmpPath !== '' && is_file($tmpPath)) ? file_get_contents($tmpPath) : false;
        if (!is_string($contents) || $contents === '') {
            $this->app->session()->flash('error', 'Uploaded PDF file could not be read.');
            return $this->redirectToRoute('dashboard.pdf_qr');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($contents);
        if ($detectedMime !== 'application/pdf') {
            $this->app->session()->flash('error', 'Only genuine PDF documents (application/pdf) are allowed.');
            return $this->redirectToRoute('dashboard.pdf_qr');
        }

        $entitlements = (new BillingService($this->app))->entitlementsForUser($uid);
        $retentionDays = (int) ($entitlements['retention_days'] ?? 15);
        $title = trim((string) $request->input('title', pathinfo($origName, PATHINFO_FILENAME)));
        $fg = QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0');

        try {
            $fileSvc = new \App\Services\FileLifecycleService($this->app);
            $stored = $fileSvc->storePrivateFile($uid, $origName, $contents, 'application/pdf', $retentionDays);
            $fileId = $fileSvc->findFileIdByUuid((string) $stored['public_uuid']);
            $targetUrl = rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/pdf/' . $stored['public_uuid'];

            $qrUuid = Uuid::v4();
            $config = ['fg' => $fg, 'bg' => '#FFFFFF', 'ec' => 'M', 'dot_style' => 'rounded', 'frame' => 'SCAN PDF', 'margin' => 4];
            $svg = (new QrService())->renderSvg($targetUrl, $config);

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

            (new SystemRepository($this->app->database()))->logActivity($uid, 'pdf_qr_created', "Uploaded PDF & generated QR: {$origName}");
            $this->app->session()->flash('pdf_qr_preview_svg', $svg);
            $this->app->session()->flash('pdf_qr_last_uuid', $qrUuid);
            $this->app->session()->flash('pdf_qr_last_name', $origName);
            $this->app->session()->flash('success', "PDF uploaded and QR Code generated! Expires: {$stored['expires_at']} UTC.");
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard.pdf_qr');
    }

    /**
     * Works on EVERY host including InfinityFree: turns any authorized HTTPS PDF link
     * (Google Drive, Dropbox, OneDrive, personal site) into a real printable QR Code.
     *
     * @param array<string, string> $params
     */
    public function createPdfLinkQr(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $url = trim((string) $request->input('pdf_url', ''));
        $title = trim((string) $request->input('title', 'PDF Document'));
        $fg = QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0');
        $frame = trim((string) $request->input('frame', 'SCAN PDF'));
        $isDynamic = !empty($request->input('is_dynamic'));

        try {
            $payload = QrPayloadBuilder::build('pdf', ['url' => $url]);
            $entitlements = (new BillingService($this->app))->entitlementsForUser($uid);
            if ($isDynamic && empty($entitlements['dynamic_qr_enabled'])) {
                $isDynamic = false;
            }

            $qrUuid = Uuid::v4();
            $encodePayload = $isDynamic
                ? rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/r/' . $qrUuid
                : $payload;

            $config = ['fg' => $fg, 'bg' => '#FFFFFF', 'ec' => 'M', 'dot_style' => 'rounded', 'frame' => $frame, 'margin' => 4];
            $svg = (new QrService())->renderSvg($encodePayload, $config);

            (new QrRepository($this->app->database()))->create([
                'user_id' => $uid,
                'public_uuid' => $qrUuid,
                'type' => 'pdf',
                'title' => $title !== '' ? $title : 'PDF Document',
                'payload' => $payload,
                'destination_url' => $isDynamic ? $payload : null,
                'qr_configuration' => (string) json_encode($config),
                'is_dynamic' => $isDynamic ? 1 : 0,
                'status' => 'active',
            ]);

            (new SystemRepository($this->app->database()))->logActivity($uid, 'pdf_link_qr_created', "Created PDF Link QR: {$title}");
            $this->app->session()->flash('pdf_qr_preview_svg', $svg);
            $this->app->session()->flash('pdf_qr_last_uuid', $qrUuid);
            $this->app->session()->flash('pdf_qr_last_name', $title);
            $this->app->session()->flash('success', 'PDF QR Code generated and ready for print & download (SVG / PNG / PDF).');
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard.pdf_qr');
    }

    /** @param array<string, string> $params */
    public function qrStudio(Request $request, array $params = []): Response
    {
        $db = $this->app->database();
        $templates = (new QrRepository($db))->listTemplates();
        $entitlements = (new BillingService($this->app))->entitlementsForUser($this->userId());

        return $this->render('dashboard/qr_studio', [
            'title' => 'QR Studio — QRNova',
            'types' => QrPayloadBuilder::SUPPORTED_TYPES,
            'templates' => $templates,
            'entitlements' => $entitlements,
            'previewSvg' => $this->app->session()->getFlash('qr_preview_svg'),
            'lastUuid' => $this->app->session()->getFlash('qr_last_uuid'),
            'contrastWarning' => $this->app->session()->getFlash('qr_contrast_warning'),
            'error' => $this->app->session()->getFlash('error'),
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function createQr(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        $qrRepo = new QrRepository($db);
        $sysRepo = new SystemRepository($db);
        $entitlements = (new BillingService($this->app))->entitlementsForUser($uid);

        $activeCount = $qrRepo->countByUser($uid, true);
        $limit = (int) ($entitlements['active_qr_limit'] ?? 10);
        if ($activeCount >= $limit) {
            $this->app->session()->flash('error', "Plan active QR limit reached ({$limit}). Upgrade your plan to create more.");
            return $this->redirectToRoute('dashboard.qr.studio');
        }

        $type = (string) $request->input('type', 'url');
        $title = trim((string) $request->input('title', 'Untitled QR'));
        $isDynamic = !empty($request->input('is_dynamic'));

        if ($isDynamic && empty($entitlements['dynamic_qr_enabled'])) {
            $this->app->session()->flash('error', 'Dynamic QR codes require a Pro or Business subscription.');
            return $this->redirectToRoute('dashboard.qr.studio');
        }

        try {
            $payload = QrPayloadBuilder::build($type, $request->all());
            $config = [
                'fg' => QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0'),
                'bg' => QrService::sanitizeHex((string) $request->input('bg', '#FFFFFF'), '#FFFFFF'),
                'ec' => strtoupper((string) $request->input('ec', 'M')),
                'dot_style' => (string) $request->input('dot_style', 'square'),
                'frame' => trim((string) $request->input('frame', '')),
                'margin' => max(1, min(10, (int) $request->input('margin', 4))),
            ];

            $uuid = Uuid::v4();
            $encodePayload = $isDynamic
                ? rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/r/' . $uuid
                : $payload;

            $qrService = new QrService();
            $svg = $qrService->renderSvg($encodePayload, $config);
            $contrast = QrService::contrastRatio($config['fg'], $config['bg']);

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

            $sysRepo->logActivity($uid, 'qr_created', "Created QR code: {$title} ({$type})");
            $this->app->session()->flash('qr_preview_svg', $svg);
            $this->app->session()->flash('qr_last_uuid', $uuid);
            $this->app->session()->flash('success', 'Real QR Code created and saved.');
            if ($contrast < 3.0) {
                $this->app->session()->flash('qr_contrast_warning', "Low color contrast ratio ({$contrast}:1). Some scanners may struggle.");
            }
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard.qr.studio');
    }

    /** @param array<string, string> $params */
    public function myQrCodes(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $page = max(1, (int) $request->query('page', 1));

        $qrRepo = new QrRepository($this->app->database());
        $total = $qrRepo->countByUser($uid);
        $paginator = new Paginator($total, 12, $page);
        $items = $qrRepo->listByUser($uid, $search, $status, $paginator->perPage(), $paginator->offset());

        return $this->render('dashboard/qr_list', [
            'title' => 'My QR Codes — QRNova',
            'items' => $items,
            'paginator' => $paginator,
            'search' => $search,
            'statusFilter' => $status,
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function exportQr(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $format = strtolower((string) ($params['format'] ?? 'svg'));
        $qr = (new QrRepository($this->app->database()))->findByUuidForUser($uuid, $this->userId());
        if ($qr === null) {
            throw new NotFoundException('QR Code not found.');
        }

        $config = json_decode((string) ($qr['qr_configuration'] ?? '{}'), true) ?: [];
        $encodePayload = !empty($qr['is_dynamic'])
            ? rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/r/' . $uuid
            : (string) $qr['payload'];

        $qrService = new QrService();
        $safeName = 'qr-' . substr($uuid, 0, 8);

        if ($format === 'png') {
            return new Response($qrService->renderPng($encodePayload, $config), 200, [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'attachment; filename="' . $safeName . '.png"',
            ]);
        }
        if ($format === 'pdf') {
            return new Response($qrService->renderPdf($encodePayload, (string) $qr['title'], $config), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $safeName . '.pdf"',
            ]);
        }
        if ($format === 'jpeg' || $format === 'jpg') {
            return new Response($qrService->renderJpeg($encodePayload, $config), 200, [
                'Content-Type' => 'image/jpeg',
                'Content-Disposition' => 'attachment; filename="' . $safeName . '.jpg"',
            ]);
        }

        return new Response($qrService->renderSvg($encodePayload, $config), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeName . '.svg"',
        ]);
    }

    /** @param array<string, string> $params */
    public function editQr(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $qr = (new QrRepository($this->app->database()))->findByUuidForUser($uuid, $this->userId());
        if ($qr === null) {
            throw new NotFoundException('QR Code not found.');
        }

        $qrConfig = json_decode((string) ($qr['qr_configuration'] ?? '{}'), true) ?: [];
        $encodePayload = !empty($qr['is_dynamic'])
            ? rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/') . '/r/' . $uuid
            : (string) $qr['payload'];

        return $this->render('dashboard/qr_edit', [
            'title' => 'Edit QR Code — QRNova',
            'qr' => $qr,
            'qrConfig' => $qrConfig,
            'previewSvg' => (new QrService())->renderSvg($encodePayload, $qrConfig),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function updateQr(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $uuid = (string) ($params['uuid'] ?? '');
        $qrRepo = new QrRepository($this->app->database());
        $qr = $qrRepo->findByUuidForUser($uuid, $uid);
        if ($qr === null) {
            throw new NotFoundException('QR Code not found.');
        }

        $title = trim((string) $request->input('title', (string) $qr['title']));
        $payload = trim((string) $request->input('payload', (string) $qr['payload']));
        $status = (string) $request->input('status', 'active');
        if (!in_array($status, ['active', 'disabled'], true)) {
            $status = 'active';
        }
        $config = [
            'fg' => QrService::sanitizeHex((string) $request->input('fg', '#1455A0'), '#1455A0'),
            'bg' => QrService::sanitizeHex((string) $request->input('bg', '#FFFFFF'), '#FFFFFF'),
            'ec' => 'M',
            'dot_style' => (string) $request->input('dot_style', 'square'),
            'frame' => trim((string) $request->input('frame', '')),
            'margin' => 4,
        ];

        $qrRepo->updateForUser($uuid, $uid, [
            'title' => $title !== '' ? $title : (string) $qr['title'],
            'payload' => $payload !== '' ? $payload : (string) $qr['payload'],
            'destination_url' => !empty($qr['is_dynamic']) ? $payload : null,
            'qr_configuration' => (string) json_encode($config),
            'status' => $status,
        ]);

        $this->app->session()->flash('success', 'QR Code updated.');
        return $this->redirectToRoute('dashboard.qr.edit', ['uuid' => $uuid]);
    }

    /** @param array<string, string> $params */
    public function toggleQr(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $qrRepo = new QrRepository($this->app->database());
        $qr = $qrRepo->findByUuidForUser($uuid, $this->userId());
        if ($qr === null) {
            throw new NotFoundException('QR Code not found.');
        }

        $next = (string) $qr['status'] === 'active' ? 'disabled' : 'active';
        $qrRepo->toggleStatusForUser($uuid, $this->userId(), $next);
        $this->app->session()->flash('success', "QR Code status updated to {$next}.");
        return $this->redirectToRoute('dashboard.qr.list');
    }

    /** @param array<string, string> $params */
    public function duplicateQr(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $uuid = (string) ($params['uuid'] ?? '');
        $qrRepo = new QrRepository($this->app->database());
        $qr = $qrRepo->findByUuidForUser($uuid, $uid);
        if ($qr === null) {
            throw new NotFoundException('QR Code not found.');
        }

        $newUuid = Uuid::v4();
        $qrRepo->create([
            'user_id' => $uid,
            'category_id' => $qr['category_id'] ?? null,
            'public_uuid' => $newUuid,
            'type' => (string) $qr['type'],
            'title' => (string) $qr['title'] . ' (Copy)',
            'payload' => (string) $qr['payload'],
            'destination_url' => $qr['destination_url'] ?? null,
            'qr_configuration' => $qr['qr_configuration'] ?? null,
            'is_dynamic' => !empty($qr['is_dynamic']) ? 1 : 0,
            'status' => 'active',
        ]);
        $this->app->session()->flash('success', 'QR Code duplicated successfully.');
        return $this->redirectToRoute('dashboard.qr.list');
    }

    /** @param array<string, string> $params */
    public function deleteQr(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        (new QrRepository($this->app->database()))->softDeleteForUser($uuid, $this->userId());
        $this->app->session()->flash('success', 'QR Code removed.');
        return $this->redirectToRoute('dashboard.qr.list');
    }

    /** @param array<string, string> $params */
    public function barcodeStudio(Request $request, array $params = []): Response
    {
        $items = (new BarcodeRepository($this->app->database()))->listByUser($this->userId());

        return $this->render('dashboard/barcode_studio', [
            'title' => 'Barcode Studio — QRNova',
            'formats' => BarcodeEncoder::SUPPORTED_FORMATS,
            'items' => $items,
            'previewSvg' => $this->app->session()->getFlash('barcode_preview_svg'),
            'lastUuid' => $this->app->session()->getFlash('barcode_last_uuid'),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function createBarcode(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $format = trim((string) $request->input('format', 'Code 128'));
        $payload = trim((string) $request->input('payload', ''));
        $title = trim((string) $request->input('title', 'Barcode'));
        $config = [
            'fg' => QrService::sanitizeHex((string) $request->input('fg', '#0F172A'), '#0F172A'),
            'bg' => QrService::sanitizeHex((string) $request->input('bg', '#FFFFFF'), '#FFFFFF'),
            'height' => max(30, min(200, (int) $request->input('height', 80))),
            'width' => max(1, min(5, (int) $request->input('width', 2))),
            'label' => trim((string) $request->input('label', '')),
            'show_text' => true,
        ];

        try {
            $encoded = BarcodeEncoder::encode($format, $payload);
            $barRepo = new BarcodeRepository($this->app->database());
            if ($barRepo->existsDuplicateForUser($uid, $encoded['format'], $encoded['display'])) {
                throw new \InvalidArgumentException('Duplicate barcode record already exists for this format and value.');
            }

            $svg = (new BarcodeService())->renderSvg($encoded['format'], $encoded['display'], $config);
            $uuid = Uuid::v4();

            $barRepo->create([
                'user_id' => $uid,
                'public_uuid' => $uuid,
                'format' => $encoded['format'],
                'title' => $title !== '' ? $title : $encoded['format'],
                'payload' => $encoded['display'],
                'configuration' => (string) json_encode($config),
            ]);

            (new SystemRepository($this->app->database()))->logActivity($uid, 'barcode_created', "Created {$encoded['format']} barcode: {$encoded['display']}");
            $this->app->session()->flash('barcode_preview_svg', $svg);
            $this->app->session()->flash('barcode_last_uuid', $uuid);
            $this->app->session()->flash('success', 'Barcode generated and saved.');
        } catch (\Throwable $e) {
            $this->app->session()->flash('error', $e->getMessage());
        }

        return $this->redirectToRoute('dashboard.barcode.studio');
    }

    /** @param array<string, string> $params */
    public function exportBarcode(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $format = strtolower((string) ($params['format'] ?? 'svg'));
        $record = (new BarcodeRepository($this->app->database()))->findByUuidForUser($uuid, $this->userId());
        if ($record === null) {
            throw new NotFoundException('Barcode not found.');
        }

        $config = json_decode((string) ($record['configuration'] ?? '{}'), true) ?: [];
        $svc = new BarcodeService();
        $safeName = 'barcode-' . substr($uuid, 0, 8);

        if ($format === 'png') {
            return new Response($svc->renderPng((string) $record['format'], (string) $record['payload'], $config), 200, [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'attachment; filename="' . $safeName . '.png"',
            ]);
        }
        if ($format === 'pdf') {
            return new Response($svc->renderPdf((string) $record['format'], (string) $record['payload'], (string) $record['title'], $config), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $safeName . '.pdf"',
            ]);
        }
        return new Response($svc->renderSvg((string) $record['format'], (string) $record['payload'], $config), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeName . '.svg"',
        ]);
    }

    /** @param array<string, string> $params */
    public function batchBarcodes(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $format = trim((string) $request->input('format', 'Code 128'));
        $rawLines = (string) $request->input('batch_payloads', '');
        $lines = array_slice(array_filter(array_map('trim', preg_split('/\r?\n/', $rawLines) ?: [])), 0, 50);

        $barRepo = new BarcodeRepository($this->app->database());
        $created = 0;
        $skipped = 0;

        foreach ($lines as $line) {
            try {
                $encoded = BarcodeEncoder::encode($format, $line);
                if ($barRepo->existsDuplicateForUser($uid, $encoded['format'], $encoded['display'])) {
                    $skipped++;
                    continue;
                }
                $barRepo->create([
                    'user_id' => $uid,
                    'public_uuid' => Uuid::v4(),
                    'format' => $encoded['format'],
                    'title' => $encoded['format'] . ' — ' . $encoded['display'],
                    'payload' => $encoded['display'],
                    'configuration' => (string) json_encode(['fg' => '#0F172A', 'bg' => '#FFFFFF', 'height' => 80, 'width' => 2, 'show_text' => true]),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $skipped++;
            }
        }

        $this->app->session()->flash('success', "Batch completed: {$created} created, {$skipped} skipped (invalid or duplicate).");
        return $this->redirectToRoute('dashboard.barcode.studio');
    }

    /** @param array<string, string> $params */
    public function deleteBarcode(Request $request, array $params = []): Response
    {
        (new BarcodeRepository($this->app->database()))->softDeleteForUser((string) ($params['uuid'] ?? ''), $this->userId());
        $this->app->session()->flash('success', 'Barcode deleted.');
        return $this->redirectToRoute('dashboard.barcode.studio');
    }

    /** @param array<string, string> $params */
    public function files(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        return $this->render('dashboard/files', [
            'title' => 'My Files Metadata — QRNova',
            'files' => (new SystemRepository($db))->listFileMetadataByUser($uid),
            'quota' => (new BillingRepository($db))->quotaForUser($uid),
            'capabilities' => $this->app->storage()->capabilityReport(),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function analytics(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $qrRepo = new QrRepository($this->app->database());

        return $this->render('dashboard/analytics', [
            'title' => 'Analytics — QRNova',
            'totalScans' => $qrRepo->totalScansByUser($uid),
            'topQr' => $qrRepo->topQrForUser($uid, 10),
            'byDevice' => $qrRepo->scanBreakdownByColumn($uid, 'device_type'),
            'byBrowser' => $qrRepo->scanBreakdownByColumn($uid, 'browser_family'),
            'byOs' => $qrRepo->scanBreakdownByColumn($uid, 'os_family'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function billing(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        $billingRepo = new BillingRepository($db);
        $sysRepo = new SystemRepository($db);

        return $this->render('dashboard/billing', [
            'title' => 'Subscriptions & BaridiMob — QRNova',
            'plans' => $billingRepo->listActivePlans(),
            'activeSub' => (new BillingService($this->app))->entitlementsForUser($uid),
            'payments' => $billingRepo->listPaymentsByUser($uid),
            'invoices' => $billingRepo->listInvoicesByUser($uid),
            'baridimobRip' => $sysRepo->getSetting('baridimob_rip', 'Configure in Super Admin'),
            'baridimobHolder' => $sysRepo->getSetting('baridimob_account_holder', 'QRNova'),
            'baridimobInstructions' => $sysRepo->getSetting('baridimob_instructions', ''),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function submitPayment(Request $request, array $params = []): Response
    {
        try {
            $res = (new BillingService($this->app))->submitManualPayment(
                $this->userId(),
                (int) $request->input('plan_id', 0),
                (string) $request->input('method', 'baridimob'),
                (string) $request->input('transaction_reference', ''),
                (string) $request->input('sender_note', '')
            );
            $this->app->session()->flash('success', "Payment submitted (Order: {$res['order_reference']}). It will activate after administrator verification.");
        } catch (ValidationException $e) {
            $first = reset($e->errors());
            $this->app->session()->flash('error', is_array($first) && isset($first[0]) ? $first[0] : 'Payment submission failed.');
        }

        return $this->redirectToRoute('dashboard.billing');
    }

    /** @param array<string, string> $params */
    public function cancelSubscription(Request $request, array $params = []): Response
    {
        $cancelled = (new BillingService($this->app))->cancelActiveSubscription($this->userId());
        $this->app->session()->flash($cancelled ? 'success' : 'error', $cancelled ? 'Subscription cancelled. Your records remain intact.' : 'No active paid subscription to cancel.');
        return $this->redirectToRoute('dashboard.billing');
    }

    /** @param array<string, string> $params */
    public function downloadInvoice(Request $request, array $params = []): Response
    {
        $number = (string) ($params['number'] ?? '');
        $invoice = (new BillingRepository($this->app->database()))->findInvoiceByNumber($number);
        if ($invoice === null) {
            throw new NotFoundException('Invoice not found.');
        }

        $role = (string) $this->app->session()->get('auth_user_role', '');
        $isAdmin = in_array($role, ['super_admin', 'admin'], true);
        if ((int) $invoice['user_id'] !== $this->userId() && !$isAdmin) {
            throw new ForbiddenException('Access denied.');
        }

        $pdf = (new ReportService())->buildInvoicePdf($invoice);
        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $number . '.pdf"',
        ]);
    }

    /** @param array<string, string> $params */
    public function notifications(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $sysRepo = new SystemRepository($this->app->database());
        return $this->render('dashboard/notifications', [
            'title' => 'Notifications — QRNova',
            'notifications' => $sysRepo->listNotifications($uid),
            'tickets' => $sysRepo->listTicketsByUser($uid),
            'success' => $this->app->session()->getFlash('success'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function markNotificationsRead(Request $request, array $params = []): Response
    {
        (new SystemRepository($this->app->database()))->markAllNotificationsRead($this->userId());
        $this->app->session()->flash('success', 'All notifications marked as read.');
        return $this->redirectToRoute('dashboard.notifications');
    }

    /** @param array<string, string> $params */
    public function createTicket(Request $request, array $params = []): Response
    {
        $subject = trim((string) $request->input('subject', ''));
        $message = trim((string) $request->input('message', ''));
        if ($subject !== '' && $message !== '') {
            (new SystemRepository($this->app->database()))->createTicket(Uuid::orderRef('TKT'), $this->userId(), $subject, $message, 'normal');
            $this->app->session()->flash('success', 'Support ticket opened.');
        }
        return $this->redirectToRoute('dashboard.notifications');
    }

    /** @param array<string, string> $params */
    public function profile(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $userRepo = new UserRepository($this->app->database());
        return $this->render('dashboard/profile', [
            'title' => 'Profile & Security — QRNova',
            'user' => $userRepo->findById($uid),
            'sessions' => $userRepo->listActiveSessions($uid),
            'success' => $this->app->session()->getFlash('success'),
            'error' => $this->app->session()->getFlash('error'),
        ], 'layouts/dashboard');
    }

    /** @param array<string, string> $params */
    public function updateProfile(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $locale = (string) $request->input('locale', 'ar');
        $theme = (string) $request->input('theme', 'light');
        if (!in_array($locale, ['ar', 'fr', 'en'], true)) {
            $locale = 'ar';
        }
        if (!in_array($theme, ['light', 'dark'], true)) {
            $theme = 'light';
        }

        (new UserRepository($this->app->database()))->updateProfile($uid, [
            'full_name' => trim((string) $request->input('full_name', '')),
            'phone' => trim((string) $request->input('phone', '')),
            'company_name' => trim((string) $request->input('company_name', '')),
            'locale' => $locale,
            'theme' => $theme,
        ]);

        $this->app->session()->set('locale', $locale);
        $this->app->session()->flash('success', 'Profile updated.');
        return $this->redirectToRoute('dashboard.profile');
    }

    /** @param array<string, string> $params */
    public function changePassword(Request $request, array $params = []): Response
    {
        try {
            $ok = (new AuthService($this->app))->changePassword(
                $this->userId(),
                (string) $request->input('current_password', ''),
                (string) $request->input('new_password', '')
            );
            $this->app->session()->flash($ok ? 'success' : 'error', $ok ? 'Password changed successfully.' : 'Current password is incorrect.');
        } catch (ValidationException $e) {
            $first = reset($e->errors());
            $this->app->session()->flash('error', is_array($first) && isset($first[0]) ? $first[0] : 'Invalid password.');
        }

        return $this->redirectToRoute('dashboard.profile');
    }

    /** @param array<string, string> $params */
    public function requestAccountDeletion(Request $request, array $params = []): Response
    {
        $uid = $this->userId();
        $db = $this->app->database();
        (new UserRepository($db))->requestDeletion($uid);
        (new SystemRepository($db))->logAudit($uid, 'user.deletion_requested', 'user', (string) $this->app->session()->get('auth_user_uuid', ''), 'User requested account deletion.');
        $this->app->session()->flash('success', 'Your account deletion request has been recorded for administrator review.');
        return $this->redirectToRoute('dashboard.profile');
    }
}
