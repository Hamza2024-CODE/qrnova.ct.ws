<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var string $demoText */
/** @var string $qrSvg */
/** @var array<int, array<string, mixed>> $plans */
use App\Helpers\Icon;
?>
<section class="qn-hero qn-hero--split">
    <div>
        <?= $view->component('badge', ['label' => $translator->trans('site.hero_badge'), 'variant' => 'primary']) ?>
        <h1 class="qn-hero__title"><?= e($translator->trans('site.hero_title')) ?></h1>
        <p class="qn-hero__subtitle"><?= e($translator->trans('site.hero_desc')) ?></p>
        <div class="qn-hero__actions">
            <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--lg">
                <?= Icon::svg('sparkles', 18) ?> <?= e($translator->trans('site.cta_start')) ?>
            </a>
            <a href="<?= e($router->route('pricing')) ?>" class="qn-btn qn-btn--outline qn-btn--lg">
                <?= e($translator->trans('site.cta_pricing')) ?>
            </a>
            <a href="<?= e($router->route('download')) ?>" class="qn-btn qn-btn--teal qn-btn--lg">
                <?= Icon::svg('download', 18) ?> <?= e($translator->trans('site.nav_download')) ?>
            </a>
        </div>
    </div>

    <div class="qn-card" id="live-demo" style="background:var(--qn-surface-strong);">
        <h2 class="qn-mt-0" style="font-size:1.05rem; margin-bottom:12px;"><?= e($translator->trans('site.demo_title')) ?></h2>
        <div class="qn-preview-box" style="min-height:215px; margin-bottom:14px;">
            <?= $qrSvg ?>
        </div>
        <form method="get" action="<?= e($router->route('home')) ?>#live-demo">
            <div class="qn-form-group qn-mb-16">
                <label class="qn-label" for="demo-input"><?= e($translator->trans('site.demo_label')) ?></label>
                <input id="demo-input" class="qn-input" type="text" name="demo" value="<?= e($demoText) ?>" placeholder="<?= e($translator->trans('site.demo_placeholder')) ?>" maxlength="180" required>
            </div>
            <button type="submit" class="qn-btn qn-btn--primary qn-btn--block">
                <?= Icon::svg('qr', 17) ?> <?= e($translator->trans('site.demo_btn')) ?>
            </button>
        </form>
    </div>
</section>

<!-- Featured PDF to QR Drag & Drop Showcase -->
<section class="qn-section">
    <div class="qn-card qn-card--featured">
        <div class="qn-hero--split" style="gap:28px;">
            <div>
                <span class="qn-badge qn-badge--teal"><?= Icon::svg('file', 14) ?> <?= $translator->locale() === 'ar' ? 'الميزة الأهم في QRNova' : 'Signature Feature' ?></span>
                <h2 class="qn-section__title" style="margin-top:12px;">
                    <?= $translator->locale() === 'ar'
                        ? 'حوّل أي ملف PDF إلى رمز QR Code'
                        : ($translator->locale() === 'fr' ? 'Convertissez tout fichier PDF en QR Code' : 'Convert Any PDF File Into a QR Code') ?>
                </h2>
                <p class="qn-muted" style="font-size:1rem;">
                    <?= $translator->locale() === 'ar'
                        ? 'ارفع كتالوجاتك، قوائم الطعام، الكتب، أو الفواتير، واحصل فوراً على رمز QR جاهز للطباعة والمشاركة مع عملائك عبر الهواتف الذكية.'
                        : ($translator->locale() === 'fr'
                            ? 'Déposez vos catalogues, menus, livres ou factures et obtenez immédiatement un QR Code prêt à imprimer.'
                            : 'Turn catalogs, menus, books, or invoices into an instant print-ready QR code for smartphones.') ?>
                </p>
                <a href="<?= e($router->route('dashboard.pdf_qr')) ?>" class="qn-btn qn-btn--teal qn-mt-16">
                    <?= Icon::svg('qr', 17) ?> <?= $translator->locale() === 'ar' ? 'ابدأ تحويل PDF الآن' : 'Open PDF → QR Studio' ?>
                </a>
            </div>
            <a href="<?= e($router->route('dashboard.pdf_qr')) ?>" class="qn-dropzone" style="text-decoration:none;">
                <span class="qn-dropzone__icon"><?= Icon::svg('file', 34) ?></span>
                <strong class="qn-dropzone__title">
                    <?= $translator->locale() === 'ar' ? 'اسحب وأفلت ملف الـ PDF هنا' : ($translator->locale() === 'fr' ? 'Glissez-déposez votre PDF ici' : 'Drag and drop your PDF file here') ?>
                </strong>
                <span class="qn-dropzone__sub">
                    <?= $translator->locale() === 'ar' ? 'أو تصفح من جهازك (الحد الأقصى: 50 ميجابايت)' : ($translator->locale() === 'fr' ? 'ou parcourez votre appareil (max : 50 Mo)' : 'or browse from your device (max: 50 MB)') ?>
                </span>
            </a>
        </div>
    </div>
