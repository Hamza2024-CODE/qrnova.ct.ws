<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var int $status */
/** @var string $message */
/** @var string|null $debugDetail */
/** @var string|null $debugTrace */
?>
<section class="qn-card qn-error-card">
    <span class="qn-error-code"><?= (int) ($status ?? 500) ?></span>
    <h1 class="qn-hero__title"><?= e($message ?? $translator->trans('app.server_error')) ?></h1>
    <?php if (!empty($debugDetail)): ?>
        <div class="qn-debug-box">
            <strong>Debug Detail:</strong>
            <p><?= e($debugDetail) ?></p>
            <?php if (!empty($debugTrace)): ?>
                <pre><?= e($debugTrace) ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="qn-hero__actions">
        <a href="<?= e($router->route('home')) ?>" class="qn-btn qn-btn--primary">
            <?= e($translator->trans('app.back_home')) ?>
        </a>
    </div>
</section>
