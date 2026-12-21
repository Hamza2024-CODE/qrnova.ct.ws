<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var string $apkUrl */
/** @var string $apkVersion */
/** @var string $apkSize */
/** @var string $apkSha256 */
/** @var bool $serverApkAvailable */
/** @var string $githubReleasesUrl */
use App\Helpers\Icon;
$locale = $translator->locale();
$isAr = $locale === 'ar';
$isFr = $locale === 'fr';
$hasDirectServer = !empty($serverApkAvailable);
$downloadHref = $hasDirectServer
    ? $router->route('download.apk')
    : ($apkUrl !== '' ? $apkUrl : $githubReleasesUrl);
$downloadLabel = $hasDirectServer
    ? ($isAr ? "تحميل مباشر من السيرفر (v{$apkVersion})" : ($isFr ? "Télécharger depuis le serveur (v{$apkVersion})" : "Direct Server Download (v{$apkVersion})"))
    : ($apkUrl !== ''
        ? ($isAr ? "تحميل Android APK (v{$apkVersion})" : ($isFr ? "Télécharger APK (v{$apkVersion})" : "Download Android APK (v{$apkVersion})"))
        : ($isAr ? 'تحميل Android APK عبر GitHub' : ($isFr ? 'Télécharger APK via GitHub' : 'Download APK via GitHub')));
?>
<section class="qn-hero qn-hero--split">
    <div>
        <span class="qn-badge qn-badge--teal"><?= Icon::svg('download', 14) ?> <?= $isAr ? 'Android & PWA · مجاني' : 'Android & PWA · Free' ?></span>
        <h1 class="qn-hero__title">
            <?= $isAr ? 'احصل على تطبيق QRNova في جيبك' : ($isFr ? 'Emportez QRNova partout avec vous' : 'Take QRNova Everywhere You Go') ?>
        </h1>
        <p class="qn-hero__subtitle">
            <?= $isAr
                ? 'ولّد رموز QR وPDF → QR والباركود بـ 10 معايير، امسح الرموز بالكاميرا، واحفظ السجل والمفضلة بتصميم Liquid Glass أنيق يدعم العربية والفرنسية والإنجليزية والوضع الداكن.'
                : ($isFr
                    ? 'Générez des QR Codes, PDF → QR et codes-barres (10 formats), scannez par caméra et gérez votre historique avec une interface Liquid Glass.'
                    : 'Generate QR codes, PDF → QR, and 10-format barcodes, scan with your camera, and save local history inside a sleek Liquid-Glass interface.') ?>
        </p>

        <div class="qn-hero__actions">
            <a href="<?= e($downloadHref) ?>"<?= $hasDirectServer ? '' : ' target="_blank" rel="noopener noreferrer"' ?> class="qn-btn qn-btn--primary qn-btn--lg">
                <?= Icon::svg('download', 18) ?> <?= e($downloadLabel) ?>
            </a>
            <button type="button" id="qn-pwa-install" class="qn-btn qn-btn--teal qn-btn--lg">
                <?= Icon::svg('zap', 18) ?> <?= $isAr ? 'تثبيت كتطبيق ويب (PWA)' : ($isFr ? 'Installer en PWA' : 'Install Web App (PWA)') ?>
            </button>
        </div>
        <?php if ($hasDirectServer && $apkUrl !== ''): ?>
            <p class="qn-muted qn-mt-16 qn-mb-0" style="font-size:0.84rem;">
                <?= $isAr ? 'رابط بديل:' : 'Mirror:' ?>
                <a href="<?= e($apkUrl) ?>" target="_blank" rel="noopener noreferrer">GitHub Releases / External HTTPS</a>
            </p>
        <?php endif; ?>
        <p id="qn-pwa-msg" class="qn-muted qn-mt-16 qn-mb-0" style="font-size:0.86rem;"></p>
    </div>

    <div class="qn-card" style="background:var(--qn-surface-strong); text-align:center;">
        <div class="qn-dev-avatar" style="width:76px; height:76px; border-radius:24px; background:linear-gradient(135deg,#1455A0,#3B82F6); margin-bottom:14px;">
            <?= Icon::svg('qr', 38) ?>
        </div>
        <h2 class="qn-mt-0" style="font-size:1.15rem; margin-bottom:6px;">QRNova Mobile</h2>
        <p class="qn-muted qn-mb-16" style="font-size:0.88rem;">
            <?= $isAr ? 'الإصدار' : 'Version' ?>: <strong>v<?= e($apkVersion) ?></strong> ·
            <?= $isAr ? 'الحجم' : 'Size' ?>: <strong><?= e($apkSize) ?></strong>
        </p>
        <div class="qn-tech-chips" style="justify-content:center;">
            <span class="qn-tech-chip">Android 6.0+</span>
            <span class="qn-tech-chip">Liquid Glass UI</span>
            <span class="qn-tech-chip">AR / FR / EN</span>
            <span class="qn-tech-chip">Dark Mode</span>
        </div>
        <?php if ($apkSha256 !== ''): ?>
            <p class="qn-muted qn-mt-16 qn-mb-0" style="font-size:0.74rem; word-break:break-all;">
                SHA-256: <code><?= e($apkSha256) ?></code>
            </p>
        <?php endif; ?>
    </div>
