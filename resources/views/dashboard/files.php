<?php
/** @var \App\Core\View $view */
/** @var array<int, array<string, mixed>> $files */
/** @var array<string, mixed>|null $quota */
/** @var array<string, mixed> $capabilities */
?>
<h1 class="qn-mt-0">My Files (Metadata Architecture)</h1>
<?= $view->component('alert', [
    'type' => 'warning',
    'title' => 'InfinityFree Storage Policy Enforced',
    'message' => (string) ($capabilities['reason'] ?? 'User file uploads and public distribution are disabled on InfinityFree.'),
]) ?>

<div class="qn-grid qn-grid--3 qn-mb-16">
    <div class="qn-card"><span class="qn-card__label">Active Driver</span><strong class="qn-card__value" style="font-size:1.1rem;"><?= e((string) ($capabilities['driver'] ?? 'infinityfree_disabled')) ?></strong></div>
    <div class="qn-card"><span class="qn-card__label">Allocated Quota Policy</span><strong class="qn-card__value"><?= round(((int) ($quota['allocated_bytes'] ?? 104857600)) / 1048576) ?> MB</strong></div>
    <div class="qn-card"><span class="qn-card__label">User Uploads</span><strong class="qn-card__value"><?= !empty($capabilities['effective_user_uploads']) ? 'Enabled' : 'Disabled' ?></strong></div>
</div>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th>Filename</th><th>MIME</th><th>Size</th><th>Provider</th><th>Status</th><th>Expires</th></tr></thead>
        <tbody>
        <?php if (empty($files)): ?>
            <tr><td colspan="6" class="qn-empty">No file metadata records. External permitted URLs can still be encoded directly in QR Studio.</td></tr>
        <?php else: ?>
            <?php foreach ($files as $f): ?>
                <tr>
                    <td><?= e((string) $f['original_filename']) ?></td>
                    <td><?= e((string) $f['mime_type']) ?></td>
                    <td><?= number_format((int) $f['size_bytes']) ?> B</td>
                    <td><?= e((string) $f['provider_code']) ?></td>
                    <td><?= $view->component('badge', ['label' => (string) $f['status'], 'variant' => 'muted']) ?></td>
                    <td><?= e((string) ($f['expires_at'] ?? '-')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
