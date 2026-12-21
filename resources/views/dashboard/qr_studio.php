<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, string> $types */
/** @var array<int, array<string, mixed>> $templates */
/** @var array<string, mixed> $entitlements */
/** @var string|null $previewSvg */
/** @var string|null $lastUuid */
/** @var string|null $contrastWarning */
/** @var string|null $success */
/** @var string|null $error */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';

$typeNames = [
    'url' => $isAr ? 'رابط موقع (URL)' : ($isFr ? 'Lien URL' : 'URL'),
    'text' => $isAr ? 'نص عادي (Text)' : ($isFr ? 'Texte brut' : 'Plain Text'),
    'pdf' => $isAr ? 'ملف PDF (رابط)' : ($isFr ? 'PDF (lien)' : 'PDF Link'),
    'image' => $isAr ? 'صورة (Image)' : ($isFr ? 'Image' : 'Image'),
    'video' => $isAr ? 'فيديو (Video)' : ($isFr ? 'Vidéo' : 'Video'),
    'audio' => $isAr ? 'صوت (Audio)' : ($isFr ? 'Audio' : 'Audio'),
    'document' => $isAr ? 'مستند (Document)' : ($isFr ? 'Document' : 'Document'),
    'wifi' => $isAr ? 'شبكة Wi-Fi' : 'Wi-Fi',
    'vcard' => $isAr ? 'بطاقة اتصال (vCard)' : ($isFr ? 'Carte vCard' : 'vCard'),
    'email' => $isAr ? 'بريد إلكتروني (Email)' : ($isFr ? 'E-mail' : 'Email'),
    'phone' => $isAr ? 'رقم هاتف (Phone)' : ($isFr ? 'Téléphone' : 'Phone'),
    'sms' => $isAr ? 'رسالة SMS' : 'SMS',
    'geo' => $isAr ? 'موقع جغرافي (GPS)' : ($isFr ? 'Localisation GPS' : 'Geo Location'),
    'whatsapp' => $isAr ? 'واتساب (WhatsApp)' : 'WhatsApp',
    'social' => $isAr ? 'حسابات التواصل' : ($isFr ? 'Réseaux sociaux' : 'Social'),
    'event' => $isAr ? 'فعالية تقويم (Event)' : ($isFr ? 'Événement' : 'Calendar Event'),
    'menu' => $isAr ? 'قائمة طعام رقمية' : ($isFr ? 'Menu digital' : 'Digital Menu'),
    'app' => $isAr ? 'رابط تطبيق (App)' : ($isFr ? 'Lien application' : 'App Download'),
];

