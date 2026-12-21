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

        $plans = [];
        try {
            $plans = (new BillingRepository($this->app->database()))->listActivePlans();
        } catch (\Throwable $ignored) {
            // Gracefully display page even before database import
        }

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
        $apkUrl = '';
        $apkVersion = '1.0.0';
        $apkSize = '61.6 MB';
        $apkSha256 = '';

        try {
            $sysRepo = new SystemRepository($this->app->database());
            $apkUrl = trim($sysRepo->getSetting('app_apk_url', ''));
            $apkVersion = trim($sysRepo->getSetting('app_apk_version', '1.0.0')) ?: '1.0.0';
            $apkSize = trim($sysRepo->getSetting('app_apk_size', '61.6 MB')) ?: '61.6 MB';
            $apkSha256 = trim($sysRepo->getSetting('app_apk_sha256', ''));
        } catch (\Throwable $ignored) {
            // Gracefully render PWA install even before settings are populated
        }

        if ($apkUrl !== '' && !Url::isSafeExternalUrl($apkUrl)) {
            $apkUrl = '';
        }

        return $this->render('public/download', [
            'title' => $this->trans('site.download_page_title') . ' — QRNova',
            'apkUrl' => $apkUrl,
            'apkVersion' => $apkVersion,
            'apkSize' => $apkSize,
            'apkSha256' => $apkSha256,
            'githubReleasesUrl' => 'https://github.com/Hamza2024-CODE/qrnova.ct.ws/releases',
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function pricing(Request $request, array $params = []): Response
    {
        $plans = [];
        try {
            $plans = (new BillingRepository($this->app->database()))->listActivePlans();
        } catch (\Throwable $ignored) {
        }

        return $this->render('public/pricing', [
            'title' => $this->trans('site.pricing_title') . ' — QRNova',
            'plans' => $plans,
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function contact(Request $request, array $params = []): Response
    {
        $success = $this->app->session()->getFlash('success');
        $error = $this->app->session()->getFlash('error');

        return $this->render('public/contact', [
            'title' => $this->trans('site.contact_title') . ' — QRNova',
            'success' => $success,
            'error' => $error,
        ], 'layouts/public');
    }

    /** @param array<string, string> $params */
    public function submitContact(Request $request, array $params = []): Response
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'subject' => 'required|min:3|max:200',
            'message' => 'required|min:10|max:2000',
        ]);

        if ($validator->fails()) {
            $this->app->session()->flash('error', 'Please fill in all contact fields with valid information.');
            return $this->redirectToRoute('contact');
        }

        $data = $validator->validated();
        (new SystemRepository($this->app->database()))->saveContactMessage(
            (string) $data['full_name'],
            (string) $data['email'],
            (string) $data['subject'],
            (string) $data['message'],
            $this->app->translator()->locale()
        );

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
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($meta['original_filename'] ?? 'document.pdf')) ?? 'document.pdf';

        return new Response($result['contents'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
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
