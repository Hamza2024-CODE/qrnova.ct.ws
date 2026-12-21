<?php
/** @var string $page */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';

if ($page === 'features'):
    $qrTypes = $isAr ? [
        'روابط الويب (URL)', 'نص عادي (Text)', 'ملفات PDF (كتالوج/منيو)', 'الصور (Image)',
        'الفيديو (Video)', 'الصوت (Audio)', 'المستندات (Document)', 'شبكة Wi-Fi',
        'بطاقة اتصال vCard', 'بريد إلكتروني', 'رقم هاتف', 'رسالة SMS',
        'موقع جغرافي (GPS)', 'محادثة واتساب', 'حسابات التواصل', 'فعالية تقويم (Event)',
        'قائمة طعام رقمية', 'تحميل تطبيق (App)',
    ] : ($isFr ? [
        'URL Web', 'Texte brut', 'PDF (catalogue/menu)', 'Image',
        'Vidéo', 'Audio', 'Document', 'Wi-Fi',
        'Carte vCard', 'E-mail', 'Téléphone', 'SMS',
        'Coordonnées GPS', 'WhatsApp', 'Réseaux sociaux', 'Événement',
        'Menu digital', 'Lien d’application',
    ] : [
        'Website URL', 'Plain Text', 'PDF (Catalog/Menu)', 'Image Link',
        'Video Link', 'Audio Link', 'Document Link', 'Wi-Fi Network',
        'vCard Contact', 'Email', 'Phone Call', 'SMS Message',
        'GPS Location', 'WhatsApp Chat', 'Social Profile', 'Calendar Event',
        'Digital Menu', 'App Download',
    ]);

    $barcodes = [
        ['EAN-13', $isAr ? 'المنتجات الاستهلاكية العالمية مع تحقق تلقائي لرقم الفحص' : ($isFr ? 'Produits de grande consommation avec clé de contrôle' : 'Global retail products with automatic check digit')],
        ['EAN-8', $isAr ? 'العبوات الصغيرة والمنتجات المدمجة' : ($isFr ? 'Petits emballages et produits compacts' : 'Small packages and compact retail labels')],
        ['UPC-A', $isAr ? 'معيار أمريكا الشمالية لمتاجر التجزئة' : ($isFr ? 'Standard nord-américain de vente au détail' : 'North American retail point-of-sale standard')],
        ['UPC-E', $isAr ? 'النسخة المضغوطة من UPC للمساحات الصغيرة' : ($isFr ? 'Version compacte du code UPC' : 'Zero-suppressed compact UPC format')],
        ['Code 128', $isAr ? 'الشحن، اللوجستيك، وتتبع المخزون عالي الكثافة' : ($isFr ? 'Logistique, expédition et gestion de stock' : 'High-density logistics, shipping & inventory')],
        ['Code 39', $isAr ? 'الصناعة والمستودعات وبطاقات التعريف' : ($isFr ? 'Industrie, entrepôts et badges' : 'Industrial manufacturing, badges & warehousing')],
        ['Code 93', $isAr ? 'تشفير مدمج للأحرف والأرقام في الأنظمة المؤسسية' : ($isFr ? 'Encodage alphanumérique compact' : 'Compact alphanumeric enterprise labeling')],
        ['ITF-14', $isAr ? 'كرتونات الشحن والتغليف الخارجي بالجملة' : ($isFr ? 'Cartons de transport et palettes' : 'Wholesale shipping cartons & outer cases')],
        ['Codabar', $isAr ? 'المكتبات، المختبرات، وطرود التوصيل' : ($isFr ? 'Bibliothèques, laboratoires et colis' : 'Libraries, labs & courier tracking')],
        ['ITF', $isAr ? 'أرقام مزدوجة عالية الكفاءة لعمليات التغليف' : ($isFr ? 'Numérique entrelacé haute efficacité' : 'Interleaved 2 of 5 numeric packaging')],
    ];
