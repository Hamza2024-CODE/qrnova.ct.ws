<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var array<int, array<string, mixed>> $files */
/** @var array<string, mixed>|null $quota */
/** @var array<string, mixed> $capabilities */
use App\Helpers\Icon;

$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'ملفاتي والحصة التخزينية' : ($isFr ? 'Mes fichiers & Quota' : 'My Files & Storage Quota'),
    'quota' => $isAr ? 'الحصة المخصّصة' : ($isFr ? 'Quota alloué' : 'Allocated Quota'),
    'used' => $isAr ? 'المستخدم حالياً' : ($isFr ? 'Utilisé' : 'Used Storage'),
    'status' => $isAr ? 'حالة الرفع المباشر' : ($isFr ? 'Téléversement direct' : 'Direct Upload'),
    'en' => $isAr ? 'مفعّل' : ($isFr ? 'Activé' : 'Enabled'),
    'dis' => $isAr ? 'روابط خارجية فقط' : ($isFr ? 'Liens externes uniquement' : 'External Links Mode'),
    'c_name' => $isAr ? 'اسم الملف' : ($isFr ? 'Nom du fichier' : 'Filename'),
    'c_mime' => $isAr ? 'النوع' : ($isFr ? 'MIME' : 'MIME'),
    'c_size' => $isAr ? 'الحجم' : ($isFr ? 'Taille' : 'Size'),
    'c_st' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'c_exp' => $isAr ? 'الانتهاء' : ($isFr ? 'Expiration' : 'Expires'),
    'empty' => $isAr ? 'لا توجد سجلات ملفات بعد. يمكنك تحويل أي رابط ملف إلى رمز QR مباشرةً.' : ($isFr ? 'Aucun fichier enregistré.' : 'No file metadata records yet. You can encode any file URL directly in QR Studio.'),
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>

<div class="qn-grid qn-grid--3 qn-mb-16">
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon" style="margin:0;"><?= Icon::svg('folder', 20) ?></div><div><span class="qn-card__label"><?= e($t['quota']) ?></span><strong class="qn-card__value"><?= round(((int) ($quota['allocated_bytes'] ?? 104857600)) / 1048576) ?> MB</strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--teal" style="margin:0;"><?= Icon::svg('activity', 20) ?></div><div><span class="qn-card__label"><?= e($t['used']) ?></span><strong class="qn-card__value"><?= number_format(((int) ($quota['used_bytes'] ?? 0)) / 1048576, 2) ?> MB</strong></div></div>
    <div class="qn-card qn-stat-card"><div class="qn-stat-icon qn-stat-icon--violet" style="margin:0;"><?= Icon::svg('shield', 20) ?></div><div><span class="qn-card__label"><?= e($t['status']) ?></span><strong class="qn-card__value" style="font-size:1.05rem;"><?= !empty($capabilities['effective_user_uploads']) ? e($t['en']) : e($t['dis']) ?></strong></div></div>
</div>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th><?= e($t['c_name']) ?></th><th><?= e($t['c_mime']) ?></th><th><?= e($t['c_size']) ?></th><th><?= e($t['c_st']) ?></th><th><?= e($t['c_exp']) ?></th></tr></thead>
        <tbody>
        <?php if (empty($files)): ?>
            <tr><td colspan="5" class="qn-empty"><?= e($t['empty']) ?></td></tr>
        <?php else: ?>
            <?php foreach ($files as $f): ?>
                <tr>
                    <td><?= e((string) $f['original_filename']) ?></td>
                    <td dir="ltr"><?= e((string) $f['mime_type']) ?></td>
                    <td><?= number_format((int) $f['size_bytes']) ?> B</td>
                    <td><?= $view->component('badge', ['label' => (string) $f['status'], 'variant' => 'muted']) ?></td>
                    <td dir="ltr"><?= e((string) ($f['expires_at'] ?? '-')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
