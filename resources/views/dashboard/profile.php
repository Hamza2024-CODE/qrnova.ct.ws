<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<string, mixed>|null $user */
/** @var array<int, array<string, mixed>> $sessions */
/** @var string|null $success */
/** @var string|null $error */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$fullName = (string) ($user['full_name'] ?? $session->get('auth_user_name', 'User'));
$email = (string) ($user['email'] ?? $session->get('auth_user_email', ''));
$roleSlug = (string) ($user['role_slug'] ?? $session->get('auth_user_role', 'free_user'));
$initial = mb_strtoupper(mb_substr(trim($fullName) !== '' ? trim($fullName) : 'Q', 0, 1, 'UTF-8'), 'UTF-8');

$t = [
    'title' => $isAr ? 'الملف الشخصي والأمان' : ($isFr ? 'Profil & Sécurité' : 'Profile & Security'),
    'saved' => $isAr ? 'تم الحفظ' : ($isFr ? 'Enregistré' : 'Saved'),
    'err' => $isAr ? 'خطأ' : ($isFr ? 'Erreur' : 'Error'),
    'info_t' => $isAr ? 'المعلومات الشخصية' : ($isFr ? 'Informations personnelles' : 'Personal Information'),
    'name' => $isAr ? 'الاسم الكامل' : ($isFr ? 'Nom complet' : 'Full Name'),
    'phone' => $isAr ? 'رقم الهاتف' : ($isFr ? 'Téléphone' : 'Phone'),
    'company' => $isAr ? 'المؤسسة / المتجر' : ($isFr ? 'Entreprise / Boutique' : 'Company'),
    'lang' => $isAr ? 'اللغة' : ($isFr ? 'Langue' : 'Language'),
    'theme' => $isAr ? 'المظهر' : ($isFr ? 'Thème' : 'Theme'),
    'light' => $isAr ? 'فاتح' : ($isFr ? 'Clair' : 'Light'),
    'dark' => $isAr ? 'داكن' : ($isFr ? 'Sombre' : 'Dark'),
    'save_btn' => $isAr ? 'حفظ التغييرات' : ($isFr ? 'Enregistrer' : 'Save Profile'),
    'pwd_t' => $isAr ? 'تغيير كلمة المرور' : ($isFr ? 'Changer le mot de passe' : 'Change Password'),
    'pwd_cur' => $isAr ? 'كلمة المرور الحالية' : ($isFr ? 'Mot de passe actuel' : 'Current Password'),
    'pwd_new' => $isAr ? 'كلمة المرور الجديدة' : ($isFr ? 'Nouveau mot de passe' : 'New Password'),
    'pwd_btn' => $isAr ? 'تحديث كلمة المرور' : ($isFr ? 'Mettre à jour' : 'Update Password'),
    'sess_t' => $isAr ? 'الجلسات النشطة' : ($isFr ? 'Sessions actives' : 'Active Sessions'),
    'col_type' => $isAr ? 'نوع الجلسة' : ($isFr ? 'Type' : 'Session Type'),
    'col_dev' => $isAr ? 'الجهاز / المتصفح' : ($isFr ? 'Appareil' : 'Device / Agent'),
    'col_cre' => $isAr ? 'تاريخ الإنشاء' : ($isFr ? 'Créée le' : 'Created UTC'),
    'col_exp' => $isAr ? 'تنتهي في' : ($isFr ? 'Expire le' : 'Expires UTC'),
    'del_t' => $isAr ? 'طلب حذف الحساب' : ($isFr ? 'Demande de suppression' : 'Account Deletion Request'),
    'del_d' => $isAr
        ? 'يرسل هذا الطلب إشعاراً للإدارة لمراجعة حذف حسابك دون مسح فوري لسجلات الفوترة والتدقيق.'
        : ($isFr ? 'Cette demande signale votre compte pour examen par l’administration.' : 'Submitting a request flags your account for administrator review without immediately destroying audit/billing records.'),
    'del_btn' => $isAr ? 'تقديم طلب حذف الحساب' : ($isFr ? 'Demander la suppression' : 'Request Account Deletion'),
    'del_cfm' => $isAr ? 'هل أنت متأكد من إرسال طلب حذف حسابك؟' : 'Request deletion of your QRNova account?',
];
?>
<section class="qn-welcome-banner qn-mb-16">
    <div style="display:flex; align-items:center; gap:16px;">
        <div class="qn-dev-avatar" style="width:66px; height:66px; margin:0; border-radius:22px; font-size:1.5rem; flex-shrink:0;">
            <?= e($initial) ?>
        </div>
        <div>
            <span class="qn-badge" style="background:rgba(255,255,255,0.2); color:#FFFFFF;"><?= e($roleSlug) ?></span>
            <h1 class="qn-mt-0 qn-mb-0" style="margin-top:6px; font-size:clamp(1.25rem,2.4vw,1.65rem); color:#FFFFFF;"><?= e($fullName) ?></h1>
            <p style="margin:2px 0 0; color:rgba(255,255,255,0.88); font-size:0.9rem;" dir="ltr"><?= e($email) ?></p>
        </div>
    </div>
    <a href="<?= e($router->route('dashboard.billing')) ?>" class="qn-btn qn-btn--sm" style="background:#FFFFFF; color:#1455A0 !important;">
        <?= Icon::svg('credit-card', 16) ?> <?= $isAr ? 'الخطط وبريدي موب' : 'Plans & Billing' ?>
    </a>