$t = [
    'title' => $isAr ? 'استوديو إنشاء رموز QR' : ($isFr ? 'Studio QR Code' : 'QR Studio'),
    'sub' => $isAr ? 'اختر من بين 18 نوعاً، خصّص الألوان والنمط والإطار، وصدّر رمزك جاهزاً للطباعة.' : ($isFr ? '18 formats personnalisables avec export haute qualité.' : 'Choose from 18 types, customize colors, dots, and frames, and export print-ready codes.'),
    'ok' => $isAr ? 'تم بنجاح' : ($isFr ? 'Succès' : 'Success'),
    'err' => $isAr ? 'تنبيه' : ($isFr ? 'Erreur' : 'Error'),
    'contrast' => $isAr ? 'تحذير التباين' : ($isFr ? 'Contraste faible' : 'Contrast Warning'),
    'f_type' => $isAr ? 'نوع رمز QR' : ($isFr ? 'Type de QR' : 'QR Type'),
    'f_title' => $isAr ? 'عنوان الرمز' : ($isFr ? 'Titre' : 'Title'),
    'f_title_ph' => $isAr ? 'مثال: بطاقة عملي الرقمية' : ($isFr ? 'Ex. : Ma carte de visite' : 'My Business Card QR'),
    'f_url' => $isAr ? 'الرابط الوجهة (URL / PDF / صورة / فيديو / منيو / تطبيق / تواصل)' : ($isFr ? 'URL de destination' : 'Destination URL (URL / PDF / Image / Video / Menu / App / Social)'),
    'f_text' => $isAr ? 'نص عادي / محتوى (لنوع النص)' : ($isFr ? 'Texte brut (optionnel)' : 'Plain Text / Content (for TEXT type)'),
    'f_text_ph' => $isAr ? 'اكتب النص المطلوب ترميزه اختيارياً...' : ($isFr ? 'Contenu texte optionnel...' : 'Optional plain text content'),
    'f_phone' => $isAr ? 'هاتف / واتساب / SMS' : ($isFr ? 'Téléphone / WhatsApp / SMS' : 'Phone / WhatsApp / SMS'),
    'f_email' => $isAr ? 'البريد الإلكتروني (EMAIL / vCard)' : ($isFr ? 'E-mail (EMAIL / vCard)' : 'Email (for EMAIL / vCard)'),
    'f_ssid' => $isAr ? 'اسم شبكة Wi-Fi' : ($isFr ? 'Nom du Wi-Fi (SSID)' : 'Wi-Fi SSID'),
    'f_wpass' => $isAr ? 'كلمة مرور Wi-Fi' : ($isFr ? 'Mot de passe Wi-Fi' : 'Wi-Fi Password'),
    'f_fg' => $isAr ? 'لون الرمز' : ($isFr ? 'Couleur du code' : 'Foreground Color'),
    'f_bg' => $isAr ? 'لون الخلفية' : ($isFr ? 'Couleur de fond' : 'Background Color'),
    'f_ec' => $isAr ? 'تصحيح الخطأ' : ($isFr ? 'Correction d’erreur' : 'Error Correction'),
    'f_dot' => $isAr ? 'نمط النقاط' : ($isFr ? 'Style des points' : 'Dot Style'),
    'd_sq' => $isAr ? 'مربّع' : ($isFr ? 'Carré' : 'Square'),
    'd_rd' => $isAr ? 'دائري الحواف' : ($isFr ? 'Arrondi' : 'Rounded'),
    'd_dt' => $isAr ? 'نقاط' : ($isFr ? 'Points' : 'Dots'),
    'f_frame' => $isAr ? 'نص الإطار (اختياري)' : ($isFr ? 'Libellé du cadre' : 'Frame CTA Label (optional)'),
    'f_dyn' => $isAr ? 'رمز ديناميكي (رابط قابل للتحديث مع تتبّع المسح)' : ($isFr ? 'QR dynamique (suivi des scans)' : 'Dynamic QR (trackable redirect)'),
    'btn' => $isAr ? 'توليد وحفظ رمز QR' : ($isFr ? 'Générer et enregistrer' : 'Generate & Save QR'),
    'tpls' => $isAr ? 'قوالب تصميم سريعة' : ($isFr ? 'Modèles rapides' : 'Quick Style Templates'),
    'prev' => $isAr ? 'معاينة الرمز المباشرة' : ($isFr ? 'Aperçu en direct' : 'Live Output Preview'),
    'prev_empty' => $isAr ? 'املأ النموذج واضغط توليد للحصول على رمز QR حقيقي قابل للمسح (SVG, PNG, PDF).' : ($isFr ? 'Remplissez le formulaire pour générer un QR Code réel.' : 'Fill in the form and submit to generate a real scannable QR Code (SVG, PNG, PDF).'),
];
?>
<div class="qn-section__head">
    <div>
        <h1 class="qn-mt-0 qn-mb-0"><?= e($t['title']) ?></h1>
        <p class="qn-muted" style="margin:4px 0 0; font-size:0.92rem;"><?= e($t['sub']) ?></p>
    </div>
</div>

<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['ok'], 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $t['err'], 'message' => $error]) ?><?php endif; ?>
<?php if (!empty($contrastWarning)): ?><?= $view->component('alert', ['type' => 'warning', 'title' => $t['contrast'], 'message' => $contrastWarning]) ?><?php endif; ?>

