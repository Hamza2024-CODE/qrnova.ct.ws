<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var string $demoText */
/** @var string $qrSvg */
/** @var array<int, array<string, mixed>> $plans */
/** @var array<string, mixed> $health */
use App\Helpers\Icon;
?>
<section class="qn-hero qn-hero--split">
    <div>
        <?= $view->component('badge', ['label' => $translator->trans('site.hero_badge'), 'variant' => 'primary']) ?>
        <h1 class="qn-hero__title"><?= e($translator->trans('site.hero_title')) ?></h1>
        <p class="qn-hero__subtitle"><?= e($translator->trans('site.hero_desc')) ?></p>
        <div class="qn-hero__actions">
            <a href="<?= e($router->route('register')) ?>" class="qn-btn qn-btn--primary qn-btn--lg">
                <?= Icon::svg('plus', 18) ?> <?= e($translator->trans('site.cta_start')) ?>
            </a>
            <a href="<?= e($router->route('pricing')) ?>" class="qn-btn qn-btn--outline qn-btn--lg">
                <?= e($translator->trans('site.cta_pricing')) ?>
            </a>
        </div>
    </div>

    <div class="qn-card" id="live-demo">
        <h2 class="qn-mt-0" style="font-size:1.05rem;"><?= e($translator->trans('site.demo_title')) ?></h2>
        <div class="qn-preview-box" style="min-height:210px; margin-bottom:14px;">
            <?= $qrSvg ?>
        </div>
        <form method="get" action="<?= e($router->route('home')) ?>#live-demo">
            <div class="qn-form-group qn-mb-16">
                <label class="qn-label" for="demo-input"><?= e($translator->trans('site.demo_label')) ?></label>
                <input id="demo-input" class="qn-input" type="text" name="demo" value="<?= e($demoText) ?>" maxlength="180" required>
            </div>
            <button type="submit" class="qn-btn qn-btn--primary qn-btn--block">
                <?= Icon::svg('qr', 16) ?> <?= e($translator->trans('site.demo_btn')) ?>
            </button>
        </form>
    </div>
</section>

<section class="qn-section">
    <h2 class="qn-section__title"><?= e($translator->trans('site.features_title')) ?></h2>
    <div class="qn-grid qn-grid--3">
        <article class="qn-card">
            <div class="qn-stat-icon"><?= Icon::svg('qr', 22) ?></div>
            <h3 class="qn-mt-0">18 QR Code Types</h3>
            <p class="qn-muted qn-mb-0">URL, Wi-Fi, vCard, Email, SMS, Phone, Geo, WhatsApp, Calendar Event, Digital Menu, and external document links encoded with real Reed-Solomon ECC.</p>
        </article>
        <article class="qn-card">
            <div class="qn-stat-icon"><?= Icon::svg('barcode', 22) ?></div>
            <h3 class="qn-mt-0">10 Barcode Formats</h3>
            <p class="qn-muted qn-mb-0">EAN-13, EAN-8, UPC-A, UPC-E, Code 128, Code 39, Code 93, ITF-14, Codabar, and Interleaved 2 of 5 with automatic checksum validation.</p>
        </article>
        <article class="qn-card">
            <div class="qn-stat-icon"><?= Icon::svg('shield', 22) ?></div>
            <h3 class="qn-mt-0">Security &amp; Compliance</h3>
            <p class="qn-muted qn-mb-0">PDO prepared statements, CSRF protection, RBAC permissions, audit logs, and honest InfinityFree hosting compliance (no prohibited file hosting).</p>
        </article>
    </div>
</section>

<section class="qn-section">
    <?= $view->component('alert', [
        'type' => 'warning',
        'title' => $translator->trans('app.storage_notice_title'),
        'message' => $translator->trans('site.legal_honest_note'),
    ]) ?>
</section>
