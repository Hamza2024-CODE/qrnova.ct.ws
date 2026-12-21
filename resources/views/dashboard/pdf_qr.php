<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var \App\Core\Translator $translator */
/** @var bool $canUpload */
/** @var bool $canDistribute */
/** @var int $maxMb */
/** @var array<string, mixed> $entitlements */
/** @var array<int, array<string, mixed>> $pdfItems */
/** @var string|null $previewSvg */
/** @var string|null $lastUuid */
/** @var string|null $lastFileName */
/** @var string|null $success */
/** @var string|null $error */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$isAr = $translator->locale() === 'ar';
$isFr = $translator->locale() === 'fr';
?>
<div class="qn-section__head">
    <div>
        <span class="qn-badge qn-badge--teal"><?= Icon::svg('file', 14) ?> <?= $isAr ? 'الميزة الأساسية' : 'Flagship Feature' ?></span>
        <h1 class="qn-mt-0 qn-mb-0" style="margin-top:8px;">
            <?= $isAr ? 'حوّل أي ملف PDF إلى رمز QR Code' : ($isFr ? 'Convertissez tout fichier PDF en QR Code' : 'Convert Any PDF File Into a QR Code') ?>
        </h1>
        <p class="qn-muted qn-mb-0">
            <?= $isAr
                ? 'ارفع كتالوجاتك، قوائم الطعام، الكتب، أو الفواتير، واحصل فوراً على رمز QR جاهز للطباعة والمشاركة مع عملائك عبر الهواتف الذكية.'
                : ($isFr
                    ? 'Partagez vos catalogues, menus, livres ou factures via un QR Code prêt à imprimer.'
                    : 'Share catalogs, menus, books, or invoices with an instant print-ready QR code.') ?>
        </p>
    </div>
</div>