<div class="qn-studio">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.qr.create')) ?>" style="background:var(--qn-surface-strong);">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-type"><?= e($t['f_type']) ?></label>
                <select id="qr-type" name="type" class="qn-select">
                    <?php foreach ($types as $tp): ?>
                        <option value="<?= e($tp) ?>"><?= e($typeNames[$tp] ?? strtoupper($tp)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-title"><?= e($t['f_title']) ?></label>
                <input id="qr-title" name="title" class="qn-input" type="text" placeholder="<?= e($t['f_title_ph']) ?>" required>
            </div>
        </div>

        <div class="qn-form-group">
            <label class="qn-label" for="qr-url"><?= e($t['f_url']) ?></label>
            <input id="qr-url" name="url" class="qn-input" type="url" placeholder="https://example.com" dir="ltr">
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="qr-content"><?= e($t['f_text']) ?></label>
            <textarea id="qr-content" name="content" class="qn-textarea" placeholder="<?= e($t['f_text_ph']) ?>"></textarea>
        </div>

        <div class="qn-form-row" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-phone"><?= e($t['f_phone']) ?></label>
                <input id="qr-phone" name="phone" class="qn-input" type="text" placeholder="+213555000000" dir="ltr">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-email"><?= e($t['f_email']) ?></label>
                <input id="qr-email" name="email" class="qn-input" type="email" placeholder="contact@example.com" dir="ltr">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-ssid"><?= e($t['f_ssid']) ?></label>
                <input id="qr-ssid" name="ssid" class="qn-input" type="text" placeholder="GuestWiFi" dir="ltr">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-wpass"><?= e($t['f_wpass']) ?></label>
                <input id="qr-wpass" name="wifi_password" class="qn-input" type="text" dir="ltr">
            </div>
        </div>

        <div class="qn-form-row" style="grid-template-columns: 96px 96px minmax(120px, 1fr) minmax(120px, 1fr);">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-fg"><?= e($t['f_fg']) ?></label>
                <input id="qr-fg" name="fg" class="qn-input" style="padding:4px 6px; cursor:pointer;" type="color" value="#1455A0">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-bg"><?= e($t['f_bg']) ?></label>
                <input id="qr-bg" name="bg" class="qn-input" style="padding:4px 6px; cursor:pointer;" type="color" value="#FFFFFF">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-ec"><?= e($t['f_ec']) ?></label>
                <select id="qr-ec" name="ec" class="qn-select">
                    <option value="L">L (7%)</option>
                    <option value="M" selected>M (15%)</option>
                    <option value="Q">Q (25%)</option>
                    <option value="H">H (30%)</option>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-dot"><?= e($t['f_dot']) ?></label>
                <select id="qr-dot" name="dot_style" class="qn-select">
                    <option value="square"><?= e($t['d_sq']) ?></option>
                    <option value="rounded"><?= e($t['d_rd']) ?></option>
                    <option value="dots"><?= e($t['d_dt']) ?></option>
                </select>
            </div>
        </div>

        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-frame"><?= e($t['f_frame']) ?></label>
                <input id="qr-frame" name="frame" class="qn-input" type="text" maxlength="28" placeholder="SCAN ME" dir="ltr">
            </div>
            <div class="qn-form-group" style="display:flex; align-items:flex-end; padding-bottom:10px;">
                <label class="qn-checkbox">
                    <input type="checkbox" name="is_dynamic" value="1" <?= empty($entitlements['dynamic_qr_enabled']) ? 'disabled' : '' ?>>
                    <span><?= e($t['f_dyn']) ?></span>
                </label>
            </div>
        </div>

        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= Icon::svg('qr', 18) ?> <?= e($t['btn']) ?></button>

        <?php if (!empty($templates)): ?>
            <div class="qn-mt-16">
                <span class="qn-label"><?= e($t['tpls']) ?></span>
                <div class="qn-actions-inline">
                    <?php foreach ($templates as $tpl): ?>
                        <?php $cfg = json_decode((string) ($tpl['qr_configuration'] ?? '{}'), true) ?: []; ?>
                        <button type="button" class="qn-btn qn-btn--outline qn-btn--sm"
                            data-qr-tpl-fg="<?= e((string) ($cfg['fg'] ?? '#1455A0')) ?>"
                            data-qr-tpl-bg="<?= e((string) ($cfg['bg'] ?? '#FFFFFF')) ?>"
                            data-qr-tpl-dot="<?= e((string) ($cfg['dot_style'] ?? 'square')) ?>"
                            data-qr-tpl-ec="<?= e((string) ($cfg['ec'] ?? 'M')) ?>"
                            data-qr-tpl-frame="<?= e((string) ($cfg['frame'] ?? '')) ?>"
                            onclick="document.getElementById('qr-fg').value=this.dataset.qrTplFg;document.getElementById('qr-bg').value=this.dataset.qrTplBg;document.getElementById('qr-dot').value=this.dataset.qrTplDot;document.getElementById('qr-ec').value=this.dataset.qrTplEc;document.getElementById('qr-frame').value=this.dataset.qrTplFrame;">
                            <?= e((string) $tpl['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </form>

    <aside class="qn-card" style="background:var(--qn-surface-strong);">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['prev']) ?></h2>
        <div class="qn-preview-box">
            <?php if (!empty($previewSvg)): ?>
                <?= $previewSvg ?>
            <?php else: ?>
                <div class="qn-stat-icon" style="width:62px; height:62px; border-radius:20px;"><?= Icon::svg('qr', 30) ?></div>
                <p class="qn-muted" style="text-align:center;"><?= e($t['prev_empty']) ?></p>
            <?php endif; ?>
        </div>
        <?php if (!empty($lastUuid)): ?>
            <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
                <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'svg'])) ?>"><?= Icon::svg('download', 14) ?> SVG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'png'])) ?>"><?= Icon::svg('download', 14) ?> PNG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'pdf'])) ?>"><?= Icon::svg('download', 14) ?> PDF</a>
            </div>
        <?php endif; ?>
    </aside>
</div>