?>
<section class="qn-section qn-mt-0">
    <div class="qn-section__center">
        <span class="qn-badge qn-badge--primary"><?= Icon::svg('sparkles', 14) ?> <?= $isAr ? 'قدرات المنصة الكاملة' : ($isFr ? 'Toutes les capacités' : 'Complete Platform Capabilities') ?></span>
        <h1 class="qn-section__title" style="margin-top:12px;">
            <?= $isAr ? 'كل مزايا QRNova في منصة واحدة' : ($isFr ? 'Toutes les fonctionnalités de QRNova' : 'Everything Inside QRNova') ?>
        </h1>
        <p class="qn-section__subtitle">
            <?= $isAr
                ? 'منصة SaaS متكاملة لإنشاء وتخصيص وإدارة رموز QR والباركود، مصممة للأفراد والمتاجر والمطاعم والشركات بواجهة سريعة بالعربية والفرنسية والإنجليزية.'
                : ($isFr
                    ? 'Une plateforme SaaS complète pour créer, personnaliser et suivre vos QR Codes et codes-barres en Arabe, Français et Anglais.'
                    : 'An all-in-one SaaS platform to design, manage, export, and track standards-compliant QR codes and barcodes in Arabic, French, and English.') ?>
        </p>
        <div class="qn-hero__actions" style="justify-content:center; margin-top:20px;">
            <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--lg"><?= Icon::svg('sparkles', 18) ?> <?= e($translator->trans('site.cta_start')) ?></a>
            <a href="<?= e($router->route('pricing')) ?>" class="qn-btn qn-btn--outline qn-btn--lg"><?= Icon::svg('credit-card', 18) ?> <?= e($translator->trans('site.cta_pricing')) ?></a>
        </div>
    </div>
</section>

