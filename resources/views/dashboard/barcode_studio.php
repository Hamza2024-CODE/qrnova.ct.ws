<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, string> $formats */
/** @var array<int, array<string, mixed>> $items */
/** @var string|null $previewSvg */
/** @var string|null $lastUuid */
/** @var string|null $success */
/** @var string|null $error */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'استوديو الباركود (10 معايير)' : ($isFr ? 'Studio Codes-barres (10 formats)' : 'Barcode Studio'),
    'ok' => $isAr ? 'تم بنجاح' : ($isFr ? 'Succès' : 'Success'),
    'err' => $isAr ? 'تنبيه' : ($isFr ? 'Erreur' : 'Error'),
    'fmt' => $isAr ? 'المعيار (Symbology)' : ($isFr ? 'Format' : 'Symbology'),
    'f_title' => $isAr ? 'عنوان المنتج' : ($isFr ? 'Titre' : 'Title'),
    'f_title_ph' => $isAr ? 'مثال: رمز منتج متجر' : ($isFr ? 'Ex. : SKU produit' : 'Product SKU'),
    'f_payload' => $isAr ? 'قيمة الباركود (يُحسب رقم الفحص GS1 تلقائياً عند الحاجة)' : ($isFr ? 'Valeur (clé de contrôle automatique)' : 'Barcode Payload (checksum auto-calculated where applicable)'),
    'f_label' => $isAr ? 'تسمية علوية (اختياري)' : ($isFr ? 'Étiquette supérieure' : 'Top Label (optional)'),
    'f_h' => $isAr ? 'الارتفاع (px)' : ($isFr ? 'Hauteur (px)' : 'Height (px)'),
    'f_c' => $isAr ? 'لون الخطوط' : ($isFr ? 'Couleur' : 'Bar Color'),
    'btn' => $isAr ? 'توليد وحفظ الباركود' : ($isFr ? 'Générer et enregistrer' : 'Generate & Save Barcode'),
    'prev' => $isAr ? 'معاينة الباركود' : ($isFr ? 'Aperçu du code-barres' : 'Barcode Preview'),
    'prev_empty' => $isAr ? 'تظهر المعاينة هنا بعد التوليد مباشرةً.' : ($isFr ? 'L’aperçu s’affiche ici.' : 'Preview appears here after generation.'),
    'batch_t' => $isAr ? 'توليد دفعي للباركود (حتى 50 سطراً)' : ($isFr ? 'Génération par lot (50 lignes max)' : 'Batch Barcode Generator (up to 50 lines)'),
    'batch_ph' => $isAr ? 'قيمة باركود واحدة في كل سطر...' : ($isFr ? 'Une valeur par ligne...' : 'One barcode value per line...'),
    'batch_btn' => $isAr ? 'توليد الدفعة الآن' : ($isFr ? 'Générer le lot' : 'Generate Batch'),
    'c_t' => $isAr ? 'العنوان' : ($isFr ? 'Titre' : 'Title'),
    'c_f' => $isAr ? 'المعيار' : ($isFr ? 'Format' : 'Format'),
    'c_p' => $isAr ? 'القيمة' : ($isFr ? 'Valeur' : 'Payload'),
    'c_e' => $isAr ? 'التصدير' : ($isFr ? 'Export' : 'Exports'),
    'c_a' => $isAr ? 'إجراء' : ($isFr ? 'Action' : 'Action'),
    'empty' => $isAr ? 'لا توجد سجلات باركود محفوظة بعد.' : ($isFr ? 'Aucun code-barres.' : 'No barcodes saved yet.'),
    'del' => $isAr ? 'حذف' : ($isFr ? 'Supprimer' : 'Delete'),
    'del_cfm' => $isAr ? 'هل تريد حذف هذا الباركود؟' : 'Delete barcode?',
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['ok'], 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $t['err'], 'message' => $error]) ?><?php endif; ?>

<div class="qn-studio qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.barcode.create')) ?>" style="background:var(--qn-surface-strong);">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="bc-format"><?= e($t['fmt']) ?></label>
                <select id="bc-format" name="format" class="qn-select">
                    <?php foreach ($formats as $fmt): ?>
                        <option value="<?= e($fmt) ?>"><?= e($fmt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-title"><?= e($t['f_title']) ?></label>
                <input id="bc-title" name="title" class="qn-input" type="text" placeholder="<?= e($t['f_title_ph']) ?>" required>
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="bc-payload"><?= e($t['f_payload']) ?></label>
            <input id="bc-payload" name="payload" class="qn-input" type="text" placeholder="590123412345 / QRNOVA-2026" dir="ltr" required>
        </div>
        <div class="qn-form-row" style="grid-template-columns: 1.4fr 0.8fr 96px;">
            <div class="qn-form-group">
                <label class="qn-label" for="bc-label"><?= e($t['f_label']) ?></label>
                <input id="bc-label" name="label" class="qn-input" type="text" placeholder="QRNova Store">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-height"><?= e($t['f_h']) ?></label>
                <input id="bc-height" name="height" class="qn-input" type="number" min="30" max="200" value="80">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-fg"><?= e($t['f_c']) ?></label>
                <input id="bc-fg" name="fg" class="qn-input" style="padding:4px 6px; cursor:pointer;" type="color" value="#0F172A">
            </div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= Icon::svg('barcode', 18) ?> <?= e($t['btn']) ?></button>
    </form>

    <aside class="qn-card" style="background:var(--qn-surface-strong);">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['prev']) ?></h2>
        <div class="qn-preview-box">
            <?= !empty($previewSvg) ? $previewSvg : '<p class="qn-muted" style="text-align:center;">' . e($t['prev_empty']) . '</p>' ?>
        </div>
        <?php if (!empty($lastUuid)): ?>
            <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
                <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'svg'])) ?>">SVG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'png'])) ?>">PNG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'pdf'])) ?>">PDF</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<section class="qn-card qn-mb-16">
    <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['batch_t']) ?></h2>
    <form method="post" action="<?= e($router->route('dashboard.barcode.batch')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row" style="grid-template-columns: minmax(160px, 220px) 1fr;">
            <select name="format" class="qn-select">
                <?php foreach ($formats as $fmt): ?><option value="<?= e($fmt) ?>"><?= e($fmt) ?></option><?php endforeach; ?>
            </select>
            <textarea name="batch_payloads" class="qn-textarea" placeholder="<?= e($t['batch_ph']) ?>" dir="ltr" required></textarea>
        </div>
        <button type="submit" class="qn-btn qn-btn--teal qn-mt-16"><?= e($t['batch_btn']) ?></button>
    </form>
</section>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th><?= e($t['c_t']) ?></th><th><?= e($t['c_f']) ?></th><th><?= e($t['c_p']) ?></th><th><?= e($t['c_e']) ?></th><th><?= e($t['c_a']) ?></th></tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="5" class="qn-empty"><?= e($t['empty']) ?></td></tr>
        <?php else: ?>
            <?php foreach ($items as $b): ?>
                <tr>
                    <td><strong><?= e((string) $b['title']) ?></strong></td>
                    <td><span class="qn-badge qn-badge--primary"><?= e((string) $b['format']) ?></span></td>
                    <td><code dir="ltr"><?= e((string) $b['payload']) ?></code></td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
                    </td>
                    <td>
                        <form method="post" action="<?= e($router->route('dashboard.barcode.delete', ['uuid' => $b['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm" data-confirm="<?= e($t['del_cfm']) ?>"><?= e($t['del']) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
