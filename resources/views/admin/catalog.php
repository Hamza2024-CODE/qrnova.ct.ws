<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var array<int, array<string, mixed>> $qrCodes */
/** @var array<int, array<string, mixed>> $barcodes */
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
?>
<h1 class="qn-mt-0"><?= $isAr ? 'سجل رموز QR والباركود العام' : ($isFr ? 'Catalogue global QR & Codes-barres' : 'Global QR & Barcode Catalog') ?></h1>
<div class="qn-grid qn-grid--2">
    <section class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th><?= $isAr ? 'عنوان QR' : 'QR Title' ?></th><th><?= $isAr ? 'المالك' : 'Owner' ?></th><th><?= $isAr ? 'النوع' : 'Type' ?></th><th><?= $isAr ? 'المسح' : 'Scans' ?></th><th><?= $isAr ? 'الحالة' : 'Status' ?></th></tr></thead>
            <tbody>
            <?php if (empty($qrCodes)): ?><tr><td colspan="5" class="qn-empty"><?= $isAr ? 'لا توجد رموز QR بعد.' : 'No QR codes yet.' ?></td></tr>
            <?php else: foreach ($qrCodes as $q): ?>
                <tr>
                    <td><strong><?= e((string) $q['title']) ?></strong></td>
                    <td dir="ltr"><?= e((string) $q['owner_email']) ?></td>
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
            <thead><tr><th><?= $isAr ? 'الباركود' : 'Barcode' ?></th><th><?= $isAr ? 'المالك' : 'Owner' ?></th><th><?= $isAr ? 'المعيار' : 'Format' ?></th><th><?= $isAr ? 'القيمة' : 'Payload' ?></th></tr></thead>
            <tbody>
            <?php if (empty($barcodes)): ?><tr><td colspan="4" class="qn-empty"><?= $isAr ? 'لا توجد سجلات باركود بعد.' : 'No barcodes yet.' ?></td></tr>
            <?php else: foreach ($barcodes as $b): ?>
                <tr>
                    <td><strong><?= e((string) $b['title']) ?></strong></td>
                    <td dir="ltr"><?= e((string) $b['owner_email']) ?></td>
                    <td><?= e((string) $b['format']) ?></td>
                    <td><code dir="ltr"><?= e((string) $b['payload']) ?></code></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </section>
</div>
