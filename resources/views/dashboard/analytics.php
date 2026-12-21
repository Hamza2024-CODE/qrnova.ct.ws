<?php
/** @var \App\Core\Translator $translator */
/** @var int $totalScans */
/** @var array<int, array<string, mixed>> $topQr */
/** @var array<int, array<string, mixed>> $byDevice */
/** @var array<int, array<string, mixed>> $byBrowser */
/** @var array<int, array<string, mixed>> $byOs */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'إحصائيات مسح رموز QR' : ($isFr ? 'Statistiques de scan QR' : 'QR Scan Analytics'),
    'total' => $isAr ? 'إجمالي عمليات المسح المسجّلة (تحفظ الخصوصية — دون تخزين IP خام)' : ($isFr ? 'Total des scans mesurés (sans IP brute)' : 'Total Measured Scan Events (privacy-minimized — no raw IP stored)'),
    'dev' => $isAr ? 'الأجهزة' : ($isFr ? 'Appareils' : 'Devices'),
    'brw' => $isAr ? 'المتصفحات' : ($isFr ? 'Navigateurs' : 'Browsers'),
    'os' => $isAr ? 'أنظمة التشغيل' : ($isFr ? 'Systèmes d’exploitation' : 'Operating Systems'),
    'empty_cat' => $isAr ? 'لا توجد بيانات مسح مسجّلة بعد.' : ($isFr ? 'Aucun scan enregistré.' : 'No scan events recorded yet.'),
    'c_t' => $isAr ? 'أعلى رموز QR أداءً' : ($isFr ? 'Top QR Codes' : 'Top QR Title'),
    'c_ty' => $isAr ? 'النوع' : ($isFr ? 'Type' : 'Type'),
    'c_m' => $isAr ? 'النمط' : ($isFr ? 'Mode' : 'Mode'),
    'c_s' => $isAr ? 'المسح' : ($isFr ? 'Scans' : 'Scans'),
    'c_st' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'empty_qr' => $isAr ? 'لا توجد رموز QR بعد.' : ($isFr ? 'Aucun QR Code.' : 'No QR codes yet.'),
    'dyn' => $isAr ? 'ديناميكي' : ($isFr ? 'Dynamique' : 'Dynamic'),
    'stat' => $isAr ? 'ثابت' : ($isFr ? 'Statique' : 'Static'),
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>
<div class="qn-card qn-stat-card qn-mb-16">
    <div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('chart', 22) ?></div>
    <div>
        <span class="qn-card__label"><?= e($t['total']) ?></span>
        <strong class="qn-card__value"><?= number_format((int) $totalScans) ?></strong>
    </div>
</div>

<div class="qn-grid qn-grid--3 qn-mb-16">
    <?php foreach ([$t['dev'] => $byDevice, $t['brw'] => $byBrowser, $t['os'] => $byOs] as $title => $rows): ?>
        <section class="qn-card">
            <h2 class="qn-mt-0" style="font-size:1rem;"><?= e($title) ?></h2>
            <?php if (empty($rows)): ?>
                <p class="qn-muted qn-mb-0"><?= e($t['empty_cat']) ?></p>
            <?php else: ?>
                <ul class="qn-feature-list qn-mb-0">
                    <?php foreach ($rows as $row): ?>
                        <li style="justify-content:space-between;"><span><?= e((string) $row['label']) ?></span><strong><?= (int) $row['cnt'] ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th><?= e($t['c_t']) ?></th><th><?= e($t['c_ty']) ?></th><th><?= e($t['c_m']) ?></th><th><?= e($t['c_s']) ?></th><th><?= e($t['c_st']) ?></th></tr></thead>
        <tbody>
        <?php if (empty($topQr)): ?>
            <tr><td colspan="5" class="qn-empty"><?= e($t['empty_qr']) ?></td></tr>
        <?php else: ?>
            <?php foreach ($topQr as $q): ?>
                <tr>
                    <td><strong><?= e((string) $q['title']) ?></strong></td>
                    <td><?= e(strtoupper((string) $q['type'])) ?></td>
                    <td><?= !empty($q['is_dynamic']) ? e($t['dyn']) : e($t['stat']) ?></td>
                    <td><?= (int) $q['scan_count'] ?></td>
                    <td><?= e((string) $q['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
