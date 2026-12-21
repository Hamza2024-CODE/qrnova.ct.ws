<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Helpers\Security;
use App\Helpers\Url;
use App\Repositories\BillingRepository;
use App\Repositories\QrRepository;
use App\Repositories\SystemRepository;
use App\Services\HealthService;
use App\Services\Qr\QrService;
use App\Validators\Validator;

/**
 * Public website, live QR demo, contact form, legal policies, SEO, and dynamic QR redirects.
 */
final class HomeController extends BaseController
{
    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $demoText = trim((string) $request->query('demo', 'https://qrnova.example'));
        if ($demoText === '' || strlen($demoText) > 180) {
            $demoText = 'https://qrnova.example';
        }
        $qrSvg = (new QrService())->renderSvg($demoText, ['fg' => '#1455A0', 'bg' => '#FFFFFF', 'margin' => 3]);

        $plans = $this->publicPlans();

        return $this->render('public/home', [
            'title' => $this->trans('app.home_title'),
            'demoText' => $demoText,
            'qrSvg' => $qrSvg,
            'plans' => $plans,
            'health' => (new HealthService($this->app))->status(),
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function page(Request $request, array $params = []): Response
    {
        $page = (string) ($request->attribute('page_name') ?? 'features');
        $allowed = ['features', 'how-it-works', 'about', 'faq', 'privacy', 'terms', 'cookies', 'file-retention'];
        if (!in_array($page, $allowed, true)) {
            throw new NotFoundException('Page not found.');
        }

        return $this->render('public/info_page', [
            'title' => ucfirst(str_replace('-', ' ', $page)) . ' — QRNova',
            'page' => $page,
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function developer(Request $request, array $params = []): Response
    {
        return $this->render('public/developer', [
            'title' => $this->trans('app.developer_title'),
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function download(Request $request, array $params = []): Response
    {
        $meta = $this->resolveApkMeta();
        $serverApk = $this->resolveServerApkPath();
        $apkSize = $meta['size'];
        if ($serverApk !== null && is_file($serverApk)) {
            $apkSize = number_format(((int) filesize($serverApk)) / 1048576, 1) . ' MB';
        }

        return $this->render('public/download', [
            'title' => $this->trans('site.download_page_title') . ' — QRNova',
            'apkUrl' => $meta['url'],
            'apkVersion' => $meta['version'],
            'apkSize' => $apkSize,
            'apkSha256' => $meta['sha256'],
            'serverApkAvailable' => $serverApk !== null,
            'githubReleasesUrl' => 'https://github.com/Hamza2024-CODE/qrnova.ct.ws/releases',
        ], 'layouts/public');
    }

    /**
     * Streams the Android APK directly from the server on compliant hosts
     * (VPS, cPanel, Cloud, or local XAMPP) where DEPLOYMENT_PROFILE !== 'infinityfree'.
     * On InfinityFree (10 MB hard limit & no file distribution), redirects safely to
     * the configured external HTTPS APK URL or GitHub Releases.
     *
     * @param array<string, string> $params
     */
    public function downloadApk(Request $request, array $params = []): Response
    {
        $serverApk = $this->resolveServerApkPath();
        if ($serverApk !== null && is_file($serverApk) && is_readable($serverApk)) {
            $bytes = file_get_contents($serverApk);
            if (is_string($bytes) && $bytes !== '') {
                return new Response($bytes, 200, [
                    'Content-Type' => 'application/vnd.android.package-archive',
                    'Content-Disposition' => 'attachment; filename="QRNova-v' . preg_replace('/[^0-9.]/', '', $this->resolveApkMeta()['version']) . '.apk"',
                    'Content-Length' => (string) strlen($bytes),
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
        }

        $meta = $this->resolveApkMeta();
        $fallback = $meta['url'] !== ''
            ? $meta['url']
            : 'https://github.com/Hamza2024-CODE/qrnova.ct.ws/releases';

        return Response::redirect($fallback, 302);
    }

    /** @return array{url: string, version: string, size: string, sha256: string} */
    private function resolveApkMeta(): array
    {
        $apkUrl = '';
        $apkVersion = '1.0.0';
        $apkSize = '63.1 MB';
        $apkSha256 = '86310E704A88E06F09D3EF34DABB759C2F11E34DE1A755A54DBE62B3';

        try {
            $sysRepo = new SystemRepository($this->app->database());
            $apkUrl = trim($sysRepo->getSetting('app_apk_url', ''));
            $apkVersion = trim($sysRepo->getSetting('app_apk_version', '1.0.0')) ?: '1.0.0';
            $apkSize = trim($sysRepo->getSetting('app_apk_size', '63.1 MB')) ?: '63.1 MB';
            $cfgHash = trim($sysRepo->getSetting('app_apk_sha256', ''));
            if ($cfgHash !== '') {
                $apkSha256 = $cfgHash;
            }
        } catch (\Throwable $ignored) {
            // Gracefully render defaults before settings table is populated
        }

        if ($apkUrl !== '' && !Url::isSafeExternalUrl($apkUrl)) {
            $apkUrl = '';
        }

        return [
            'url' => $apkUrl,
            'version' => $apkVersion,
            'size' => $apkSize,
            'sha256' => $apkSha256,
        ];
    }

    private function resolveServerApkPath(): ?string
    {
        $profile = strtolower((string) $this->app->config()->get('app.deployment_profile', 'infinityfree'));
        if ($profile === 'infinityfree') {
            return null;
        }

        $root = dirname(__DIR__, 2);
        foreach ([
            $root . '/storage/app/releases/QRNova.apk',
            $root . '/public/downloads/QRNova.apk',
        ] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** @param array<string, string> $params */
    public function pricing(Request $request, array $params = []): Response
    {
        return $this->render('public/pricing', [
            'title' => $this->trans('site.pricing_title') . ' — QRNova',
            'plans' => $this->publicPlans(),
        ], 'layouts/public');
    }

    /**
     * Serves the Web App Manifest with the strict application/manifest+json MIME type.
     * Prevents HTML 404 SyntaxError when Apache rewrites the request through index.php.
     *
     * @param array<string, string> $params
     */
    public function manifest(Request $request, array $params = []): Response
    {
        $file = dirname(__DIR__, 2) . '/public/manifest.webmanifest';
        $json = is_file($file) ? (string) file_get_contents($file) : '';
        if ($json === '' || json_decode($json, true) === null) {
            $json = (string) json_encode([
                'name' => 'QRNova — QR & Barcode SaaS',
                'short_name' => 'QRNova',
                'description' => 'Professional QR Code & Barcode Generator with Arabic, French, and English support.',
                'start_url' => './',
                'scope' => './',
                'display' => 'standalone',
                'orientation' => 'any',
                'background_color' => '#F4F8FF',
                'theme_color' => '#1455A0',
                'lang' => $this->app->translator()->locale(),
                'dir' => $this->app->translator()->direction(),
                'icons' => [[
                    'src' => 'assets/icons/qrnova-icon.svg',
                    'sizes' => '192x192 512x512 any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any maskable',
                ]],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        return new Response($json, 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Serves the PWA Service Worker with application/javascript MIME type.
     * Prevents "unsupported MIME type ('text/html')" when rewritten through index.php.
     *
     * @param array<string, string> $params
     */
    public function serviceWorker(Request $request, array $params = []): Response
    {
        $file = dirname(__DIR__, 2) . '/public/sw.js';
        $script = is_file($file) ? (string) file_get_contents($file) : "'use strict'; self.addEventListener('fetch', function(){});";

        return new Response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Loads active plans from MySQL, falling back to the canonical catalog
     * matching database/seeders/002_complete_seed.sql when unseeded or unavailable.
     *
     * @return array<int, array<string, mixed>>
     */
    private function publicPlans(): array
    {
        try {
            $plans = (new BillingRepository($this->app->database()))->listActivePlans();
            if (!empty($plans)) {
                return $plans;
            }
        } catch (\Throwable $ignored) {
            // Fall through to canonical default catalog so public pages stay complete
        }

        return [
            [
                'slug' => 'free',
                'name' => 'Free',
                'description' => 'Starter plan with static QR codes and basic barcodes',
                'price' => 0.00,
                'currency' => 'DZD',
                'billing_period' => 'free',
                'storage_limit_bytes' => 104857600,
                'active_qr_limit' => 10,
                'retention_days' => 15,
                'dynamic_qr_enabled' => 0,
                'analytics_enabled' => 0,
                'svg_pdf_export_enabled' => 0,
                'priority_support' => 0,
                'api_access_enabled' => 0,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'description' => 'Dynamic QR codes, analytics, SVG & PDF exports',
                'price' => 1500.00,
                'currency' => 'DZD',
                'billing_period' => 'monthly',
                'storage_limit_bytes' => 5368709120,
                'active_qr_limit' => 200,
                'retention_days' => 180,
                'dynamic_qr_enabled' => 1,
                'analytics_enabled' => 1,
                'svg_pdf_export_enabled' => 1,
                'priority_support' => 1,
                'api_access_enabled' => 0,
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'description' => 'High-volume QR/Barcode management, reports & API architecture',
                'price' => 4500.00,
                'currency' => 'DZD',
                'billing_period' => 'monthly',
                'storage_limit_bytes' => 53687091200,
                'active_qr_limit' => 2000,
                'retention_days' => 365,
                'dynamic_qr_enabled' => 1,
                'analytics_enabled' => 1,
                'svg_pdf_export_enabled' => 1,
                'priority_support' => 1,
                'api_access_enabled' => 1,
            ],
        ];
    }

    /** @param array<string, string> $params */
    public function contact(Request $request, array $params = []): Response
    {
        $success = $this->app->session()->getFlash('success');
        $error = $this->app->session()->getFlash('error');
        $contactEmail = 'boubakarseddikh@gmail.com';
        try {
            $configured = trim((string) (new SystemRepository($this->app->database()))->getSetting('contact_email', ''));
            if ($configured !== '' && strpos($configured, '.example') === false) {
                $contactEmail = $configured;
            }
        } catch (\Throwable $ignored) {
        }

        return $this->render('public/contact', [
            'title' => $this->trans('site.contact_title') . ' — QRNova',
            'success' => $success,
            'error' => $error,
            'contactEmail' => $contactEmail,
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function submitContact(Request $request, array $params = []): Response
    {
        $locale = $this->app->translator()->locale();
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'subject' => 'required|min:3|max:200',
            'message' => 'required|min:10|max:2000',
        ]);

        if ($validator->fails()) {
            $msg = $locale === 'ar'
                ? 'يرجى تعبئة جميع الحقول بشكل صحيح (الرسالة 10 أحرف على الأقل).'
                : ($locale === 'fr'
                    ? 'Veuillez remplir tous les champs valides (message de 10 caractères minimum).'
                    : 'Please fill in all contact fields with valid information (10+ characters for message).');
            $this->app->session()->flash('error', $msg);
            return $this->redirectToRoute('contact');
        }

        try {
            $data = $validator->validated();
            (new SystemRepository($this->app->database()))->saveContactMessage(
                (string) $data['full_name'],
                (string) $data['email'],
                (string) $data['subject'],
                (string) $data['message'],
                $locale
            );
        } catch (\Throwable $e) {
            $this->app->logger()->error('Contact form DB save failed: ' . $e->getMessage(), [
                'cause' => $e->getPrevious() !== null ? $e->getPrevious()->getMessage() : null,
            ]);
            $errMsg = $locale === 'ar'
                ? 'تعذّر حفظ الرسالة حالياً. يمكنك مراسلتنا مباشرةً عبر البريد الإلكتروني الظاهر بجانب النموذج.'
                : ($locale === 'fr'
                    ? 'Impossible d’enregistrer le message pour le moment. Contactez-nous directement par e-mail.'
                    : 'Unable to save your message right now. Please email us directly using the address shown beside the form.');
            $this->app->session()->flash('error', $errMsg);
            return $this->redirectToRoute('contact');
        }

        $this->app->session()->flash('success', $this->trans('site.contact_success'));
        return $this->redirectToRoute('contact');
    }

    /**
     * Public dynamic QR redirect endpoint (/r/{uuid}) with privacy-minimized scan tracking.
     *
     * @param array<string, string> $params
     */
    public function redirectQr(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $qrRepo = new QrRepository($this->app->database());
        $qr = $qrRepo->findByUuid($uuid);

        if ($qr === null || (string) $qr['status'] !== 'active') {
            throw new NotFoundException('QR Code not found or inactive.');
        }

        if (!empty($qr['expires_at']) && strtotime((string) $qr['expires_at']) < time()) {
            throw new NotFoundException('This QR Code has expired.');
        }

        $destination = trim((string) ($qr['destination_url'] ?: $qr['payload']));
        if (!Url::isSafeExternalUrl($destination)) {
            throw new NotFoundException('Invalid QR destination.');
        }

        $ua = $request->userAgent();
        $ref = $request->header('referer');
        $refDomain = $ref !== '' ? (string) parse_url($ref, PHP_URL_HOST) : null;
        $salt = gmdate('Y-m-d') . '|' . (string) $this->app->config()->get('app.key', 'qrnova');
        $visitorHash = hash('sha256', $salt . '|' . $request->ip() . '|' . $ua);

        $qrRepo->recordScan((int) $qr['id'], [
            'country_code' => null,
            'device_type' => Security::detectDeviceType($ua),
            'browser_family' => Security::detectBrowserFamily($ua),
            'os_family' => Security::detectOsFamily($ua),
            'referrer_domain' => $refDomain !== '' ? $refDomain : null,
            'visitor_hash' => $visitorHash,
        ]);

        return Response::redirect($destination, 302);
    }

    /**
     * Serves a stored PDF ONLY when the active deployment profile permits public distribution.
     * On InfinityFree, this always throws StorageCapabilityException (HTTP 501).
     *
     * @param array<string, string> $params
     */
    public function servePdf(Request $request, array $params = []): Response
    {
        $uuid = (string) ($params['uuid'] ?? '');
        $service = new \App\Services\FileLifecycleService($this->app);
        $result = $service->readDistributedPdf($uuid);
        $meta = $result['metadata'];
        $origName = (string) ($meta['original_filename'] ?? 'document.pdf');
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName) ?? 'document.pdf';
        $encodedName = rawurlencode($origName);

        return new Response($result['contents'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"; filename*=UTF-8\'\'' . $encodedName,
            'Content-Length' => (string) strlen($result['contents']),
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param array<string, string> $params */
    public function health(Request $request, array $params = []): Response
    {
        return $this->json((new HealthService($this->app))->status(), 200);
    }

    /** @param array<string, string> $params */
    public function offline(Request $request, array $params = []): Response
    {
        return $this->render('public/offline', ['title' => 'Offline — QRNova'], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function sitemap(Request $request, array $params = []): Response
    {
        $baseUrl = rtrim((string) $this->app->config()->get('app.url', 'http://localhost'), '/');
        $paths = ['/', '/features', '/pricing', '/how-it-works', '/developer', '/download', '/about', '/faq', '/contact', '/privacy', '/terms'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($paths as $p) {
            $xml .= '<url><loc>' . htmlspecialchars($baseUrl . $p, ENT_QUOTES, 'UTF-8') . '</loc></url>';
        }
        $xml .= '</urlset>';
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @param array<string, string> $params */
    public function switchLocale(Request $request, array $params = []): Response
    {
        $locale = (string) ($params['locale'] ?? '');
        $translator = $this->app->translator();

        if (in_array($locale, $translator->supported(), true)) {
            $this->app->session()->set('locale', $locale);
            $translator->setLocale($locale);
        }

        $redirect = (string) $request->query('redirect', '');
        $target = Url::isSafeInternalPath($redirect)
            ? $redirect
            : $this->app->router()->route('home');

        return $this->redirect($target);
    }
}
