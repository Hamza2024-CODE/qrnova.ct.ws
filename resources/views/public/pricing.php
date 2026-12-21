<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var array<int, array<string, mixed>> $plans */
use App\Helpers\Icon;
?>
<section class="qn-section qn-mt-0">
    <h1><?= e($translator->trans('site.pricing_title')) ?></h1>
    <p class="qn-muted"><?= e($translator->trans('site.pricing_subtitle')) ?></p>

    <div class="qn-grid qn-grid--3 qn-mt-16">
        <?php foreach ($plans as $plan): ?>
            <?php $isPro = ((string) $plan['slug']) === 'pro'; ?>
            <article class="qn-card <?= $isPro ? 'qn-card--featured' : '' ?>">
                <h3><?= e((string) $plan['name']) ?></h3>
                <div class="qn-price">
                    <?php if ((float) $plan['price'] <= 0): ?>
                        <?= e($translator->trans('site.free_label')) ?>
                    <?php else: ?>
                        <?= number_format((float) $plan['price'], 0) ?> <?= e($translator->trans('site.currency')) ?>
                        <small class="qn-muted" style="font-size:0.85rem; font-weight:500;">/ <?= e($translator->trans('site.per_month')) ?></small>
                    <?php endif; ?>
                </div>
                <p class="qn-muted"><?= e((string) ($plan['description'] ?? '')) ?></p>
                <ul class="qn-feature-list">
                    <li><?= Icon::svg('check', 16) ?> Active QR limit: <strong><?= (int) $plan['active_qr_limit'] ?></strong></li>
                    <li><?= Icon::svg('check', 16) ?> Quota policy metadata: <strong><?= round(((int) $plan['storage_limit_bytes']) / 1048576) ?> MB</strong></li>
                    <li><?= Icon::svg('check', 16) ?> Dynamic QR: <strong><?= !empty($plan['dynamic_qr_enabled']) ? 'Yes' : 'No' ?></strong></li>
                    <li><?= Icon::svg('check', 16) ?> Scan Analytics: <strong><?= !empty($plan['analytics_enabled']) ? 'Yes' : 'No' ?></strong></li>
                    <li><?= Icon::svg('check', 16) ?> SVG &amp; PDF Exports: <strong><?= !empty($plan['svg_pdf_export_enabled']) ? 'Yes' : 'Basic' ?></strong></li>
                </ul>
                <a href="<?= e($router->route('register')) ?>" class="qn-btn <?= $isPro ? 'qn-btn--primary' : 'qn-btn--outline' ?> qn-btn--block">
                    <?= e($translator->trans('site.choose_plan')) ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
