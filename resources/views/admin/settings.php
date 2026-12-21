<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<string, string> $settings */
/** @var array<int, array<string, mixed>> $plans */
/** @var array<int, array<string, mixed>> $jobs */
/** @var array<int, array<string, mixed>> $auditLogs */
/** @var array<int, array<string, mixed>> $contactMessages */
/** @var array<int, array<string, mixed>> $tickets */
/** @var array<string, mixed>|null $mfaSetup */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'إعدادات النظام وMFA والصيانة وسجل التدقيق' : ($isFr ? 'Paramètres, MFA, Maintenance & Audit' : 'System Settings, MFA, Maintenance & Audit Logs'),
    'done' => $isAr ? 'تم' : ($isFr ? 'Fait' : 'Done'),
    'mfa_save' => $isAr ? 'احفظ مفتاح TOTP ورموز الاسترداد فوراً' : 'Save TOTP Secret & Recovery Codes Now',
    'plat_t' => $isAr ? 'إعدادات المنصة وبريدي موب والتطبيق' : ($isFr ? 'Plateforme, BaridiMob & App' : 'Platform, BaridiMob & App Settings'),
    'plat_name' => $isAr ? 'اسم المنصة' : 'Platform Name',
    'c_email' => $isAr ? 'بريد التواصل الرسمي' : 'Contact Email',
    'bm_rip' => $isAr ? 'رقم RIP بريدي موب' : 'BaridiMob RIP',
    'bm_holder' => $isAr ? 'صاحب الحساب' : 'Account Holder',
    'bm_inst' => $isAr ? 'تعليمات الدفع' : 'Payment Instructions',
    'apk_url' => $isAr ? 'رابط تحميل Android APK (GitHub Releases / HTTPS)' : 'Android APK External URL',
    'apk_ver' => $isAr ? 'إصدار التطبيق' : 'APK Version',
    'apk_size' => $isAr ? 'حجم APK' : 'APK Size',
    'apk_sha' => $isAr ? 'بصمة SHA-256 (اختياري)' : 'APK SHA-256',
    'save_set' => $isAr ? 'حفظ الإعدادات' : ($isFr ? 'Enregistrer' : 'Save Settings'),
    'sec_t' => $isAr ? 'الأمان والصيانة اليدوية' : ($isFr ? 'Sécurité & Maintenance' : 'Security & Manual Maintenance'),
    'sec_d' => $isAr ? 'شغّل تنظيف البيانات الوصفية المنتهية الصلاحية يدوياً عند الحاجة.' : 'Run idempotent metadata cleanup explicitly here.',
    'run_m' => $isAr ? 'تشغيل الصيانة اليدوية' : 'Run Metadata Cleanup',
    'gen_mfa' => $isAr ? 'توليد مفتاح TOTP MFA' : 'Generate TOTP MFA',
    'plans_t' => $isAr ? 'إدارة خطط الاشتراك والميزات' : ($isFr ? 'Gestion des plans' : 'Subscription Plans Management'),
    'p_name' => $isAr ? 'الخطة' : 'Plan',
    'p_price' => $isAr ? 'السعر (د.ج)' : 'Price (DZD)',
    'p_qr' => $isAr ? 'حد QR' : 'QR Limit',
    'p_q' => $isAr ? 'الحصة (MB)' : 'Quota (MB)',
    'p_feat' => $isAr ? 'الميزات' : 'Features',
    'p_save' => $isAr ? 'تحديث' : 'Update',
    'tk_t' => $isAr ? 'تذاكر الدعم الفني' : ($isFr ? 'Tickets support' : 'Support Tickets'),
    'cm_t' => $isAr ? 'رسائل نموذج التواصل' : ($isFr ? 'Messages de contact' : 'Contact Messages'),
    'au_t' => $isAr ? 'سجل التدقيق الأمني (Audit Logs)' : ($isFr ? 'Journal d’audit' : 'Audit Logs'),
    'reg_lbl' => $isAr ? 'التسجيل العام' : 'Registration',
    'maint_lbl' => $isAr ? 'وضع الصيانة' : 'Maintenance Mode',
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['done'], 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($mfaSetup)): ?>
    <div class="qn-alert qn-alert--warning">
        <strong class="qn-alert__title"><?= e($t['mfa_save']) ?></strong>
        <p class="qn-alert__body">Secret: <code dir="ltr"><?= e((string) $mfaSetup['secret']) ?></code></p>
        <p class="qn-alert__body">Recovery Codes: <code dir="ltr"><?= e(implode(', ', (array) $mfaSetup['recovery_codes'])) ?></code></p>
    </div>
