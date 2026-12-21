<?php
/** @var string $page */
/** @var \App\Core\Translator $translator */
$contentMap = [
    'features' => ['Platform Features', 'QRNova delivers genuine ISO/IEC 18004 QR Code generation (18 types), 10 standards-compliant 1D Barcode formats, pure-PHP SVG/PNG/PDF exports, BaridiMob manual subscription verification, RBAC permissions, and a dedicated Super Admin Control Center.'],
    'how-it-works' => ['How QRNova Works', '1. Create your account. 2. Open QR Studio or Barcode Studio to generate real scannable codes. 3. Download SVG, PNG, or PDF. 4. Optional: upgrade to Pro or Business via manual BaridiMob DZD reference submission verified by an administrator.'],
    'about' => ['About QRNova', 'QRNova is engineered as a lightweight, maintainable native PHP 8.x MVC SaaS platform designed for reliability without heavy server-side frameworks, Node.js runtimes, or SSH dependencies.'],
    'faq' => ['Frequently Asked Questions', 'Are generated QR codes real? Yes — encoded in pure PHP with Reed-Solomon ECC. Does QRNova store BaridiMob passwords or OTPs? Never — only the public transaction reference you submit. Can InfinityFree host user files? No — InfinityFree prohibits file hosting and distribution, so uploads are explicitly disabled under that deployment profile.'],
    'privacy' => ['Privacy Policy', 'QRNova minimizes personal data collection. Scan analytics do not store raw IP addresses — only hashed daily identifiers, device category, browser family, OS family, and referrer domain. Passwords are hashed with password_hash(PASSWORD_DEFAULT).'],
    'terms' => ['Terms of Service', 'Users are responsible for ensuring QR destinations and barcode payloads are lawful. Paid subscriptions are activated only after independent manual verification of DZD payments.'],
    'cookies' => ['Cookie Policy', 'QRNova uses strictly necessary session cookies (HttpOnly, SameSite=Lax) for authentication, CSRF protection, and language preferences. No third-party advertising trackers are used.'],
    'file-retention' => ['File Retention & InfinityFree Policy', 'Free plans define a 15-day retention metadata policy (100 MB proposed quota) for approved storage environments. On InfinityFree, actual user-file upload, storage, and public distribution are strictly disabled to comply with InfinityFree Terms of Service.'],
];
[$heading, $body] = $contentMap[$page] ?? ['Information', 'QRNova documentation.'];
?>
<article class="qn-card" style="max-width:820px; margin:0 auto;">
    <h1 class="qn-mt-0"><?= e($heading) ?></h1>
    <p><?= e($body) ?></p>
    <p class="qn-muted"><?= e($translator->trans('site.legal_honest_note')) ?></p>
</article>