<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $isAr ? 'تم بنجاح' : 'Success', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $isAr ? 'تنبيه' : 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-studio qn-mt-16">
    <div style="display:flex; flex-direction:column; gap:18px;">
        <!-- Glassmorphism Drag & Drop Zone -->
        <?php if ($canUpload): ?>
            <form class="qn-card" method="post" action="<?= e($router->route('dashboard.pdf_qr.upload')) ?>" enctype="multipart/form-data">
                <?= $csrf->inputField() ?>
                <label class="qn-dropzone" id="qn-pdf-dropzone" for="qn-pdf-file" data-max-mb="<?= (int) $maxMb ?>">
                    <input type="file" id="qn-pdf-file" name="pdf_file" accept="application/pdf,.pdf" required hidden>
                    <span class="qn-dropzone__icon"><?= Icon::svg('file', 34) ?></span>
                    <strong class="qn-dropzone__title">
                        <?= $isAr ? 'اسحب وأفلت ملف الـ PDF هنا' : ($isFr ? 'Glissez-déposez votre fichier PDF ici' : 'Drag and drop your PDF file here') ?>
                    </strong>
                    <span class="qn-dropzone__sub">
                        <?= $isAr
                            ? "أو تصفح من جهازك (الحد الأقصى: {$maxMb} ميجابايت)"
                            : ($isFr ? "ou parcourez votre appareil (max : {$maxMb} Mo)" : "or browse from your device (max: {$maxMb} MB)") ?>
                    </span>
                    <span class="qn-dropzone__status" id="qn-pdf-status"></span>
                </label>

                <div class="qn-form-row qn-mt-16">
                    <div class="qn-form-group qn-mb-0">
                        <label class="qn-label" for="pdf-up-title"><?= $isAr ? 'عنوان المستند' : 'Document Title' ?></label>
                        <input id="pdf-up-title" name="title" class="qn-input" type="text" placeholder="<?= $isAr ? 'مثال: كتالوج 2026' : 'e.g. Catalog 2026' ?>">
                    </div>
                    <div class="qn-form-group qn-mb-0">
                        <label class="qn-label" for="pdf-up-fg"><?= $isAr ? 'لون رمز QR' : 'QR Color' ?></label>
                        <input id="pdf-up-fg" name="fg" class="qn-input" type="color" value="#1455A0">
                    </div>
                </div>
                <button type="submit" class="qn-btn qn-btn--primary qn-btn--block qn-mt-16">
                    <?= Icon::svg('qr', 18) ?> <?= $isAr ? 'رفع PDF وتوليد رمز QR فوراً' : 'Upload PDF & Generate QR' ?>
                </button>
            </form>
        <?php else: ?>
            <!-- Clean End-User PDF Validation Dropzone + Cloud Link->QR (never fakes uploads) -->
            <div class="qn-card">
                <div class="qn-dropzone" id="qn-pdf-dropzone" data-max-mb="50" data-local-only="1"
                     data-msg-invalid="<?= e($isAr ? 'نوع الملف غير صالح. يرجى اختيار ملف PDF فقط.' : ($isFr ? 'Type de fichier invalide. PDF uniquement.' : 'Invalid file type. Only PDF documents are allowed.')) ?>"
                     data-msg-large="<?= e($isAr ? 'حجم الملف يتجاوز الحد الأقصى المسموح به (50 ميجابايت).' : ($isFr ? 'Fichier trop volumineux (max : 50 Mo).' : 'File exceeds the 50 MB maximum limit.')) ?>"
                     data-msg-local-ok="<?= e($isAr ? 'ملف PDF صالح وجاهز! الصق رابطه السحابي (Google Drive / Dropbox / OneDrive / HTTPS) بالأسفل لتوليد رمز QR فوراً.' : ($isFr ? 'PDF valide ! Collez son lien (Google Drive / Dropbox / OneDrive / HTTPS) ci-dessous pour générer le QR Code.' : 'Valid PDF selected! Paste its cloud link (Google Drive / Dropbox / OneDrive / HTTPS) below to generate your QR code.')) ?>"
                     data-msg-ready="<?= e($isAr ? 'جاهز للرفع:' : ($isFr ? 'Prêt :' : 'Ready to upload:')) ?>">
                    <input type="file" id="qn-pdf-file" accept="application/pdf,.pdf" hidden>
                    <span class="qn-dropzone__icon"><?= Icon::svg('file', 34) ?></span>
                    <strong class="qn-dropzone__title">
                        <?= $isAr ? 'اسحب وأفلت ملف الـ PDF هنا' : ($isFr ? 'Glissez-déposez votre fichier PDF ici' : 'Drag and drop your PDF file here') ?>
                    </strong>
                    <span class="qn-dropzone__sub">
                        <?= $isAr
                            ? 'أو تصفح من جهازك (الحد الأقصى: 50 ميجابايت)'
                            : ($isFr ? 'ou parcourez votre appareil (max : 50 Mo)' : 'or browse from your device (max: 50 MB)') ?>
                    </span>
                    <label for="qn-pdf-file" class="qn-btn qn-btn--outline qn-btn--sm" style="margin-top:10px; cursor:pointer;">
                        <?= Icon::svg('folder', 15) ?> <?= $isAr ? 'اختيار ملف PDF' : ($isFr ? 'Choisir un PDF' : 'Browse PDF') ?>
                    </label>
                    <span class="qn-dropzone__status" id="qn-pdf-status"></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Always-Working PDF Link -> QR Form (works on InfinityFree & everywhere) -->
        <form class="qn-card" method="post" action="<?= e($router->route('dashboard.pdf_qr.link')) ?>">
            <?= $csrf->inputField() ?>
            <h2 class="qn-mt-0" style="font-size:1.08rem;">
                <?= Icon::svg('link', 18) ?> <?= $isAr ? 'تحويل رابط PDF إلى رمز QR جاهز للطباعة' : 'Convert PDF Link to Printable QR Code' ?>
            </h2>
            <div class="qn-form-group">
                <label class="qn-label" for="pdf-link-url"><?= $isAr ? 'رابط ملف PDF (Google Drive / Dropbox / OneDrive / HTTPS)' : 'PDF URL (Google Drive / Dropbox / OneDrive / HTTPS)' ?></label>
                <input id="pdf-link-url" name="pdf_url" class="qn-input" type="url" required placeholder="https://drive.google.com/file/d/.../view">
            </div>
            <div class="qn-form-row" style="grid-template-columns: minmax(140px, 1.4fr) minmax(120px, 1fr) 92px;">
                <div class="qn-form-group">
                    <label class="qn-label" for="pdf-link-title"><?= $isAr ? 'عنوان الرمز' : ($isFr ? 'Titre' : 'Title') ?></label>
                    <input id="pdf-link-title" name="title" class="qn-input" type="text" required placeholder="<?= $isAr ? 'قائمة الطعام / كتالوج' : 'Restaurant Menu / Catalog' ?>">
                </div>
                <div class="qn-form-group">
                    <label class="qn-label" for="pdf-link-frame"><?= $isAr ? 'نص الإطار' : ($isFr ? 'Texte du cadre' : 'Frame CTA') ?></label>
                    <input id="pdf-link-frame" name="frame" class="qn-input" type="text" maxlength="28" value="SCAN PDF">
                </div>
                <div class="qn-form-group">
                    <label class="qn-label" for="pdf-link-fg"><?= $isAr ? 'اللون' : ($isFr ? 'Couleur' : 'Color') ?></label>
                    <input id="pdf-link-fg" name="fg" class="qn-input" style="padding:4px 6px; cursor:pointer;" type="color" value="#1455A0">
                </div>
            </div>
            <label class="qn-checkbox qn-mb-16">
                <input type="checkbox" name="is_dynamic" value="1" <?= empty($entitlements['dynamic_qr_enabled']) ? 'disabled' : '' ?>>
                <?= $isAr ? 'رمز ديناميكي (تحديث الرابط لاحقاً + تتبع المسح)' : 'Dynamic QR (update link later + track scans)' ?>
            </label>
            <button type="submit" class="qn-btn qn-btn--teal qn-btn--block">
                <?= Icon::svg('qr', 18) ?> <?= $isAr ? 'توليد رمز QR للـ PDF الآن' : 'Generate PDF QR Code' ?>
            </button>
        </form>
    </div>

    <aside class="qn-card" style="background:var(--qn-surface-strong);">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= $isAr ? 'معاينة رمز QR الجاهز للطباعة' : 'Print-Ready QR Preview' ?></h2>
        <div class="qn-preview-box">
            <?php if (!empty($previewSvg)): ?>
                <?= $previewSvg ?>
            <?php else: ?>
                <div class="qn-stat-icon" style="width:62px; height:62px; border-radius:20px;"><?= Icon::svg('qr', 30) ?></div>
                <p class="qn-muted qn-mb-0"><?= $isAr ? 'سيظهر رمز الـ QR هنا فوراً بعد التوليد.' : 'Your generated PDF QR code will appear here.' ?></p>
            <?php endif; ?>
        </div>
        <?php if (!empty($lastFileName)): ?>
            <p class="qn-muted" style="text-align:center; font-size:0.86rem; margin-top:10px;"><?= e($lastFileName) ?></p>
        <?php endif; ?>
        <?php if (!empty($lastUuid)): ?>
            <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
                <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'svg'])) ?>"><?= Icon::svg('download', 14) ?> SVG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'png'])) ?>"><?= Icon::svg('download', 14) ?> PNG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'pdf'])) ?>"><?= Icon::svg('download', 14) ?> PDF</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<section class="qn-section" style="margin-top:26px;">
    <h2 class="qn-section__title" style="font-size:1.15rem;"><?= $isAr ? 'رموز الـ PDF الخاصة بي' : 'My PDF QR Codes' ?></h2>
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th><?= $isAr ? 'العنوان' : 'Title' ?></th><th><?= $isAr ? 'النوع' : 'Mode' ?></th><th><?= $isAr ? 'المسح' : 'Scans' ?></th><th><?= $isAr ? 'التصدير' : 'Export' ?></th></tr></thead>
            <tbody>
            <?php if (empty($pdfItems)): ?>
                <tr><td colspan="4" class="qn-empty"><?= $isAr ? 'لا توجد رموز PDF بعد.' : 'No PDF QR codes yet.' ?></td></tr>
            <?php else: foreach ($pdfItems as $item): ?>
                <tr>
                    <td><strong><?= e((string) $item['title']) ?></strong></td>
                    <td><?= !empty($item['is_dynamic']) ? 'Dynamic' : 'Static' ?></td>
                    <td><?= (int) $item['scan_count'] ?></td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $item['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $item['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $item['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
