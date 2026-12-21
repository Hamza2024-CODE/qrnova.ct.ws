<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Request;
use App\Exceptions\ValidationException;
use App\Helpers\CsvExporter;
use App\Helpers\Totp;
use App\Helpers\Uuid;
use App\Repositories\BillingRepository;
use App\Repositories\QrRepository;
use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\Barcode\BarcodeEncoder;
use App\Services\Barcode\BarcodeService;
use App\Services\BillingService;
use App\Services\MaintenanceService;
use App\Services\Qr\QrMatrixEncoder;
use App\Services\Qr\QrPayloadBuilder;
use App\Services\Qr\QrService;
use App\Services\ReportService;
use Tests\TestRunner;

return static function (TestRunner $t, callable $bootstrap, string $basePath): void {
    $createSeededApp = static function () use ($bootstrap, $basePath): Application {
        $app = $bootstrap(true);
        $db = $app->database();
        $ref = new \ReflectionClass($db);
        $prop = $ref->getProperty('config');
        $prop->setAccessible(true);
        $prop->setValue($db, ['driver' => 'sqlite', 'sqlite_path' => ':memory:']);

        $schema = (string) file_get_contents($basePath . '/database/sqlite_schema.sql');
        $db->connection()->exec($schema);

        $db->execute("INSERT INTO roles (name, slug) VALUES ('Super Admin','super_admin'),('Admin','admin'),('Support Agent','support_agent'),('Premium User','premium_user'),('Free User','free_user')");
        $db->execute("INSERT INTO storage_providers (code, name, supports_uploads, supports_public_distribution, is_active) VALUES ('infinityfree_disabled','Disabled',0,0,1)");
        $db->execute("INSERT INTO plans (name, slug, price, currency, billing_period, storage_limit_bytes, active_qr_limit, dynamic_qr_enabled, analytics_enabled, svg_pdf_export_enabled, active) VALUES
            ('Free','free',0,'DZD','free',104857600,10,0,0,0,1),
            ('Pro','pro',1500,'DZD','monthly',5368709120,200,1,1,1,1),
            ('Business','business',4500,'DZD','monthly',53687091200,2000,1,1,1,1)");
        $db->execute("INSERT INTO cleanup_jobs (job_name) VALUES ('expire_subscriptions'),('purge_old_login_attempts'),('expire_password_resets'),('expire_file_metadata')");

        return $app;
    };

    $t->test('AuthService registers user with Free plan, throttles brute force, and handles single-use password reset', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $auth = new AuthService($app);

        $user = $auth->register('Amine Dev', 'amine@qrnova.dz', 'StrongPass123', 'ar', '127.0.0.1', 'TestAgent');
        $t->assertSame('free_user', $user['role_slug']);
        $uid = (int) $user['id'];

        $ent = (new BillingService($app))->entitlementsForUser($uid);
        $t->assertSame('free', $ent['plan_slug']);

        // Duplicate registration rejected
        $t->assertThrows(ValidationException::class, static function () use ($auth): void {
            $auth->register('Dup', 'amine@qrnova.dz', 'StrongPass123', 'ar', '127.0.0.1', 'TestAgent');
        });

        // Password reset single-use flow
        $token = $auth->createPasswordResetToken('amine@qrnova.dz');
        $t->assertTrue(is_string($token) && strlen($token) >= 32);
        $t->assertTrue($auth->consumePasswordReset($token, 'NewStrong456'));
        $t->assertFalse($auth->consumePasswordReset($token, 'AnotherPass789'), 'Reset token must be single-use.');

        // Brute-force throttling
        for ($i = 0; $i < 5; $i++) {
            $res = $auth->attemptLogin('amine@qrnova.dz', 'WrongPass', '10.0.0.1', 'TestAgent');
            $t->assertTrue($res === null);
        }
        $t->assertThrows(ValidationException::class, static function () use ($auth): void {
            $auth->attemptLogin('amine@qrnova.dz', 'NewStrong456', '10.0.0.1', 'TestAgent');
        });
    });

    $t->test('TOTP MFA generates valid RFC 6238 codes and verifies within window', static function (TestRunner $t): void {
        $secret = Totp::generateSecret();
        $now = 1700000000;
        $code = Totp::code($secret, $now);
        $t->assertSame(6, strlen($code));
        $t->assertTrue(Totp::verify($secret, $code, 1, $now));
        $t->assertFalse(Totp::verify($secret, '000000', 0, $now));
        $codes = Totp::generateRecoveryCodes(8);
        $t->assertSame(8, count($codes));
    });

    $t->test('QrPayloadBuilder supports all 18 QR payload types cleanly', static function (TestRunner $t): void {
        $samples = [
            'url' => ['url' => 'https://qrnova.dz'],
            'text' => ['text' => 'Hello QRNova'],
            'pdf' => ['url' => 'https://cdn.example.com/file.pdf'],
            'image' => ['url' => 'https://cdn.example.com/pic.png'],
            'video' => ['url' => 'https://cdn.example.com/vid.mp4'],
            'audio' => ['url' => 'https://cdn.example.com/audio.mp3'],
            'document' => ['url' => 'https://cdn.example.com/doc.docx'],
            'wifi' => ['ssid' => 'QRNovaWiFi', 'wifi_password' => 'secret123', 'encryption' => 'WPA'],
            'vcard' => ['full_name' => 'Amine Benali', 'phone' => '+213555112233', 'email' => 'a@qrnova.dz'],
            'email' => ['email' => 'info@qrnova.dz', 'subject' => 'Hello'],
            'phone' => ['phone' => '+213555112233'],
            'sms' => ['phone' => '+213555112233', 'message' => 'Test SMS'],
            'geo' => ['lat' => '36.7538', 'lng' => '3.0588'],
            'whatsapp' => ['phone' => '213555112233', 'message' => 'Salam'],
            'social' => ['url' => 'https://instagram.com/qrnova'],
            'event' => ['summary' => 'Launch', 'dtstart' => '20261225T100000Z'],
            'menu' => ['url' => 'https://example.com/menu'],
            'app' => ['url' => 'https://example.com/app'],
        ];
        $t->assertSame(18, count($samples));
        foreach ($samples as $type => $input) {
            $payload = QrPayloadBuilder::build($type, $input);
            $t->assertTrue($payload !== '', "Empty payload for {$type}");
        }
    });

    $t->test('QR Engine generates real ISO matrix, SVG, binary PNG, PDF, and contrast check', static function (TestRunner $t): void {
        $matrix = QrMatrixEncoder::encode('https://qrnova.dz', 'M');
        $size = count($matrix);
        $t->assertTrue($size >= 21 && (($size - 17) % 4 === 0), 'Invalid QR matrix size.');

        $svc = new QrService();
        $svg = $svc->renderSvg('https://qrnova.dz', ['fg' => '#1455A0', 'bg' => '#FFFFFF', 'dot_style' => 'rounded', 'frame' => 'SCAN ME']);
        $t->assertContains('<svg', $svg);
        $t->assertContains('SCAN ME', $svg);

        $png = $svc->renderPng('https://qrnova.dz', ['scale' => 4, 'margin' => 2]);
        $t->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8), 'Invalid PNG signature.');

        $pdf = $svc->renderPdf('https://qrnova.dz', 'QRNova Test QR');
        $t->assertSame('%PDF-1.4', substr($pdf, 0, 8), 'Invalid PDF header.');

        $t->assertTrue(QrService::contrastRatio('#1455A0', '#FFFFFF') > 4.5);
        $t->assertTrue(QrService::contrastRatio('#EEEEEE', '#FFFFFF') < 2.0);
    });

    $t->test('Barcode Engine supports all 10 formats, validates check digits, and exports SVG/PNG/PDF', static function (TestRunner $t): void {
        $samples = [
            'EAN-13' => '590123412345',
            'EAN-8' => '9638507',
            'UPC-A' => '03600029145',
            'UPC-E' => '0123456',
            'Code 128' => 'QRNOVA-2026',
            'Code 39' => 'QRNOVA 39',
            'Code 93' => 'QRNOVA93',
            'ITF-14' => '1001234567890',
            'Codabar' => '123456',
            'ITF' => '12345678',
        ];
        $svc = new BarcodeService();
        foreach ($samples as $fmt => $value) {
            $enc = BarcodeEncoder::encode($fmt, $value);
            $t->assertTrue(strlen($enc['pattern']) > 10, "Invalid pattern for {$fmt}");
            $t->assertContains('<svg', $svc->renderSvg($fmt, $value));
        }

        // Reject invalid EAN-13 check digit
        $t->assertThrows(\InvalidArgumentException::class, static function (): void {
            BarcodeEncoder::encode('EAN-13', '5901234123459'); // expected 7
        });

        $png = $svc->renderPng('Code 128', 'QRNOVA-PNG');
        $t->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
        $pdf = $svc->renderPdf('EAN-13', '590123412345', 'Sample Product');
        $t->assertSame('%PDF-1.4', substr($pdf, 0, 8));
    });

    $t->test('BaridiMob billing enforces duplicate ref check, atomic approval, sequential invoice, and PDF invoice', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $auth = new AuthService($app);
        $userRepo = new UserRepository($app->database());
        $billingRepo = new BillingRepository($app->database());
        $billingSvc = new BillingService($app);

        $customer = $auth->register('Customer One', 'cust@qrnova.dz', 'Pass12345', 'ar', '1.1.1.1', 'Browser');
        $adminId = $userRepo->create([
            'public_uuid' => Uuid::v4(),
            'role_id' => $userRepo->roleIdBySlug('super_admin'),
            'full_name' => 'Root Admin',
            'email' => 'admin@qrnova.dz',
            'password_hash' => password_hash('AdminPass99', PASSWORD_DEFAULT),
        ]);

        $proPlan = $billingRepo->findPlanBySlug('pro');
        $t->assertTrue($proPlan !== null);

        $pay = $billingSvc->submitManualPayment((int) $customer['id'], (int) $proPlan['id'], 'baridimob', 'BM-99887766', 'Transfer done');
        $paymentId = (int) $pay['id'];

        // Duplicate transaction reference blocked
        $t->assertThrows(ValidationException::class, static function () use ($billingSvc, $customer, $proPlan): void {
            $billingSvc->submitManualPayment((int) $customer['id'], (int) $proPlan['id'], 'baridimob', 'BM-99887766', 'Dup');
        });

        // Approve atomically
        $approved = $billingSvc->approvePayment($paymentId, $adminId, 'Verified on statement');
        $expectedPrefix = 'INV-' . gmdate('Y') . '-000001';
        $t->assertSame($expectedPrefix, $approved['invoice_number']);

        // Second approval rejected (idempotency guard)
        $t->assertThrows(\RuntimeException::class, static function () use ($billingSvc, $paymentId, $adminId): void {
            $billingSvc->approvePayment($paymentId, $adminId, 'Double click');
        });

        // Invoice PDF valid
        $invoice = $billingRepo->findInvoiceByNumber($approved['invoice_number']);
        $t->assertTrue($invoice !== null);
        $pdf = (new ReportService())->buildInvoicePdf($invoice);
        $t->assertSame('%PDF-1.4', substr($pdf, 0, 8));

        // Verify user upgraded to pro + premium_user role + notification created
        $updatedUser = $userRepo->findById((int) $customer['id']);
        $t->assertSame('premium_user', $updatedUser['role_slug'] ?? null);
        $t->assertTrue((new SystemRepository($app->database()))->countUnreadNotifications((int) $customer['id']) >= 2);
    });

    $t->test('Dynamic QR redirect records privacy-minimized scan and increments counter', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $auth = new AuthService($app);
        $user = $auth->register('QR Owner', 'qr@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $uuid = Uuid::v4();

        (new QrRepository($app->database()))->create([
            'user_id' => (int) $user['id'],
            'public_uuid' => $uuid,
            'type' => 'url',
            'title' => 'Dynamic Link',
            'payload' => 'https://example.com/landing',
            'destination_url' => 'https://example.com/landing',
            'is_dynamic' => 1,
            'status' => 'active',
        ]);

        $resp = $app->handle(new Request('GET', '/r/' . $uuid, [], [], ['User-Agent' => 'Mozilla/5.0 Android Chrome/120']));
        $t->assertSame(302, $resp->statusCode());
        $t->assertSame('https://example.com/landing', $resp->header('Location'));

        $qr = (new QrRepository($app->database()))->findByUuid($uuid);
        $t->assertSame(1, (int) ($qr['scan_count'] ?? 0));
    });

    $t->test('CsvExporter guards against spreadsheet formula injection', static function (TestRunner $t): void {
        $csv = CsvExporter::build(['Name', 'Value'], [['Alice', '=SUM(A1:A2)'], ['Bob', '+cmd']]);
        $t->assertContains("'=SUM(A1:A2)", $csv);
        $t->assertContains("'+cmd", $csv);
    });

    $t->test('MaintenanceService executes idempotent metadata cleanup jobs', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $user = (new AuthService($app))->register('Maint', 'maint@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $res = (new MaintenanceService($app))->runAll((int) $user['id']);
        $t->assertTrue(array_key_exists('expire_subscriptions', $res));
        $t->assertTrue(array_key_exists('expire_file_metadata', $res));
    });

    $t->test('Public website routes render cleanly in HTTP dispatch', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        foreach (['/', '/features', '/pricing', '/how-it-works', '/developer', '/download', '/about', '/faq', '/contact', '/privacy', '/terms', '/cookies', '/file-retention', '/offline', '/sitemap.xml', '/login', '/register', '/forgot-password', '/reset-password', '/admin/login'] as $path) {
            $resp = $app->handle(new Request('GET', $path));
            $t->assertSame(200, $resp->statusCode(), "Expected 200 on {$path}");
        }
        $devResp = $app->handle(new Request('GET', '/developer'));
        $t->assertContains('Hamza Boubakar Seddik', $devResp->content());
        $dlResp = $app->handle(new Request('GET', '/download'));
        $t->assertContains('qn-pwa-install', $dlResp->content());
        $t->assertContains('63.1 MB', $dlResp->content());
        $apkRedirect = $app->handle(new Request('GET', '/download/apk'));
        $t->assertSame(302, $apkRedirect->statusCode());
        $t->assertContains('github.com/Hamza2024-CODE/qrnova.ct.ws/releases', $apkRedirect->header('Location'));

        $featResp = $app->handle(new Request('GET', '/features'));
        $t->assertContains('EAN-13', $featResp->content());
        $t->assertContains('vCard', $featResp->content());
        $t->assertContains('PDF', $featResp->content());

        $contactResp = $app->handle(new Request('GET', '/contact'));
        $t->assertContains('qn-contact-topics', $contactResp->content());
        $t->assertContains('qn-scroll-progress', $contactResp->content());
        $t->assertContains('موضوع الرسالة', $contactResp->content());
        $t->assertContains('نص الرسالة', $contactResp->content());

        $manifestResp = $app->handle(new Request('GET', '/manifest.webmanifest'));
        $t->assertSame(200, $manifestResp->statusCode());
        $t->assertContains('application/manifest+json', $manifestResp->header('Content-Type'));
        $manifestJson = json_decode($manifestResp->content(), true);
        $t->assertTrue(is_array($manifestJson) && ($manifestJson['short_name'] ?? '') === 'QRNova');

        $swResp = $app->handle(new Request('GET', '/sw.js'));
        $t->assertSame(200, $swResp->statusCode());
        $t->assertContains('application/javascript', $swResp->header('Content-Type'));
        $t->assertSame('/', $swResp->header('Service-Worker-Allowed'));

        // Pricing must render Free / Pro / Business even if DB plans table is empty
        $app->database()->execute('DELETE FROM plans');
        $priceResp = $app->handle(new Request('GET', '/pricing'));
        $t->assertSame(200, $priceResp->statusCode());
        $t->assertContains('Free', $priceResp->content());
        $t->assertContains('Pro', $priceResp->content());
        $t->assertContains('Business', $priceResp->content());
        $t->assertContains('1,500', $priceResp->content());
    });

    $t->test('Admin login enforces TOTP MFA challenge and single-use recovery code', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $userRepo = new UserRepository($app->database());
        $auth = new AuthService($app);

        $adminId = $userRepo->create([
            'public_uuid' => Uuid::v4(),
            'role_id' => $userRepo->roleIdBySlug('super_admin'),
            'full_name' => 'MFA Admin',
            'email' => 'mfa@qrnova.dz',
            'password_hash' => password_hash('AdminSecret99', PASSWORD_DEFAULT),
        ]);
        $app->config()->set('app.key', 'test-app-key-64hex-placeholder-0123456789abcdef0123456789abcdef');
        $setup = $auth->setupMfa($adminId);

        // Verify mfa_secret is encrypted at rest (not plaintext)
        $storedAdmin = $userRepo->findById($adminId);
        $t->assertTrue(\App\Helpers\SecretCipher::isEncrypted((string) ($storedAdmin['mfa_secret'] ?? '')), 'MFA secret must be encrypted at rest.');
        $t->assertFalse(strpos((string) ($storedAdmin['mfa_secret'] ?? ''), $setup['secret']) !== false, 'Plaintext MFA secret must not be stored.');

        // Step 1: password login must return MFA challenge, NOT full admin session
        $res = $auth->attemptLogin('mfa@qrnova.dz', 'AdminSecret99', '127.0.0.1', 'Test', false, true);
        $t->assertTrue(!empty($res['_mfa_required']));
        $t->assertFalse($app->session()->has('auth_user_id'), 'Session must not be authenticated before MFA.');

        // Step 2: wrong code fails
        $t->assertTrue($auth->completePendingMfaLogin('000000', '127.0.0.1', 'Test') === null);

        // Step 3: single-use recovery code succeeds and is consumed
        $recovery = $setup['recovery_codes'][0];
        $done = $auth->completePendingMfaLogin($recovery, '127.0.0.1', 'Test');
        $t->assertTrue($done !== null && (int) $done['id'] === $adminId);
        $t->assertTrue($app->session()->has('auth_user_id'));

        // Step 4: reusing the same recovery code fails
        $auth->attemptLogin('mfa@qrnova.dz', 'AdminSecret99', '127.0.0.1', 'Test', false, true);
        $t->assertTrue($auth->completePendingMfaLogin($recovery, '127.0.0.1', 'Test') === null, 'Recovery code must be single-use.');
    });

    $t->test('QR duplicate and Admin plan update / ticket reply work end-to-end', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $auth = new AuthService($app);
        $user = $auth->register('User A', 'usera@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $uid = (int) $user['id'];

        $qrRepo = new QrRepository($app->database());
        $origUuid = Uuid::v4();
        $qrRepo->create([
            'user_id' => $uid,
            'public_uuid' => $origUuid,
            'type' => 'url',
            'title' => 'Original QR',
            'payload' => 'https://example.com',
            'status' => 'active',
        ]);

        // Plan update
        $billingRepo = new BillingRepository($app->database());
        $pro = $billingRepo->findPlanBySlug('pro');
        $billingRepo->updatePlan((int) $pro['id'], [
            'name' => 'Pro Plus',
            'price' => 1900,
            'storage_limit_bytes' => 10737418240,
            'active_qr_limit' => 300,
            'retention_days' => 180,
            'dynamic_qr_enabled' => 1,
            'analytics_enabled' => 1,
            'svg_pdf_export_enabled' => 1,
            'active' => 1,
        ]);
        $updatedPro = $billingRepo->findPlanBySlug('pro');
        $t->assertSame('Pro Plus', $updatedPro['name'] ?? null);
        $t->assertSame(300, (int) ($updatedPro['active_qr_limit'] ?? 0));

        // Support ticket reply
        $sysRepo = new SystemRepository($app->database());
        $tid = $sysRepo->createTicket(Uuid::orderRef('TKT'), $uid, 'Need help', 'Question', 'normal');
        $sysRepo->replyTicket($tid, $uid, 'Resolved!', 'resolved');
        $tickets = $sysRepo->listTicketsByUser($uid);
        $t->assertSame('resolved', $tickets[0]['status'] ?? null);

        // Admin catalog route renders for super_admin
        $app->session()->set('auth_user_id', $uid);
        $app->session()->set('auth_user_role', 'super_admin');
        $app->session()->set('admin_last_activity', time());
        $resp = $app->handle(new Request('GET', '/admin/catalog'));
        $t->assertSame(200, $resp->statusCode());
        $t->assertContains('Original QR', $resp->content());
    });

    $t->test('FileLifecycleService blocks InfinityFree uploads and enforces quota/ownership locally', static function (TestRunner $t) use ($createSeededApp, $basePath): void {
        // 1. Default InfinityFree profile strictly refuses uploads
        $infApp = $createSeededApp();
        $infUser = (new AuthService($infApp))->register('Inf User', 'inf@qrnova.dz', 'Pass12345', 'ar', '127.0.0.1', 'Test');
        $infSvc = new \App\Services\FileLifecycleService($infApp);
        $t->assertThrows(\App\Exceptions\StorageCapabilityException::class, static function () use ($infSvc, $infUser): void {
            $infSvc->storePrivateFile((int) $infUser['id'], 'doc.pdf', '%PDF-1.4 test', 'application/pdf');
        });

        // 2. Local private storage enforces quota reservation, ownership isolation, and deletion release
        $tmpRoot = $basePath . '/storage/temporary/test_lifecycle_' . bin2hex(random_bytes(4));
        $localApp = $createSeededApp();
        $ref = new \ReflectionClass($localApp);
        $prop = $ref->getProperty('storage');
        $prop->setAccessible(true);
        $prop->setValue($localApp, new \App\Services\Storage\StorageManager([
            'deployment_profile' => 'local',
            'driver' => 'local_development',
            'capabilities' => ['allow_user_uploads' => true, 'allow_public_distribution' => false],
            'drivers' => ['local_development' => ['root' => $tmpRoot]],
        ]));

        $auth = new AuthService($localApp);
        $owner = $auth->register('Owner', 'owner@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $other = $auth->register('Other', 'other@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $svc = new \App\Services\FileLifecycleService($localApp);

        $stored = $svc->storePrivateFile((int) $owner['id'], 'hello.txt', 'QRNova-Content', 'text/plain', 15);
        $t->assertSame('active', $stored['status']);
        $t->assertSame('QRNova-Content', $svc->readPrivateFileForOwner($stored['public_uuid'], (int) $owner['id']));

        $t->assertThrows(\App\Exceptions\ForbiddenException::class, static function () use ($svc, $stored, $other): void {
            $svc->readPrivateFileForOwner($stored['public_uuid'], (int) $other['id']);
        });

        $svc->markDeletedForOwner($stored['public_uuid'], (int) $owner['id']);
        $quota = (new BillingRepository($localApp->database()))->quotaForUser((int) $owner['id']);
        $t->assertSame(0, (int) ($quota['used_bytes'] ?? -1));

        // Clean up temporary directory
        @rmdir($tmpRoot . '/' . (int) $owner['id']);
        @rmdir($tmpRoot);
    });

    $t->test('PDF-to-QR enforces InfinityFree block, validates %PDF- magic header, and works on Link->QR + local profile', static function (TestRunner $t) use ($createSeededApp, $basePath): void {
        // 1. InfinityFree profile renders page cleanly, blocks direct upload & public PDF serve with 501
        $infApp = $createSeededApp();
        $user = (new AuthService($infApp))->register('Pdf User', 'pdf@qrnova.dz', 'Pass12345', 'ar', '127.0.0.1', 'Test');
        $csrf = new \App\Helpers\Csrf($infApp->session());
        $tok = $csrf->token();

        $pageResp = $infApp->handle(new Request('GET', '/dashboard/pdf-qr'));
        $t->assertSame(200, $pageResp->statusCode());
        $t->assertContains('qn-pdf-dropzone', $pageResp->content());

        $upResp = $infApp->handle(new Request('POST', '/dashboard/pdf-qr/upload', [], ['_csrf_token' => $tok]));
        $t->assertSame(501, $upResp->statusCode(), 'Direct PDF upload must return 501 on InfinityFree.');

        $serveResp = $infApp->handle(new Request('GET', '/pdf/00000000-0000-4000-8000-000000000001'));
        $t->assertSame(501, $serveResp->statusCode(), 'Public PDF serve must return 501 on InfinityFree.');

        // Link -> QR works even on InfinityFree
        $linkResp = $infApp->handle(new Request('POST', '/dashboard/pdf-qr/link', [], [
            '_csrf_token' => $tok,
            'pdf_url' => 'https://drive.google.com/file/d/example123/view',
            'title' => 'Menu 2026',
            'frame' => 'SCAN PDF',
        ]));
        $t->assertSame(302, $linkResp->statusCode());
        $t->assertSame(1, (new QrRepository($infApp->database()))->countByUser((int) $user['id']));

        // 2. Local profile rejects spoofed .pdf without %PDF- magic bytes and allows genuine PDF
        $tmpRoot = $basePath . '/storage/temporary/test_pdf_' . bin2hex(random_bytes(4));
        $localApp = $createSeededApp();
        $ref = new \ReflectionClass($localApp);
        $prop = $ref->getProperty('storage');
        $prop->setAccessible(true);
        $prop->setValue($localApp, new \App\Services\Storage\StorageManager([
            'deployment_profile' => 'local',
            'driver' => 'local_development',
            'capabilities' => ['allow_user_uploads' => true, 'allow_public_distribution' => false],
            'drivers' => ['local_development' => ['root' => $tmpRoot]],
        ]));

        $lu = (new AuthService($localApp))->register('Local Pdf', 'lpdf@qrnova.dz', 'Pass12345', 'en', '127.0.0.1', 'Test');
        $svc = new \App\Services\FileLifecycleService($localApp);
        $t->assertThrows(\InvalidArgumentException::class, static function () use ($svc, $lu): void {
            $svc->storePrivateFile((int) $lu['id'], 'evil.pdf', '<?php echo 1;', 'application/pdf');
        });
        $okPdf = $svc->storePrivateFile((int) $lu['id'], 'catalog.pdf', '%PDF-1.4 fake catalog', 'application/pdf', 15);
        $t->assertSame('active', $okPdf['status']);
        $svc->markDeletedForOwner($okPdf['public_uuid'], (int) $lu['id']);
        @rmdir($tmpRoot . '/' . (int) $lu['id']);
        @rmdir($tmpRoot);

        // 3. ApprovedProductionStorage supports full direct upload + inline GET /pdf/{uuid} on compliant hosts
        $prodRoot = $basePath . '/storage/temporary/test_prod_pdf_' . bin2hex(random_bytes(4));
        $prodApp = $createSeededApp();
        $pref = new \ReflectionClass($prodApp);
        $pprop = $pref->getProperty('storage');
        $pprop->setAccessible(true);
        $pprop->setValue($prodApp, new \App\Services\Storage\StorageManager([
            'deployment_profile' => 'approved_cloud',
            'driver' => 'approved_production',
            'capabilities' => ['allow_user_uploads' => true, 'allow_public_distribution' => true],
            'drivers' => ['approved_production' => ['root' => $prodRoot]],
        ]));

        $pu = (new AuthService($prodApp))->register('Cloud Pdf', 'cpdf@qrnova.dz', 'Pass12345', 'ar', '127.0.0.1', 'Test');
        $psvc = new \App\Services\FileLifecycleService($prodApp);
        $pdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\n";
        $storedProd = $psvc->storePrivateFile((int) $pu['id'], 'كتالوج-2026.pdf', $pdfBytes, 'application/pdf', 30);
        $serveProd = $prodApp->handle(new Request('GET', '/pdf/' . $storedProd['public_uuid']));
        $t->assertSame(200, $serveProd->statusCode());
        $t->assertSame('application/pdf', $serveProd->header('Content-Type'));
        $t->assertContains('inline;', $serveProd->header('Content-Disposition'));
        $t->assertContains("filename*=UTF-8''", $serveProd->header('Content-Disposition'));
        $t->assertSame($pdfBytes, $serveProd->content());

        $psvc->markDeletedForOwner($storedProd['public_uuid'], (int) $pu['id']);
        @unlink($prodRoot . '/.htaccess');
        @rmdir($prodRoot . '/' . (int) $pu['id']);
        @rmdir($prodRoot);
    });

    $t->test('Every registered controller route points to an existing method', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();
        $checked = 0;
        foreach ($app->router()->all() as $route) {
            $handler = $route['handler'];
            if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
                $t->assertTrue(class_exists($handler[0]), "Missing controller: {$handler[0]}");
                $t->assertTrue(method_exists($handler[0], $handler[1]), "Missing method: {$handler[0]}::{$handler[1]}");
                $checked++;
            }
        }
        $t->assertTrue($checked >= 35, "Expected >= 35 controller routes, checked {$checked}.");
    });

    $t->test('REST API v1 supports Bearer auth, QR/Barcode CRUD, billing, admin RBAC, and logout revocation', static function (TestRunner $t) use ($createSeededApp): void {
        $app = $createSeededApp();

        // 1. Register via API
        $reg = $app->handle(new Request('POST', '/api/v1/auth/register', [], [
            'full_name' => 'Mobile User',
            'email' => 'mobile@qrnova.dz',
            'password' => 'StrongPass9',
            'locale' => 'ar',
        ], ['Accept' => 'application/json']));
        $t->assertSame(201, $reg->statusCode());
        $regJson = json_decode($reg->content(), true);
        $token = (string) ($regJson['token'] ?? '');
        $t->assertTrue(strpos($token, 'qnr_') === 0, 'Bearer token must start with qnr_.');

        $authHdr = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'];

        // 2. Unauthorized without token
        $unauth = $app->handle(new Request('GET', '/api/v1/me', [], [], ['Accept' => 'application/json']));
        $t->assertSame(401, $unauth->statusCode());

        // 3. Profile & metrics
        $me = $app->handle(new Request('GET', '/api/v1/me', [], [], $authHdr));
        $t->assertSame(200, $me->statusCode());
        $meJson = json_decode($me->content(), true);
        $t->assertSame('mobile@qrnova.dz', $meJson['user']['email'] ?? null);

        // 4. Create QR via API
        $qrCreate = $app->handle(new Request('POST', '/api/v1/qr', [], [
            'type' => 'url',
            'title' => 'API QR',
            'url' => 'https://qrnova.dz',
        ], $authHdr));
        $t->assertSame(201, $qrCreate->statusCode());
        $qrJson = json_decode($qrCreate->content(), true);
        $t->assertTrue(!empty($qrJson['uuid']));

        // 5. Create Barcode via API
        $bcCreate = $app->handle(new Request('POST', '/api/v1/barcodes', [], [
            'format' => 'EAN-13',
            'title' => 'Product',
            'payload' => '590123412345',
        ], $authHdr));
        $t->assertSame(201, $bcCreate->statusCode());

        // 6. Regular user blocked from Admin API
        $adminBlock = $app->handle(new Request('GET', '/api/v1/admin/overview', [], [], $authHdr));
        $t->assertSame(403, $adminBlock->statusCode());

        // 7. Billing endpoint returns plans
        $bill = $app->handle(new Request('GET', '/api/v1/billing', [], [], $authHdr));
        $t->assertSame(200, $bill->statusCode());
        $billJson = json_decode($bill->content(), true);
        $t->assertTrue(count($billJson['plans'] ?? []) >= 3);

        // 8. Logout revokes Bearer token
        $out = $app->handle(new Request('POST', '/api/v1/auth/logout', [], [], $authHdr));
        $t->assertSame(200, $out->statusCode());
        $afterLogout = $app->handle(new Request('GET', '/api/v1/me', [], [], $authHdr));
        $t->assertSame(401, $afterLogout->statusCode());
    });
};
