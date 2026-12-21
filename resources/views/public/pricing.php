<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var array<int, array<string, mixed>> $plans */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';

$labels = [
    'popular' => $isAr ? 'الأكثر طلباً' : ($isFr ? 'Populaire' : 'Most Popular'),
    'starter' => $isAr ? 'للبداية السريعة' : ($isFr ? 'Pour démarrer' : 'Starter'),
    'enterprise' => $isAr ? 'للمؤسسات والفرق' : ($isFr ? 'Équipes & Entreprises' : 'Enterprise'),
    'free_name' => $isAr ? 'المجانية (Free)' : ($isFr ? 'Gratuit (Free)' : 'Free'),
    'pro_name' => $isAr ? 'الاحترافية (Pro)' : ($isFr ? 'Pro' : 'Pro'),
    'biz_name' => $isAr ? 'الأعمال (Business)' : ($isFr ? 'Business' : 'Business'),
    'free_desc' => $isAr
        ? 'مثالية للأفراد والمشاريع الناشئة لإنشاء رموز QR ثابتة وباركود أساسي.'
        : ($isFr ? 'Idéal pour débuter avec des QR Codes statiques et codes-barres essentiels.' : 'Ideal for individuals creating static QR codes and basic barcodes.'),
    'pro_desc' => $isAr
        ? 'الخيار الأفضل للمتاجر والمطاعم والمسوّقين: رموز ديناميكية، تحليلات مسح، وتصدير SVG وPDF.'
        : ($isFr ? 'Parfait pour commerces et marketing : QR dynamiques, statistiques, exports SVG & PDF.' : 'Best for stores and marketers: dynamic QR, analytics, SVG & PDF exports.'),
    'biz_desc' => $isAr
        ? 'للمؤسسات والفرق ذات الحجم الكبير: سعة واسعة، تقارير متقدمة، ودعم API.'
        : ($isFr ? 'Pour organisations à fort volume : quotas étendus, rapports et accès API.' : 'Built for organizations needing high volume, reports, and API access.'),
    'qr_limit' => $isAr ? 'حد رموز QR النشطة' : ($isFr ? 'QR Codes actifs' : 'Active QR limit'),
    'quota' => $isAr ? 'حصة التخزين (سياسة)' : ($isFr ? 'Quota (politique)' : 'Quota policy metadata'),
    'retention' => $isAr ? 'مدة الاحتفاظ' : ($isFr ? 'Rétention' : 'Retention period'),
    'days' => $isAr ? 'يوماً' : ($isFr ? 'jours' : 'days'),
    'dynamic' => $isAr ? 'رموز QR ديناميكية' : ($isFr ? 'QR Codes dynamiques' : 'Dynamic QR codes'),
    'analytics' => $isAr ? 'تحليلات وإحصائيات المسح' : ($isFr ? 'Statistiques de scan' : 'Scan analytics'),
    'exports' => $isAr ? 'تصدير SVG و PDF للطباعة' : ($isFr ? 'Exports SVG & PDF' : 'SVG & PDF exports'),
    'barcode' => $isAr ? '10 معايير باركود عالمية' : ($isFr ? '10 standards codes-barres' : '10 barcode formats'),
    'pdf_qr' => $isAr ? 'تحويل رابط PDF إلى QR' : ($isFr ? 'Lien PDF vers QR' : 'PDF link → QR Studio'),
    'support' => $isAr ? 'دعم فني ذو أولوية' : ($isFr ? 'Support prioritaire' : 'Priority support'),
    'api' => $isAr ? 'الوصول إلى API' : ($isFr ? 'Accès API' : 'API access'),
    'yes' => $isAr ? 'مفعّل' : ($isFr ? 'Inclus' : 'Included'),
    'no' => $isAr ? 'غير مشمول' : ($isFr ? 'Non inclus' : '—'),
    'basic' => $isAr ? 'أساسي (PNG)' : ($isFr ? 'Basique (PNG)' : 'Basic (PNG)'),
    'compare_title' => $isAr ? 'مقارنة شاملة بين الخطط' : ($isFr ? 'Comparaison détaillée des offres' : 'Compare Plans Side by Side'),
    'feature_col' => $isAr ? 'الميزة' : ($isFr ? 'Fonctionnalité' : 'Feature'),
    'bm_title' => $isAr ? 'كيف يتم التفعيل عبر بريدي موب (DZD)؟' : ($isFr ? 'Comment activer via BaridiMob (DZD) ?' : 'How BaridiMob Activation Works (DZD)'),
    'bm_1_t' => $isAr ? '1. اختر الخطة' : ($isFr ? '1. Choisissez le plan' : '1. Choose your plan'),
    'bm_1_d' => $isAr
        ? 'سجّل حسابك ثم اختر الخطة المناسبة (Pro أو Business) من لوحة التحكم للحصول على مرجع الطلب.'
        : ($isFr ? 'Créez un compte puis sélectionnez Pro ou Business dans le tableau de bord.' : 'Sign in and pick Pro or Business from your dashboard billing page.'),
    'bm_2_t' => $isAr ? '2. أرسل مرجع التحويل' : ($isFr ? '2. Soumettez la référence' : '2. Submit transaction reference'),
    'bm_2_d' => $isAr
        ? 'قم بالتحويل عبر بريدي موب وأدخل رقم مرجع المعاملة الرسمي فقط. لا نطلب كلمة مرور أو PIN أو OTP أبداً.'
        : ($isFr ? 'Effectuez le virement BaridiMob et saisissez uniquement la référence officielle. Aucun mot de passe ni OTP.' : 'Complete the BaridiMob transfer externally and submit only the official reference. Never passwords or OTPs.'),
    'bm_3_t' => $isAr ? '3. تفعيل وفاتورة PDF' : ($isFr ? '3. Activation & facture PDF' : '3. Activation & PDF Invoice'),
    'bm_3_d' => $isAr
        ? 'بعد التحقق الإداري، يتم تفعيل خطتك وإصدار فاتورة PDF مرقّمة تلقائياً وإرسال إشعار داخل الحساب.'
        : ($isFr ? 'Après vérification, votre plan est activé avec une facture PDF numérotée.' : 'After admin verification, your plan activates with a sequential branded PDF invoice.'),
];

