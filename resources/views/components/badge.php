<?php
/** @var string $label */
/** @var string $variant */
$badgeVariant = in_array($variant ?? 'primary', ['primary', 'success', 'warning', 'danger', 'muted'], true) ? ($variant ?? 'primary') : 'primary';
?>
<span class="qn-badge qn-badge--<?= e($badgeVariant) ?>"><?= e($label ?? '') ?></span>
