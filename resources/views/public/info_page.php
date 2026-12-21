<?php
/** @var string $page */
/** @var \App\Core\Translator $translator */
$isAr = $translator->locale() === 'ar';
$isFr = $translator->locale() === 'fr';
$contentMap = [
    'features' => [
        $isAr ? 'مزايا منصة QRNova' : ($isFr ? 'Fonctionnalités QRNova' : 'Platform Features'),
        $isAr
            ? 'توفر QRNova توليداً فورياً وحقيقياً لـ 18 نوعاً من رموز QR و10 معايير باركود عالمية، مع تصدير SVG وPNG وPDF عالي الدقة، ورموز ديناميكية قابلة للتحديث مع إحصائيات مسح مفصّلة، واشتراكات مرنة بالدينار الجزائري عبر بريدي موب.'
            : 'QRNova delivers genuine QR Code generation (18 types), 10 standards-compliant 1D Barcode formats, crisp SVG/PNG/PDF exports, editable dynamic QR codes with scan analytics, and transparent BaridiMob DZD plans.',
    ],
    'how-it-works' => [
        $isAr ? 'كيف تعمل المنصة' : ($isFr ? 'Comment ça marche' : 'How QRNova Works'),
        $isAr
            ? '1) أنشئ حسابك مجاناً في ثوانٍ. 2) اختر نوع رمز QR أو الباركود وخصّص الألوان والنمط والإطار. 3) حمّل الرمز بصيغة جاهزة للطباعة أو شاركه مباشرةً. 4) عند الحاجة، رقّ خطتك عبر مرجع التحويل الرسمي لبريدي موب.'
            : '1. Create your account. 2. Open QR Studio or Barcode Studio to generate real scannable codes. 3. Download SVG, PNG, or PDF. 4. Optional: upgrade to Pro or Business via verified manual BaridiMob DZD reference.',
    ],
    'about' => [
        $isAr ? 'عن منصة QRNova' : ($isFr ? 'À propos de QRNova' : 'About QRNova'),
        $isAr
            ? 'منصة SaaS جزائرية حديثة صُممت للأفراد والمتاجر والمؤسسات لإنشاء وإدارة الهويات البصرية الرقمية عبر رموز QR والباركود بواجهة سريعة تدعم العربية والفرنسية والإنجليزية والوضع الداكن.'
            : 'QRNova is a modern Algerian SaaS platform engineered for individuals, stores, and enterprises to create and manage scannable QR codes and barcodes in Arabic, French, and English.',
    ],
    'faq' => [
        $isAr ? 'الأسئلة الشائعة' : ($isFr ? 'Questions fréquentes' : 'Frequently Asked Questions'),
        $isAr
            ? 'هل الرموز المولَّدة حقيقية وقابلة للمسح؟ نعم، كل رمز يتم ترميزه وفق المعايير القياسية العالمية. هل تطلب QRNova كلمة مرور بريدي موب أو OTP؟ أبداً، يُستخدم مرجع المعاملة الرسمي فقط. هل يمكن تجربة المنصة مجاناً؟ نعم، الخطة المجانية متاحة دون بطاقة بنكية.'
            : 'Are generated QR codes real? Yes — fully standards-compliant and scannable. Does QRNova ever ask for BaridiMob passwords or OTPs? Never — only the official transaction reference. Is there a free plan? Yes.',
    ],
    'privacy' => [
        $isAr ? 'سياسة الخصوصية' : ($isFr ? 'Politique de confidentialité' : 'Privacy Policy'),
        'QRNova minimizes personal data collection. Scan analytics do not store raw IP addresses — only hashed daily identifiers, device category, browser family, OS family, and referrer domain. Passwords are hashed securely.',
    ],
    'terms' => [
        $isAr ? 'الشروط والأحكام' : ($isFr ? 'Conditions d’utilisation' : 'Terms of Service'),
        'Users are responsible for ensuring QR destinations and barcode payloads are lawful. Paid subscriptions are activated only after independent manual verification of DZD payments.',
    ],
    'cookies' => [
        $isAr ? 'سياسة ملفات الارتباط' : ($isFr ? 'Politique des cookies' : 'Cookie Policy'),
        'QRNova uses strictly necessary session cookies (HttpOnly, SameSite=Lax) for authentication, CSRF protection, and language preferences. No third-party advertising trackers are used.',
    ],
    'file-retention' => [
        $isAr ? 'سياسة الملفات والاحتفاظ بالبيانات' : ($isFr ? 'Rétention des fichiers' : 'File Retention Policy'),
        'Free plans define a 15-day retention metadata policy (100 MB proposed quota) for approved storage environments. File-type QR codes redirect safely to authorized external URLs.',
    ],
];
[$heading, $body] = $contentMap[$page] ?? ['QRNova', ''];
?>
<article class="qn-card" style="max-width:840px; margin:0 auto; padding:32px;">
    <h1 class="qn-mt-0" style="font-size:1.75rem;"><?= e($heading) ?></h1>
    <p style="font-size:1.02rem; line-height:1.8;"><?= e($body) ?></p>
    <div class="qn-alert qn-alert--info qn-mt-16 qn-mb-0">
        <p class="qn-alert__body"><?= e($translator->trans('site.legal_honest_note')) ?></p>
    </div>
</article>