</section>

<!-- App Features -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? 'كل مزايا المنصة داخل التطبيق' : ($isFr ? 'Toutes les fonctionnalités intégrées' : 'Every Platform Feature in One App') ?></h2>
    </div>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('qr', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'توليد QR متقدم (18 نوعاً)' : 'Advanced QR Studio' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'روابط، Wi-Fi، vCard، واتساب، بريد، هاتف، SMS، موقع جغرافي، فعاليات، قوائم طعام، وروابط ملفات.' : 'URL, Wi-Fi, vCard, WhatsApp, Email, Phone, SMS, Geo, Event, Menu & document links with colors and frames.' ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('file', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'تحويل PDF إلى QR Code' : 'PDF → QR Converter' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'حوّل روابط الكتالوجات والقوائم والفواتير والكتب إلى رمز QR قابل للطباعة فوراً.' : 'Turn catalog, menu, book, or invoice PDF links into instant scannable QR codes.' ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('barcode', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'باركود حقيقي (10 معايير)' : 'Real 10-Format Barcode' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'رسم فعلي لـ EAN-13 وEAN-8 وUPC-A وUPC-E وCode 128 وCode 39 وCode 93 وITF-14 وCodabar وITF.' : 'Real rendered bars with automatic GS1 check-digit validation across all 10 standards.' ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('activity', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'ماسح الكاميرا الفوري' : 'Instant Camera Scanner' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'امسح أي رمز QR أو باركود بسرعة مع حفظ تلقائي في السجل المحلي.' : 'Fast camera scanning for QR and barcodes with automatic saving to local history.' ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('layers', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'السجل والمفضلة' : 'History & Favorites' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'احتفظ بجميع الرموز التي أنشأتها أو مسحتها مع إمكانية التثبيت في المفضلة.' : 'Keep generated and scanned codes locally with favorite bookmarking.' ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('credit-card', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'الخطط وبريدي موب + المطور' : 'Plans, BaridiMob & Developer' ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'مقارنة خطط DZD وتعليمات بريدي موب الآمنة وصفحة تعريف كاملة بمطور المنصة.' : 'DZD plan comparison, safe BaridiMob instructions, and the full Developer profile page.' ?></p>
        </article>
    </div>
</section>

<!-- Install Instructions -->
<section class="qn-section">
    <div class="qn-grid qn-grid--2">
        <article class="qn-card">
            <span class="qn-badge qn-badge--success">Android APK</span>
            <h3 class="qn-mt-16"><?= $isAr ? 'طريقة تثبيت ملف APK على Android' : 'How to Install Android APK' ?></h3>
            <ul class="qn-feature-list qn-mb-0">
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'اضغط على زر التحميل لتحميل ملف app-release.apk.' : 'Tap Download to save app-release.apk from our official release link.' ?></li>
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'اسمح بتثبيت التطبيقات من هذا المصدر عند الطلب.' : 'Allow installation from your browser source when prompted.' ?></li>
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'افتح التطبيق واستمتع بجميع الأدوات مع الوضع الداكن واللغات الثلاث.' : 'Launch QRNova and enjoy QR, PDF → QR, Barcode, Scanner & Dark Mode.' ?></li>
            </ul>
        </article>
        <article class="qn-card">
            <span class="qn-badge qn-badge--primary">iOS / Desktop (PWA)</span>
            <h3 class="qn-mt-16"><?= $isAr ? 'التثبيت على iPhone وiPad والكمبيوتر' : 'Install on iPhone, iPad & Desktop' ?></h3>
            <ul class="qn-feature-list qn-mb-0">
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'على iPhone: افتح الموقع في Safari ثم اضغط مشاركة ← «إضافة إلى الشاشة الرئيسية».' : 'iOS Safari: tap Share → "Add to Home Screen".' ?></li>
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'على Chrome / Edge: اضغط زر «تثبيت كتطبيق ويب (PWA)» بالأعلى.' : 'Chrome / Edge: click the "Install Web App (PWA)" button above.' ?></li>
                <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'تحديث تلقائي فوري دون إعادة التحميل.' : 'Always up-to-date automatically without manual downloads.' ?></li>
            </ul>
        </article>
    </div>
</section>