</section>

<!-- Pastel Glass Use-Case Categories -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($translator->trans('site.types_title')) ?></h2>
        <p class="qn-section__subtitle"><?= e($translator->trans('site.types_subtitle')) ?></p>
    </div>
    <div class="qn-grid qn-grid--4">
        <article class="qn-cat-tile qn-cat-tile--blue">
            <div class="qn-stat-icon" style="margin-bottom:4px;"><?= Icon::svg('briefcase', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0" style="font-size:1.05rem;"><?= e($translator->trans('site.cat_business')) ?></h3>
            <p class="qn-muted qn-mb-0" style="font-size:0.88rem;"><?= e($translator->trans('site.cat_business_sub')) ?></p>
        </article>
        <article class="qn-cat-tile qn-cat-tile--teal">
            <div class="qn-stat-icon qn-stat-icon--teal" style="margin-bottom:4px;"><?= Icon::svg('coffee', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0" style="font-size:1.05rem;"><?= e($translator->trans('site.cat_food')) ?></h3>
            <p class="qn-muted qn-mb-0" style="font-size:0.88rem;"><?= e($translator->trans('site.cat_food_sub')) ?></p>
        </article>
        <article class="qn-cat-tile qn-cat-tile--violet">
            <div class="qn-stat-icon qn-stat-icon--violet" style="margin-bottom:4px;"><?= Icon::svg('bag', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0" style="font-size:1.05rem;"><?= e($translator->trans('site.cat_retail')) ?></h3>
            <p class="qn-muted qn-mb-0" style="font-size:0.88rem;"><?= e($translator->trans('site.cat_retail_sub')) ?></p>
        </article>
        <article class="qn-cat-tile qn-cat-tile--sky">
            <div class="qn-stat-icon" style="margin-bottom:4px;"><?= Icon::svg('globe', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0" style="font-size:1.05rem;"><?= e($translator->trans('site.cat_social')) ?></h3>
            <p class="qn-muted qn-mb-0" style="font-size:0.88rem;"><?= e($translator->trans('site.cat_social_sub')) ?></p>
        </article>
    </div>
</section>

<!-- 6 Core Features -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($translator->trans('site.features_title')) ?></h2>
        <p class="qn-section__subtitle"><?= e($translator->trans('site.features_subtitle')) ?></p>
    </div>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('qr', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_1_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_1_desc')) ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('barcode', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_2_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_2_desc')) ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('chart', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_3_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_3_desc')) ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('download', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_4_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_4_desc')) ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('globe', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_5_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_5_desc')) ?></p>
        </article>
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('credit-card', 22) ?></div>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.feat_6_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.feat_6_desc')) ?></p>
        </article>
    </div>
</section>

<!-- 3 Steps -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($translator->trans('site.steps_title')) ?></h2>
    </div>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card">
            <span class="qn-step-num">1</span>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.step_1_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.step_1_desc')) ?></p>
        </article>
        <article class="qn-card">
            <span class="qn-step-num">2</span>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.step_2_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.step_2_desc')) ?></p>
        </article>
        <article class="qn-card">
            <span class="qn-step-num">3</span>
            <h3 class="qn-mt-0"><?= e($translator->trans('site.step_3_title')) ?></h3>
            <p class="qn-muted qn-mb-0"><?= e($translator->trans('site.step_3_desc')) ?></p>
        </article>
    </div>
</section>

<!-- Subscription Plans Preview -->
<?php if (!empty($plans)): ?>
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= e($translator->trans('site.pricing_title')) ?></h2>
        <p class="qn-section__subtitle"><?= e($translator->trans('site.pricing_subtitle')) ?></p>
    </div>
    <div class="qn-grid qn-grid--3">
        <?php foreach ($plans as $plan): ?>
            <?php
            $slug = (string) ($plan['slug'] ?? '');
            $isPro = $slug === 'pro';
            $isAr = $translator->locale() === 'ar';
            $isFr = $translator->locale() === 'fr';
            $planTitle = $slug === 'free'
                ? ($isAr ? 'المجانية (Free)' : ($isFr ? 'Gratuit' : 'Free'))
                : ($slug === 'pro' ? 'Pro' : ($slug === 'business' ? 'Business' : (string) ($plan['name'] ?? 'Plan')));
            ?>
            <article class="qn-card <?= $isPro ? 'qn-card--featured' : '' ?>" style="display:flex; flex-direction:column;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                    <h3 class="qn-mt-0 qn-mb-0"><?= e($planTitle) ?></h3>
                    <?php if ($isPro): ?>
                        <span class="qn-badge qn-badge--teal"><?= $isAr ? 'الأكثر طلباً' : ($isFr ? 'Populaire' : 'Popular') ?></span>
                    <?php endif; ?>
                </div>
                <div class="qn-price">
                    <?php if ((float) ($plan['price'] ?? 0) <= 0): ?>
                        <?= e($translator->trans('site.free_label')) ?>
                    <?php else: ?>
                        <?= number_format((float) $plan['price'], 0) ?> <?= e($translator->trans('site.currency')) ?>
                        <small class="qn-muted" style="font-size:0.84rem; font-weight:600;">/ <?= e($translator->trans('site.per_month')) ?></small>
                    <?php endif; ?>
                </div>
                <ul class="qn-feature-list" style="flex:1;">
                    <li><?= Icon::svg('check', 15) ?> <strong><?= number_format((int) ($plan['active_qr_limit'] ?? 10)) ?></strong> <?= $isAr ? 'رمز QR نشط' : ($isFr ? 'QR actifs' : 'active QR codes') ?></li>
                    <li><?= Icon::svg('check', 15) ?> <?= !empty($plan['dynamic_qr_enabled']) ? ($isAr ? 'رموز ديناميكية وإحصائيات' : ($isFr ? 'QR dynamiques & stats' : 'Dynamic QR & analytics')) : ($isAr ? 'رموز ثابتة وباركود أساسي' : ($isFr ? 'QR statiques & codes-barres' : 'Static QR & basic barcodes')) ?></li>
                    <li><?= Icon::svg('check', 15) ?> <?= !empty($plan['svg_pdf_export_enabled']) ? ($isAr ? 'تصدير SVG و PNG و PDF' : ($isFr ? 'Exports SVG, PNG & PDF' : 'SVG, PNG & PDF exports')) : ($isAr ? 'تصدير PNG أساسي' : ($isFr ? 'Export PNG' : 'PNG export')) ?></li>
                </ul>
                <a href="<?= e($router->route('pricing')) ?>" class="qn-btn <?= $isPro ? 'qn-btn--teal' : 'qn-btn--outline' ?> qn-btn--block qn-mt-16">
                    <?= e($translator->trans('site.choose_plan')) ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Developer Spotlight -->
<section class="qn-section">
    <div class="qn-card qn-card--featured" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:20px;">
        <div style="display:flex; align-items:center; gap:16px; max-width:680px;">
            <div class="qn-dev-avatar" style="width:62px; height:62px; margin:0; border-radius:20px; font-size:1.25rem; flex-shrink:0;">HB</div>
            <div>
                <span class="qn-badge qn-badge--teal"><?= e($translator->trans('site.dev_nav_card_title')) ?></span>
                <h3 class="qn-mb-0" style="margin-top:8px;">Hamza Boubakar Seddik — MFEP Algeria</h3>
                <p class="qn-muted qn-mb-0" style="font-size:0.92rem;"><?= e($translator->trans('site.dev_nav_card_desc')) ?></p>
            </div>
        </div>
        <a href="<?= e($router->route('developer')) ?>" class="qn-btn qn-btn--teal">
            <?= Icon::svg('code', 17) ?> <?= e($translator->trans('site.dev_nav_card_btn')) ?>
        </a>
    </div>
</section>

<!-- CTA Band -->
<section class="qn-section">
    <div class="qn-cta-band">
        <h2 class="qn-mt-0" style="font-size:clamp(1.4rem, 2.6vw, 2rem); font-weight:900;"><?= e($translator->trans('site.cta_banner_title')) ?></h2>
        <p><?= e($translator->trans('site.cta_banner_desc')) ?></p>
        <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--lg" style="background:#FFFFFF; color:#1455A0 !important;">
            <?= Icon::svg('sparkles', 18) ?> <?= e($translator->trans('site.cta_start')) ?>
        </a>
    </div>
</section>