<?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('admin.settings.save')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['plat_t']) ?></h2>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['plat_name']) ?></label><input class="qn-input" name="platform_name" value="<?= e($settings['platform_name'] ?? 'QRNova') ?>"></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['c_email']) ?></label><input class="qn-input" type="email" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>" dir="ltr"></div>
        </div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['reg_lbl']) ?></label>
                <select class="qn-select" name="registration_enabled">
                    <option value="1" <?= ($settings['registration_enabled'] ?? '1') === '1' ? 'selected' : '' ?>><?= $isAr ? 'مفتوح' : 'Enabled' ?></option>
                    <option value="0" <?= ($settings['registration_enabled'] ?? '1') === '0' ? 'selected' : '' ?>><?= $isAr ? 'مغلق' : 'Disabled' ?></option>
                </select>
            </div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['maint_lbl']) ?></label>
                <select class="qn-select" name="maintenance_mode">
                    <option value="0" <?= ($settings['maintenance_mode'] ?? '0') === '0' ? 'selected' : '' ?>><?= $isAr ? 'معطّل' : 'Off' ?></option>
                    <option value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'selected' : '' ?>><?= $isAr ? 'مفعّل' : 'On' ?></option>
                </select>
            </div>
        </div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['bm_rip']) ?></label><input class="qn-input" name="baridimob_rip" value="<?= e($settings['baridimob_rip'] ?? '') ?>" dir="ltr"></div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['bm_holder']) ?></label><input class="qn-input" name="baridimob_account_holder" value="<?= e($settings['baridimob_account_holder'] ?? '') ?>"></div>
        <div class="qn-form-group"><label class="qn-label"><?= e($t['bm_inst']) ?></label><textarea class="qn-textarea" name="baridimob_instructions"><?= e($settings['baridimob_instructions'] ?? '') ?></textarea></div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['apk_url']) ?></label><input class="qn-input" type="url" name="app_apk_url" value="<?= e($settings['app_apk_url'] ?? '') ?>" placeholder="https://github.com/.../app-release.apk" dir="ltr"></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['apk_ver']) ?></label><input class="qn-input" name="app_apk_version" value="<?= e($settings['app_apk_version'] ?? '1.0.0') ?>" dir="ltr"></div>
        </div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label"><?= e($t['apk_size']) ?></label><input class="qn-input" name="app_apk_size" value="<?= e($settings['app_apk_size'] ?? '63.1 MB') ?>" dir="ltr"></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['apk_sha']) ?></label><input class="qn-input" name="app_apk_sha256" value="<?= e($settings['app_apk_sha256'] ?? '') ?>" dir="ltr"></div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= e($t['save_set']) ?></button>
    </form>

    <div class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['sec_t']) ?></h2>
        <p class="qn-muted"><?= e($t['sec_d']) ?></p>
        <div class="qn-actions-inline qn-mb-16">
            <form method="post" action="<?= e($router->route('admin.maintenance.run')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--primary qn-btn--sm"><?= e($t['run_m']) ?></button>
            </form>
            <form method="post" action="<?= e($router->route('admin.mfa.setup')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($t['gen_mfa']) ?></button>
            </form>
        </div>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th><?= $isAr ? 'المهمة' : 'Job' ?></th><th><?= $isAr ? 'الحالة' : 'Status' ?></th><th><?= $isAr ? 'آخر تشغيل' : 'Last Run' ?></th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $j): ?>
                    <tr><td dir="ltr"><?= e((string) $j['job_name']) ?></td><td><?= e((string) $j['last_status']) ?></td><td dir="ltr"><?= e((string) ($j['last_run_at'] ?? 'never')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<h2 style="font-size:1.08rem; margin:0 0 10px;"><?= e($t['plans_t']) ?></h2>
<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th><?= e($t['p_name']) ?></th><th><?= e($t['p_price']) ?></th><th><?= e($t['p_qr']) ?></th><th><?= e($t['p_q']) ?></th><th><?= e($t['p_feat']) ?></th><th><?= e($t['p_save']) ?></th></tr></thead>
        <tbody>
        <?php foreach ($plans as $plan): ?>
            <tr>
                <form method="post" action="<?= e($router->route('admin.plans.update', ['id' => (int) $plan['id']])) ?>">
                    <?= $csrf->inputField() ?>
                    <td><input class="qn-input" style="min-width:110px;" name="name" value="<?= e((string) $plan['name']) ?>"></td>
                    <td><input class="qn-input" style="min-width:95px;" type="number" step="0.01" name="price" value="<?= e((string) $plan['price']) ?>"></td>
                    <td><input class="qn-input" style="min-width:80px;" type="number" name="active_qr_limit" value="<?= (int) $plan['active_qr_limit'] ?>"></td>
                    <td>
                        <input class="qn-input" style="min-width:85px;" type="number" name="storage_limit_mb" value="<?= (int) round(((int) $plan['storage_limit_bytes']) / 1048576) ?>">
                        <input type="hidden" name="retention_days" value="<?= (int) ($plan['retention_days'] ?? 15) ?>">
                    </td>
                    <td style="font-size:0.78rem; white-space:nowrap;">
                        <label class="qn-checkbox"><input type="checkbox" name="dynamic_qr_enabled" value="1" <?= !empty($plan['dynamic_qr_enabled']) ? 'checked' : '' ?>> Dyn</label>
                        <label class="qn-checkbox"><input type="checkbox" name="analytics_enabled" value="1" <?= !empty($plan['analytics_enabled']) ? 'checked' : '' ?>> Stats</label>
                        <label class="qn-checkbox"><input type="checkbox" name="svg_pdf_export_enabled" value="1" <?= !empty($plan['svg_pdf_export_enabled']) ? 'checked' : '' ?>> SVG/PDF</label>
                        <label class="qn-checkbox"><input type="checkbox" name="active" value="1" <?= !empty($plan['active']) ? 'checked' : '' ?>> On</label>
                    </td>
                    <td><button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($t['p_save']) ?></button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <div>
        <h2 style="font-size:1.05rem; margin:0 0 10px;"><?= e($t['tk_t']) ?></h2>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th><?= $isAr ? 'التذكرة' : 'Ticket' ?></th><th><?= $isAr ? 'الحالة' : 'Status' ?></th><th><?= $isAr ? 'الرد' : 'Reply' ?></th></tr></thead>
                <tbody>
                <?php if (empty($tickets)): ?><tr><td colspan="3" class="qn-empty"><?= $isAr ? 'لا توجد تذاكر مفتوحة.' : 'No open tickets.' ?></td></tr>
                <?php else: foreach ($tickets as $tk): ?>
                    <tr>
                        <td><strong><?= e((string) $tk['subject']) ?></strong><br><small class="qn-muted" dir="ltr"><?= e((string) $tk['user_email']) ?></small></td>
                        <td><?= e((string) $tk['status']) ?></td>
                        <td>
                            <form method="post" action="<?= e($router->route('admin.tickets.reply', ['id' => (int) $tk['id']])) ?>" class="qn-actions-inline">
                                <?= $csrf->inputField() ?>
                                <input class="qn-input" style="max-width:150px; min-height:34px; padding:4px 8px;" name="admin_reply" placeholder="<?= $isAr ? 'اكتب ردك...' : 'Reply...' ?>" required>
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= $isAr ? 'حل' : 'Resolve' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div>
        <h2 style="font-size:1.05rem; margin:0 0 10px;"><?= e($t['cm_t']) ?></h2>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th><?= $isAr ? 'الرسالة' : 'Message' ?></th><th><?= $isAr ? 'المرسل' : 'From' ?></th><th><?= $isAr ? 'التاريخ' : 'Date' ?></th></tr></thead>
                <tbody>
                <?php if (empty($contactMessages)): ?><tr><td colspan="3" class="qn-empty"><?= $isAr ? 'لا توجد رسائل.' : 'No contact messages.' ?></td></tr>
                <?php else: foreach ($contactMessages as $cm): ?>
                    <tr>
                        <td><strong><?= e((string) $cm['subject']) ?></strong><br><small class="qn-muted"><?= e(mb_substr((string) $cm['message'], 0, 80, 'UTF-8')) ?></small></td>
                        <td dir="ltr"><?= e((string) $cm['email']) ?></td>
                        <td dir="ltr"><?= e(substr((string) $cm['created_at'], 0, 10)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<h2 style="font-size:1.05rem; margin:0 0 10px;"><?= e($t['au_t']) ?></h2>
<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th><?= $isAr ? 'الإجراء' : 'Action' ?></th><th><?= $isAr ? 'المنفّذ' : 'Actor' ?></th><th><?= $isAr ? 'الكيان' : 'Entity' ?></th><th><?= $isAr ? 'التفاصيل' : 'Details' ?></th><th><?= $isAr ? 'الوقت (UTC)' : 'Time' ?></th></tr></thead>
        <tbody>
        <?php foreach ($auditLogs as $log): ?>
            <tr>
                <td><code dir="ltr"><?= e((string) $log['action']) ?></code></td>
                <td dir="ltr"><?= e((string) ($log['actor_email'] ?? 'system')) ?></td>
                <td dir="ltr"><?= e((string) $log['entity_type']) ?></td>
                <td><?= e((string) ($log['details'] ?? '')) ?></td>
                <td dir="ltr"><?= e((string) $log['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
