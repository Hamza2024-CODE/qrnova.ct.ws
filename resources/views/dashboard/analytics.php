<?php
/** @var int $totalScans */
/** @var array<int, array<string, mixed>> $topQr */
/** @var array<int, array<string, mixed>> $byDevice */
/** @var array<int, array<string, mixed>> $byBrowser */
/** @var array<int, array<string, mixed>> $byOs */
?>
<h1 class="qn-mt-0">QR Scan Analytics</h1>
<div class="qn-card qn-mb-16">
    <span class="qn-card__label">Total Measured Scan Events (privacy-minimized — no raw IP stored)</span>
    <strong class="qn-card__value"><?= (int) $totalScans ?></strong>
</div>

<div class="qn-grid qn-grid--3 qn-mb-16">
    <?php foreach (['Devices' => $byDevice, 'Browsers' => $byBrowser, 'Operating Systems' => $byOs] as $title => $rows): ?>
        <section class="qn-card">
            <h2 class="qn-mt-0" style="font-size:1rem;"><?= e($title) ?></h2>
            <?php if (empty($rows)): ?>
                <p class="qn-muted">No scan events recorded yet.</p>
            <?php else: ?>
                <ul class="qn-feature-list">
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
        <thead><tr><th>Top QR Title</th><th>Type</th><th>Mode</th><th>Scans</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($topQr)): ?>
            <tr><td colspan="5" class="qn-empty">No QR codes yet.</td></tr>
        <?php else: ?>
            <?php foreach ($topQr as $q): ?>
                <tr>
                    <td><strong><?= e((string) $q['title']) ?></strong></td>
                    <td><?= e(strtoupper((string) $q['type'])) ?></td>
                    <td><?= !empty($q['is_dynamic']) ? 'Dynamic' : 'Static' ?></td>
                    <td><?= (int) $q['scan_count'] ?></td>
                    <td><?= e((string) $q['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
