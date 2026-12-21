<?php
/** @var \App\Core\View $view */
/** @var array<int, array<string, mixed>> $qrCodes */
/** @var array<int, array<string, mixed>> $barcodes */
?>
<h1 class="qn-mt-0">Global QR &amp; Barcode Catalog</h1>
<div class="qn-grid qn-grid--2">
    <section class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>QR Title</th><th>Owner</th><th>Type</th><th>Scans</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($qrCodes)): ?><tr><td colspan="5" class="qn-empty">No QR codes yet.</td></tr>
            <?php else: foreach ($qrCodes as $q): ?>
                <tr>
                    <td><strong><?= e((string) $q['title']) ?></strong></td>
                    <td><?= e((string) $q['owner_email']) ?></td>
                    <td><?= e(strtoupper((string) $q['type'])) ?></td>
                    <td><?= (int) $q['scan_count'] ?></td>
                    <td><?= $view->component('badge', ['label' => (string) $q['status'], 'variant' => $q['status'] === 'active' ? 'success' : 'warning']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </section>

    <section class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>Barcode</th><th>Owner</th><th>Format</th><th>Payload</th></tr></thead>
            <tbody>
            <?php if (empty($barcodes)): ?><tr><td colspan="4" class="qn-empty">No barcodes yet.</td></tr>
            <?php else: foreach ($barcodes as $b): ?>
                <tr>
                    <td><strong><?= e((string) $b['title']) ?></strong></td>
                    <td><?= e((string) $b['owner_email']) ?></td>
                    <td><?= e((string) $b['format']) ?></td>
                    <td><code><?= e((string) $b['payload']) ?></code></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </section>
</div>