$formatQuota = static function (int $bytes) use ($isAr): string {
    $mb = $bytes / 1048576;
    if ($mb >= 1024) {
        $gb = round($mb / 1024, 1);
        return $gb . ($isAr ? ' جيجابايت' : ' GB');
    }
    return round($mb) . ($isAr ? ' ميجابايت' : ' MB');
};

$displayName = static function (array $plan) use ($labels): string {
    $slug = (string) ($plan['slug'] ?? '');
    if ($slug === 'free') {
        return $labels['free_name'];
    }
    if ($slug === 'pro') {
        return $labels['pro_name'];
    }
    if ($slug === 'business') {
        return $labels['biz_name'];
    }
    return (string) ($plan['name'] ?? 'Plan');
};

$displayDesc = static function (array $plan) use ($labels): string {
    $slug = (string) ($plan['slug'] ?? '');
    if ($slug === 'free') {
        return $labels['free_desc'];
    }
    if ($slug === 'pro') {
        return $labels['pro_desc'];
    }
    if ($slug === 'business') {
        return $labels['biz_desc'];
    }
    return (string) ($plan['description'] ?? '');
};
?>
<section class="qn-section qn-mt-0">
    <div class="qn-section__center">
        <span class="qn-badge qn-badge--primary"><?= Icon::svg('credit-card', 14) ?> <?= $isAr ? 'خطط شفافة بالدينار الجزائري' : ($isFr ? 'Tarification transparente DZD' : 'Transparent DZD Pricing') ?></span>
        <h1 class="qn-section__title" style="margin-top:12px;"><?= e($translator->trans('site.pricing_title')) ?></h1>
        <p class="qn-section__subtitle"><?= e($translator->trans('site.pricing_subtitle')) ?></p>
    </div>

    <div class="qn-grid qn-grid--3 qn-mt-16">
        <?php foreach ($plans as $plan): ?>
            <?php
            $slug = (string) ($plan['slug'] ?? '');
            $isPro = $slug === 'pro';
            $isBiz = $slug === 'business';
            $badgeText = $isPro ? $labels['popular'] : ($isBiz ? $labels['enterprise'] : $labels['starter']);
            $badgeClass = $isPro ? 'qn-badge--teal' : ($isBiz ? 'qn-badge--gold' : 'qn-badge--muted');
            $retentionDays = (int) ($plan['retention_days'] ?? 15);
            ?>
            <article class="qn-card <?= $isPro ? 'qn-card--featured' : '' ?>" style="display:flex; flex-direction:column;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                    <h2 class="qn-mt-0 qn-mb-0" style="font-size:1.3rem;"><?= e($displayName($plan)) ?></h2>
                    <span class="qn-badge <?= $badgeClass ?>"><?= e($badgeText) ?></span>
                </div>

                <div class="qn-price">
                    <?php if ((float) ($plan['price'] ?? 0) <= 0): ?>
                        <?= e($translator->trans('site.free_label')) ?>
                    <?php else: ?>
                        <?= number_format((float) $plan['price'], 0) ?> <?= e($translator->trans('site.currency')) ?>
                        <small class="qn-muted" style="font-size:0.86rem; font-weight:600;">/ <?= e($translator->trans('site.per_month')) ?></small>
                    <?php endif; ?>
                </div>

                <p class="qn-muted" style="font-size:0.93rem; min-height:46px;"><?= e($displayDesc($plan)) ?></p>

                <ul class="qn-feature-list" style="flex:1;">
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['qr_limit']) ?>: <strong><?= number_format((int) ($plan['active_qr_limit'] ?? 10)) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['pdf_qr']) ?>: <strong><?= e($labels['yes']) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['barcode']) ?>: <strong><?= e($labels['yes']) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['quota']) ?>: <strong><?= e($formatQuota((int) ($plan['storage_limit_bytes'] ?? 104857600))) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['retention']) ?>: <strong><?= $retentionDays ?> <?= e($labels['days']) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['dynamic']) ?>: <strong><?= !empty($plan['dynamic_qr_enabled']) ? e($labels['yes']) : e($labels['no']) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['analytics']) ?>: <strong><?= !empty($plan['analytics_enabled']) ? e($labels['yes']) : e($labels['no']) ?></strong></span></li>
                    <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['exports']) ?>: <strong><?= !empty($plan['svg_pdf_export_enabled']) ? e($labels['yes']) : e($labels['basic']) ?></strong></span></li>
                    <?php if (!empty($plan['priority_support'])): ?>
                        <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['support']) ?>: <strong><?= e($labels['yes']) ?></strong></span></li>
                    <?php endif; ?>
                    <?php if (!empty($plan['api_access_enabled'])): ?>
                        <li><?= Icon::svg('check', 16) ?> <span><?= e($labels['api']) ?>: <strong><?= e($labels['yes']) ?></strong></span></li>
                    <?php endif; ?>
                </ul>

                <a href="<?= e($router->route('register')) ?>" class="qn-btn <?= $isPro ? 'qn-btn--teal' : ($isBiz ? 'qn-btn--primary' : 'qn-btn--outline') ?> qn-btn--block qn-mt-16">
                    <?= e($translator->trans('site.choose_plan')) ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- Side-by-Side Comparison Matrix -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($labels['compare_title']) ?></h2>
    </div>
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead>
                <tr>
                    <th><?= e($labels['feature_col']) ?></th>
                    <?php foreach ($plans as $plan): ?>
                        <th><?= e($displayName($plan)) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?= e($labels['qr_limit']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= number_format((int) ($plan['active_qr_limit'] ?? 10)) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['dynamic']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= !empty($plan['dynamic_qr_enabled']) ? e($labels['yes']) : e($labels['no']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['analytics']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= !empty($plan['analytics_enabled']) ? e($labels['yes']) : e($labels['no']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['exports']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= !empty($plan['svg_pdf_export_enabled']) ? e($labels['yes']) : e($labels['basic']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['pdf_qr']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= e($labels['yes']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['barcode']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= e($labels['yes']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['quota']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= e($formatQuota((int) ($plan['storage_limit_bytes'] ?? 104857600))) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['retention']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= (int) ($plan['retention_days'] ?? 15) ?> <?= e($labels['days']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['support']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= !empty($plan['priority_support']) ? e($labels['yes']) : e($labels['no']) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td><strong><?= e($labels['api']) ?></strong></td>
                    <?php foreach ($plans as $plan): ?>
                        <td><?= !empty($plan['api_access_enabled']) ? e($labels['yes']) : e($labels['no']) ?></td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- BaridiMob Workflow -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($labels['bm_title']) ?></h2>
    </div>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card">
            <span class="qn-step-num">1</span>
            <h3 class="qn-mt-0"><?= e($labels['bm_1_t']) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($labels['bm_1_d']) ?></p>
        </article>
        <article class="qn-card">
            <span class="qn-step-num">2</span>
            <h3 class="qn-mt-0"><?= e($labels['bm_2_t']) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($labels['bm_2_d']) ?></p>
        </article>
        <article class="qn-card">
            <span class="qn-step-num">3</span>
            <h3 class="qn-mt-0"><?= e($labels['bm_3_t']) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($labels['bm_3_d']) ?></p>
        </article>
    </div>

    <div class="qn-alert qn-alert--info qn-mt-16 qn-mb-0">
        <p class="qn-alert__body"><?= e($translator->trans('site.legal_honest_note')) ?></p>
    </div>
</section>
