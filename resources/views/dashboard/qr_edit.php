<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<string, mixed> $qr */
/** @var array<string, mixed> $qrConfig */
/** @var string $previewSvg */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'تعديل رمز QR' : ($isFr ? 'Modifier le QR Code' : 'Edit QR Code'),
    'back' => $isAr ? 'العودة إلى رموزي' : ($isFr ? 'Retour à mes QR' : 'Back to My QR Codes'),
    'saved' => $isAr ? 'تم الحفظ' : ($isFr ? 'Enregistré' : 'Saved'),
    'err' => $isAr ? 'خطأ' : ($isFr ? 'Erreur' : 'Error'),
    'f_title' => $isAr ? 'العنوان' : ($isFr ? 'Titre' : 'Title'),
    'f_payload' => $isAr ? 'المحتوى / الرابط الوجهة' : ($isFr ? 'Contenu / URL' : 'Payload / Destination URL'),
    'f_fg' => $isAr ? 'لون الرمز' : ($isFr ? 'Couleur' : 'Foreground'),
    'f_bg' => $isAr ? 'الخلفية' : ($isFr ? 'Fond' : 'Background'),
    'f_dot' => $isAr ? 'نمط النقاط' : ($isFr ? 'Points' : 'Dot Style'),
    'f_status' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'active' => $isAr ? 'نشط' : ($isFr ? 'Actif' : 'Active'),
    'disabled' => $isAr ? 'معطّل' : ($isFr ? 'Désactivé' : 'Disabled'),
    'f_frame' => $isAr ? 'نص الإطار' : ($isFr ? 'Libellé du cadre' : 'Frame CTA Label'),
    'btn' => $isAr ? 'حفظ التغييرات' : ($isFr ? 'Enregistrer' : 'Save Changes'),
    'prev' => $isAr ? 'المعاينة الحالية' : ($isFr ? 'Aperçu actuel' : 'Current Preview'),
];
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0"><?= e($t['title']) ?></h1>
    <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.list')) ?>"><?= e($t['back']) ?></a>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['saved'], 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $t['err'], 'message' => $error]) ?><?php endif; ?>

<div class="qn-studio">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.qr.update', ['uuid' => $qr['public_uuid']])) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="edit-title"><?= e($t['f_title']) ?></label>
            <input id="edit-title" name="title" class="qn-input" type="text" value="<?= e((string) $qr['title']) ?>" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="edit-payload"><?= e($t['f_payload']) ?></label>
            <textarea id="edit-payload" name="payload" class="qn-textarea" dir="ltr" required><?= e((string) ($qr['destination_url'] ?: $qr['payload'])) ?></textarea>
        </div>
        <div class="qn-form-row" style="grid-template-columns: 92px 92px 1fr 1fr;">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['f_fg']) ?></label><input class="qn-input" style="padding:4px 6px;" type="color" name="fg" value="<?= e((string) ($qrConfig['fg'] ?? '#1455A0')) ?>"></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['f_bg']) ?></label><input class="qn-input" style="padding:4px 6px;" type="color" name="bg" value="<?= e((string) ($qrConfig['bg'] ?? '#FFFFFF')) ?>"></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['f_dot']) ?></label>
                <select class="qn-select" name="dot_style">
                    <?php foreach (['square' => $isAr ? 'مربّع' : 'Square', 'rounded' => $isAr ? 'دائري' : 'Rounded', 'dots' => $isAr ? 'نقاط' : 'Dots'] as $ds => $label): ?>
                        <option value="<?= $ds ?>" <?= (($qrConfig['dot_style'] ?? 'square') === $ds) ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['f_status']) ?></label>
                <select class="qn-select" name="status">
                    <option value="active" <?= ($qr['status'] === 'active') ? 'selected' : '' ?>><?= e($t['active']) ?></option>
                    <option value="disabled" <?= ($qr['status'] === 'disabled') ? 'selected' : '' ?>><?= e($t['disabled']) ?></option>
                </select>
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label"><?= e($t['f_frame']) ?></label>
            <input class="qn-input" type="text" name="frame" maxlength="28" dir="ltr" value="<?= e((string) ($qrConfig['frame'] ?? '')) ?>">
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= e($t['btn']) ?></button>
    </form>

    <aside class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['prev']) ?></h2>
        <div class="qn-preview-box"><?= $previewSvg ?></div>
        <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
        </div>
    </aside>
</div>
