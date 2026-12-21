<?php
/** @var string $type */
/** @var string $title */
/** @var string $message */
$alertType = in_array($type ?? 'info', ['info', 'success', 'warning', 'danger'], true) ? ($type ?? 'info') : 'info';
?>
<div class="qn-alert qn-alert--<?= e($alertType) ?>" role="alert">
    <?php if (!empty($title)): ?>
        <strong class="qn-alert__title"><?= e($title) ?></strong>
    <?php endif; ?>
    <p class="qn-alert__body"><?= e($message ?? '') ?></p>
</div>