</section>

<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['saved'], 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $t['err'], 'message' => $error]) ?><?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.profile.update')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['info_t']) ?></h2>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['name']) ?></label><input class="qn-input" name="full_name" value="<?= e($fullName) ?>" required></div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['phone']) ?></label><input class="qn-input" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>" dir="ltr"></div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['company']) ?></label><input class="qn-input" name="company_name" value="<?= e((string) ($user['company_name'] ?? '')) ?>"></div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['lang']) ?></label>
                <select class="qn-select" name="locale">
                    <?php foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (($user['locale'] ?? 'ar') === $k) ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['theme']) ?></label>
                <select class="qn-select" name="theme">
                    <option value="light" <?= (($user['theme'] ?? 'light') === 'light') ? 'selected' : '' ?>><?= e($t['light']) ?></option>
                    <option value="dark" <?= (($user['theme'] ?? 'light') === 'dark') ? 'selected' : '' ?>><?= e($t['dark']) ?></option>
                </select>
            </div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= Icon::svg('check', 16) ?> <?= e($t['save_btn']) ?></button>
    </form>

    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.profile.password')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['pwd_t']) ?></h2>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['pwd_cur']) ?></label><input class="qn-input" type="password" name="current_password" required></div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['pwd_new']) ?></label><input class="qn-input" type="password" name="new_password" minlength="8" required></div>
        <button type="submit" class="qn-btn qn-btn--teal qn-btn--block"><?= Icon::svg('shield', 16) ?> <?= e($t['pwd_btn']) ?></button>
    </form>
</div>

<h2 style="font-size:1.05rem; margin:0 0 10px;"><?= e($t['sess_t']) ?></h2>
<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th><?= e($t['col_type']) ?></th><th><?= e($t['col_dev']) ?></th><th><?= e($t['col_cre']) ?></th><th><?= e($t['col_exp']) ?></th></tr></thead>
        <tbody>
        <?php foreach ($sessions as $s): ?>
            <tr>
                <td><span class="qn-badge qn-badge--primary"><?= e((string) $s['session_type']) ?></span></td>
                <td dir="ltr"><?= e(substr((string) ($s['user_agent'] ?? ''), 0, 80)) ?></td>
                <td dir="ltr"><?= e((string) $s['created_at']) ?></td>
                <td dir="ltr"><?= e((string) $s['expires_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="qn-card">
    <h2 class="qn-mt-0" style="font-size:1.05rem; color:var(--qn-danger);"><?= e($t['del_t']) ?></h2>
    <p class="qn-muted"><?= e($t['del_d']) ?></p>
    <form method="post" action="<?= e($router->route('dashboard.profile.delete_request')) ?>">
        <?= $csrf->inputField() ?>
        <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm" data-confirm="<?= e($t['del_cfm']) ?>"><?= e($t['del_btn']) ?></button>
    </form>
</div>