<!-- Flagship PDF -> QR -->
<section class="qn-section">
    <div class="qn-card qn-card--featured">
        <div class="qn-hero--split" style="gap:24px;">
            <div>
                <span class="qn-badge qn-badge--teal"><?= Icon::svg('file', 14) ?> <?= $isAr ? 'الميزة الأهم' : ($isFr ? 'Fonctionnalité phare' : 'Signature Feature') ?></span>
                <h2 class="qn-section__title" style="margin-top:10px;">
                    <?= $isAr ? 'تحويل ملفات وروابط PDF إلى رمز QR Code' : ($isFr ? 'Convertisseur PDF vers QR Code' : 'PDF to QR Code Studio') ?>
                </h2>
                <p class="qn-muted" style="font-size:0.98rem;">
                    <?= $isAr
                        ? 'حوّل الكتالوجات، قوائم الطعام، الكتب، الشهادات، أو الفواتير إلى رمز QR احترافي جاهز للطباعة مع إطار «SCAN PDF». يعمل تحويل روابط PDF السحابية (Google Drive / Dropbox / HTTPS) فوراً، بينما يتفعّل الرفع المباشر (حتى 50 ميجابايت مع فحص توقيع %PDF-) على الاستضافات التي تسمح بتخزين ملفات المستخدمين.'
                        : ($isFr
                            ? 'Transformez catalogues, menus, livres ou factures en QR Code prêt à imprimer avec cadre « SCAN PDF ». Les liens cloud fonctionnent partout ; le dépôt direct (50 Mo max avec vérification %PDF-) s’active sur les hébergements compatibles.'
                            : 'Turn catalogs, menus, books, or invoices into print-ready QR codes with a “SCAN PDF” frame. Cloud PDF links work everywhere; direct 50 MB uploads with %PDF- signature validation activate on storage-enabled hosts.') ?>
                </p>
                <a href="<?= e($router->route('dashboard.pdf_qr')) ?>" class="qn-btn qn-btn--teal qn-mt-16">
                    <?= Icon::svg('qr', 17) ?> <?= $isAr ? 'افتح استوديو PDF → QR' : ($isFr ? 'Ouvrir PDF → QR' : 'Open PDF → QR Studio') ?>
                </a>
            </div>
            <div class="qn-card" style="background:var(--qn-surface-strong);">
                <ul class="qn-feature-list qn-mb-0">
                    <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'معاينة فورية وإطار مخصص للطباعة' : ($isFr ? 'Aperçu instantané & cadre personnalisable' : 'Live preview & print-ready CTA frame') ?></li>
                    <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'دعم الألوان المخصصة ونمط النقاط الدائري' : ($isFr ? 'Couleurs personnalisées et points arrondis' : 'Custom colors & rounded dot styles') ?></li>
                    <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'تصدير SVG و PNG و PDF عالي الدقة' : ($isFr ? 'Exports SVG, PNG et PDF haute définition' : 'Crisp SVG, PNG & PDF downloads') ?></li>
                    <li><?= Icon::svg('check', 16) ?> <?= $isAr ? 'إحصائيات مسح عند استخدام QR ديناميكي' : ($isFr ? 'Suivi des scans avec QR dynamique' : 'Scan tracking with dynamic redirects') ?></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- 6 Deep-Dive Capability Cards -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? 'وحدات المنصة الرئيسية' : ($isFr ? 'Modules principaux' : 'Core SaaS Modules') ?></h2>
    </div>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('qr', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'محرك QR حقيقي ومعياري' : ($isFr ? 'Moteur QR conforme ISO' : 'Real ISO/IEC 18004 QR Engine') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'توليد حقيقي قابل للمسح بكل الهواتف (Reed-Solomon ECC)، مع تحكم كامل في الألوان، النقاط، الإطار، منطقة الهدوء، وفحص نسبة التباين.' : ($isFr ? 'Génération réelle ISO avec correction Reed-Solomon, couleurs, style des points, cadre CTA et contrôle du contraste.' : 'Pure-PHP matrix encoder with Reed-Solomon ECC, colors, dot styles, CTA frames, quiet zone, and contrast verification.') ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('activity', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'رموز ديناميكية قابلة للتعديل' : ($isFr ? 'QR dynamiques modifiables' : 'Editable Dynamic QR Codes') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'غيّر الرابط المستهدف في أي لحظة دون إعادة طباعة الرمز، وفعّل أو عطّل الرمز بضغطة زر عبر روابط UUID عامة وآمنة.' : ($isFr ? 'Modifiez la destination à tout moment sans réimprimer, avec activation/désactivation instantanée et UUID public.' : 'Update destination URLs anytime without reprinting, toggle active status, and protect internal IDs with public UUIDs.') ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('chart', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'إحصائيات مسح تحترم الخصوصية' : ($isFr ? 'Analytiques respectueuses de la vie privée' : 'Privacy-Minimized Analytics') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'تتبّع عدد عمليات المسح اليومية، نوع الجهاز، المتصفح، نظام التشغيل، والمصدر دون تخزين عناوين IP الخام للمستخدمين.' : ($isFr ? 'Suivi des scans par jour, appareil, navigateur, OS et source sans stocker d’adresses IP brutes.' : 'Monitor daily scans, devices, browsers, OS families, and referrers without storing raw visitor IP addresses.') ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('download', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'تصدير للطباعة وتقارير CSV/PDF' : ($isFr ? 'Exports impression & rapports' : 'Print Exports & Admin Reports') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'تصدير SVG متجهي، PNG ثنائي، وPDF للطباعة الاحترافية، مع حماية تصدير CSV من حقن المعادلات وتقارير PDF منظمة.' : ($isFr ? 'Exports SVG vectoriel, PNG, PDF ainsi que CSV protégé contre l’injection de formules.' : 'Download crisp vector SVG, binary PNG, and print PDF, plus formula-safe CSV exports and structured PDF reports.') ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('shield', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'أمان متقدم وصلاحيات RBAC' : ($isFr ? 'Sécurité, RBAC & MFA' : 'Enterprise Security, RBAC & MFA') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'تشفير كلمات المرور، حماية CSRF وXSS وSQL Injection، تقييد محاولات الدخول، توثيق TOTP MFA مشفّر بـ AES-256-GCM، وسجلات تدقيق كاملة.' : ($isFr ? 'Protection CSRF/XSS/SQLi, limitation brute-force, MFA TOTP chiffré AES-256-GCM et journal d’audit.' : 'Prepared PDO queries, CSRF/XSS guards, login throttling, AES-256-GCM encrypted TOTP MFA, RBAC roles, and audit trails.') ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('credit-card', 22) ?></div>
            <h3 class="qn-mt-0"><?= $isAr ? 'فوترة محلية عبر بريدي موب' : ($isFr ? 'Facturation locale BaridiMob' : 'BaridiMob Billing & Invoices') ?></h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'خطط بالدينار الجزائري (DZD)، منع تكرار مراجع المعاملات، تفعيل ذري بعد المراجعة الإدارية، وإصدار فواتير PDF مرقّمة تسلسلياً.' : ($isFr ? 'Plans en DZD, anti-doublon des références, validation atomique et factures PDF séquentielles.' : 'Local DZD subscriptions, duplicate-reference blocking, idempotent admin approval, and sequential PDF invoices.') ?></p>
        </article>
    </div>
</section>

<!-- 18 QR Code Types -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? '18 نوعاً من رموز QR المدعومة' : ($isFr ? '18 types de QR Codes pris en charge' : 'All 18 Supported QR Code Types') ?></h2>
        <p class="qn-section__subtitle"><?= $isAr ? 'صيغة قياسية لكل حالة استخدام شخصية أو تجارية أو مؤسسية.' : ($isFr ? 'Un format normalisé pour chaque besoin.' : 'Standards-formatted payloads for every business and personal workflow.') ?></p>
    </div>
    <div class="qn-card">
        <div class="qn-tech-chips" style="justify-content:center; gap:10px;">
            <?php foreach ($qrTypes as $qt): ?>
                <span class="qn-tech-chip" style="padding:9px 16px;"><?= Icon::svg('qr', 14) ?> <span style="margin-inline-start:6px;"><?= e($qt) ?></span></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 10 Barcode Formats -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? '10 معايير باركود عالمية (1D)' : ($isFr ? '10 standards de codes-barres (1D)' : '10 Global 1D Barcode Standards') ?></h2>
        <p class="qn-section__subtitle"><?= $isAr ? 'حساب تلقائي لأرقام الفحص والتحقق الصارم قبل التصدير والطباعة.' : ($isFr ? 'Calcul automatique de la clé de contrôle et validation stricte.' : 'Automatic check-digit calculation and strict validation before export.') ?></p>
    </div>
    <div class="qn-grid qn-grid--2">
        <?php foreach ($barcodes as [$codeName, $codeDesc]): ?>
            <article class="qn-card" style="display:flex; align-items:flex-start; gap:14px; padding:18px;">
                <span class="qn-badge qn-badge--primary" style="flex-shrink:0;"><?= e($codeName) ?></span>
                <p class="qn-muted qn-mb-0" style="font-size:0.92rem;"><?= e($codeDesc) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- Mobile App & PWA Highlight -->
<section class="qn-section">
    <div class="qn-card qn-card--featured" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:20px;">
        <div style="max-width:650px;">
            <span class="qn-badge qn-badge--teal"><?= Icon::svg('download', 14) ?> PWA &amp; Android APK</span>
            <h2 class="qn-mb-0" style="margin-top:8px; font-size:1.35rem;">
                <?= $isAr ? 'اعمل من المتصفح أو من تطبيق الهاتف' : ($isFr ? 'Utilisable sur le web et sur mobile' : 'Works on Web, PWA & Android App') ?>
            </h2>
            <p class="qn-muted qn-mb-0" style="margin-top:6px;">
                <?= $isAr
                    ? 'ثبّت QRNova كتطبيق ويب تقدمي (PWA) أو حمّل تطبيق Flutter لنظام Android بواجهة Liquid-Glass تضم توليد QR وPDF→QR و10 معايير باركود والماسح الضوئي والسجل والمفضلة.'
                    : ($isFr
                        ? 'Installez la PWA ou téléchargez l’application Android Flutter avec QR, PDF→QR, 10 codes-barres, scanner et historique.'
                        : 'Install as a PWA or download the Flutter Android app featuring QR, PDF→QR, all 10 barcodes, live scanner, history, and favorites.') ?>
            </p>
        </div>
        <div class="qn-actions-inline">
            <a href="<?= e($router->route('download')) ?>" class="qn-btn qn-btn--teal"><?= Icon::svg('download', 17) ?> <?= e($translator->trans('site.nav_download')) ?></a>
            <a href="<?= e($router->route('pricing')) ?>" class="qn-btn qn-btn--primary"><?= Icon::svg('credit-card', 17) ?> <?= e($translator->trans('site.cta_pricing')) ?></a>
        </div>
    </div>
</section>
<?php
    return;
endif;

$contentMap = [
    'how-it-works' => [
        $isAr ? 'كيف تعمل المنصة' : ($isFr ? 'Comment ça marche' : 'How QRNova Works'),
        $isAr
            ? '1) أنشئ حسابك مجاناً في ثوانٍ. 2) اختر نوع رمز QR أو الباركود وخصّص الألوان والنمط والإطار. 3) حمّل الرمز بصيغة جاهزة للطباعة (SVG / PNG / PDF) أو شاركه مباشرةً. 4) عند الحاجة، رقّ خطتك عبر مرجع التحويل الرسمي لبريدي موب.'
            : ($isFr
                ? '1. Créez votre compte. 2. Ouvrez QR Studio ou Barcode Studio pour générer des codes scannables. 3. Exportez en SVG, PNG ou PDF. 4. Passez à Pro ou Business via BaridiMob.'
                : '1. Create your account. 2. Open QR Studio or Barcode Studio to generate real scannable codes. 3. Download SVG, PNG, or PDF. 4. Optional: upgrade to Pro or Business via verified manual BaridiMob DZD reference.'),
    ],
    'about' => [
        $isAr ? 'عن منصة QRNova' : ($isFr ? 'À propos de QRNova' : 'About QRNova'),
        $isAr
            ? 'منصة SaaS جزائرية حديثة صُممت للأفراد والمتاجر والمؤسسات لإنشاء وإدارة الهويات البصرية الرقمية عبر رموز QR والباركود بواجهة سريعة تدعم العربية والفرنسية والإنجليزية والوضع الداكن.'
            : ($isFr
                ? 'QRNova est une plateforme SaaS algérienne conçue pour les particuliers, commerces et entreprises en Arabe, Français et Anglais.'
                : 'QRNova is a modern Algerian SaaS platform engineered for individuals, stores, and enterprises to create and manage scannable QR codes and barcodes in Arabic, French, and English.'),
    ],
    'faq' => [
        $isAr ? 'الأسئلة الشائعة' : ($isFr ? 'Questions fréquentes' : 'Frequently Asked Questions'),
        $isAr
            ? 'هل الرموز المولَّدة حقيقية وقابلة للمسح؟ نعم، كل رمز يتم ترميزه وفق المعايير القياسية العالمية. هل تطلب QRNova كلمة مرور بريدي موب أو OTP؟ أبداً، يُستخدم مرجع المعاملة الرسمي فقط. هل يمكن تجربة المنصة مجاناً؟ نعم، الخطة المجانية متاحة دون بطاقة بنكية.'
            : ($isFr
                ? 'Les codes sont-ils réels ? Oui, conformes aux normes internationales. Demandez-vous le mot de passe ou OTP BaridiMob ? Jamais. Existe-t-il un plan gratuit ? Oui.'
                : 'Are generated QR codes real? Yes — fully standards-compliant and scannable. Does QRNova ever ask for BaridiMob passwords or OTPs? Never — only the official transaction reference. Is there a free plan? Yes.'),
    ],
    'privacy' => [
        $isAr ? 'سياسة الخصوصية' : ($isFr ? 'Politique de confidentialité' : 'Privacy Policy'),
        $isAr
            ? 'تقلّص QRNova جمع البيانات الشخصية إلى الحد الأدنى. لا تخزّن تحليلات المسح عناوين IP الخام، بل تقتصر على معرّفات يومية مشفرة وفئة الجهاز والمتصفح ونظام التشغيل ونطاق الإحالة، كما تُشفّر كلمات المرور بآليات قياسية آمنة.'
            : 'QRNova minimizes personal data collection. Scan analytics do not store raw IP addresses — only hashed daily identifiers, device category, browser family, OS family, and referrer domain. Passwords are hashed securely.',
    ],
    'terms' => [
        $isAr ? 'الشروط والأحكام' : ($isFr ? 'Conditions d’utilisation' : 'Terms of Service'),
        $isAr
            ? 'يتحمل المستخدم مسؤولية مشروعية الوجهات والمحتوى المرتبط برموز QR والباركود. لا يتم تفعيل أي اشتراك مدفوع إلا بعد التحقق الإداري المستقل من مرجع الدفع بالدينار الجزائري.'
            : 'Users are responsible for ensuring QR destinations and barcode payloads are lawful. Paid subscriptions are activated only after independent manual verification of DZD payments.',
    ],
    'cookies' => [
        $isAr ? 'سياسة ملفات الارتباط' : ($isFr ? 'Politique des cookies' : 'Cookie Policy'),
        $isAr
            ? 'تستخدم QRNova ملفات تعريف ارتباط جلسة ضرورية فقط (HttpOnly, SameSite=Lax) للمصادقة وحماية CSRF وحفظ اللغة المفضلة، ولا تستخدم أي أدوات تتبع إعلانية خارجية.'
            : 'QRNova uses strictly necessary session cookies (HttpOnly, SameSite=Lax) for authentication, CSRF protection, and language preferences. No third-party advertising trackers are used.',
    ],
    'file-retention' => [
        $isAr ? 'سياسة الملفات والاحتفاظ بالبيانات' : ($isFr ? 'Rétention des fichiers' : 'File Retention Policy'),
        $isAr
            ? 'تعرّف الخطة المجانية سياسة احتفاظ لمدة 15 يوماً (حصة مقترحة 100 ميجابايت) للبيئات المعتمدة لتخزين الملفات. أما رموز QR الخاصة بالملفات فتحوّل بأمان إلى الروابط الخارجية المصرح بها.'
            : 'Free plans define a 15-day retention metadata policy (100 MB proposed quota) for approved storage environments. File-type QR codes redirect safely to authorized external URLs.',
    ],
];
[$heading, $body] = $contentMap[$page] ?? ['QRNova', ''];
?>
<article class="qn-card" style="max-width:860px; margin:0 auto; padding:34px;">
    <h1 class="qn-mt-0" style="font-size:1.75rem;"><?= e($heading) ?></h1>
    <p style="font-size:1.03rem; line-height:1.9;"><?= e($body) ?></p>
    <div class="qn-alert qn-alert--info qn-mt-16 qn-mb-0">
        <p class="qn-alert__body"><?= e($translator->trans('site.legal_honest_note')) ?></p>
    </div>
</article>
