<?php
/** @var \App\Core\View $view */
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
?>
<h1 class="qn-mt-0">System Settings, MFA, Maintenance &amp; Audit Logs</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Done', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($mfaSetup)): ?>
    <div class="qn-alert qn-alert--warning">
        <strong class="qn-alert__title">Save TOTP Secret &amp; Recovery Codes Now</strong>
        <p class="qn-alert__body">Secret: <code><?= e((string) $mfaSetup['secret']) ?></code></p>
        <p class="qn-alert__body">Recovery Codes: <code><?= e(implode(', ', (array) $mfaSetup['recovery_codes'])) ?></code></p>
    </div>
<?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('admin.settings.save')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Platform &amp; BaridiMob Settings</h2>
        <div class="qn-form-group"><label class="qn-label">Platform Name</label><input class="qn-input" name="platform_name" value="<?= e($settings['platform_name'] ?? 'QRNova') ?>"></div>
        <div class="qn-form-group"><label class="qn-label">BaridiMob RIP</label><input class="qn-input" name="baridimob_rip" value="<?= e($settings['baridimob_rip'] ?? '') ?>"></div>
        <div class="qn-form-group"><label class="qn-label">Account Holder</label><input class="qn-input" name="baridimob_account_holder" value="<?= e($settings['baridimob_account_holder'] ?? '') ?>"></div>
        <div class="qn-form-group"><label class="qn-label">Payment Instructions</label><textarea class="qn-textarea" name="baridimob_instructions"><?= e($settings['baridimob_instructions'] ?? '') ?></textarea></div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label">Android APK External URL (GitHub Releases / HTTPS)</label><input class="qn-input" type="url" name="app_apk_url" value="<?= e($settings['app_apk_url'] ?? '') ?>" placeholder="https://github.com/.../app-release.apk"></div>
            <div class="qn-form-group"><label class="qn-label">APK Version</label><input class="qn-input" name="app_apk_version" value="<?= e($settings['app_apk_version'] ?? '1.0.0') ?>"></div>
        </div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label">APK Size</label><input class="qn-input" name="app_apk_size" value="<?= e($settings['app_apk_size'] ?? '61.6 MB') ?>"></div>
            <div class="qn-form-group"><label class="qn-label">APK SHA-256 (optional)</label><input class="qn-input" name="app_apk_sha256" value="<?= e($settings['app_apk_sha256'] ?? '') ?>"></div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary">Save Settings</button>
    </form>

    <div class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Security &amp; Manual Maintenance</h2>
        <p class="qn-muted">InfinityFree does not support Cron jobs. Run idempotent metadata cleanup explicitly here.</p>
        <div class="qn-actions-inline qn-mb-16">
            <form method="post" action="<?= e($router->route('admin.maintenance.run')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--primary qn-btn--sm">Run Metadata Cleanup</button>
            </form>
            <form method="post" action="<?= e($router->route('admin.mfa.setup')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Generate TOTP MFA</button>
            </form>
        </div>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th>Job</th><th>Status</th><th>Last Run</th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $j): ?>
                    <tr><td><?= e((string) $j['job_name']) ?></td><td><?= e((string) $j['last_status']) ?></td><td><?= e((string) ($j['last_run_at'] ?? 'never')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th>Subscription Plan</th><th>Price (DZD)</th><th>QR Limit</th><th>Quota (MB)</th><th>Save</th></tr></thead>
        <tbody>
        <?php foreach ($plans as $plan): ?>
            <tr>
                <form method="post" action="<?= e($router->route('admin.plans.update', ['id' => (int) $plan['id']])) ?>">
                    <?= $csrf->inputField() ?>
                    <td><input class="qn-input" name="name" value="<?= e((string) $plan['name']) ?>"></td>
                    <td><input class="qn-input" type="number" step="0.01" name="price" value="<?= e((string) $plan['price']) ?>"></td>
                    <td><input class="qn-input" type="number" name="active_qr_limit" value="<?= (int) $plan['active_qr_limit'] ?>"></td>
                    <td>
                        <input class="qn-input" type="number" name="storage_limit_mb" value="<?= (int) round(((int) $plan['storage_limit_bytes']) / 1048576) ?>">
                        <input type="hidden" name="retention_days" value="<?= (int) ($plan['retention_days'] ?? 15) ?>">
                        <input type="hidden" name="dynamic_qr_enabled" value="<?= !empty($plan['dynamic_qr_enabled']) ? '1' : '' ?>">
                        <input type="hidden" name="analytics_enabled" value="<?= !empty($plan['analytics_enabled']) ? '1' : '' ?>">
                        <input type="hidden" name="svg_pdf_export_enabled" value="<?= !empty($plan['svg_pdf_export_enabled']) ? '1' : '' ?>">
                        <input type="hidden" name="active" value="1">
                    </td>
                    <td><button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Update</button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>Support Ticket</th><th>Status</th><th>Reply</th></tr></thead>
            <tbody>
            <?php if (empty($tickets)): ?><tr><td colspan="3" class="qn-empty">No open tickets.</td></tr>
            <?php else: foreach ($tickets as $tk): ?>
                <tr>
                    <td><strong><?= e((string) $tk['subject']) ?></strong><br><small class="qn-muted"><?= e((string) $tk['user_email']) ?></small></td>
                    <td><?= e((string) $tk['status']) ?></td>
                    <td>
                        <form method="post" action="<?= e($router->route('admin.tickets.reply', ['id' => (int) $tk['id']])) ?>" class="qn-actions-inline">
                            <?= $csrf->inputField() ?>
                            <input class="qn-input" style="max-width:160px; min-height:34px; padding:4px 8px;" name="admin_reply" placeholder="Reply..." required>
                            <input type="hidden" name="status" value="resolved">
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Resolve</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>Contact Message</th><th>From</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (empty($contactMessages)): ?><tr><td colspan="3" class="qn-empty">No contact messages.</td></tr>
            <?php else: foreach ($contactMessages as $cm): ?>
                <tr>
                    <td><strong><?= e((string) $cm['subject']) ?></strong><br><small class="qn-muted"><?= e(mb_substr((string) $cm['message'], 0, 80, 'UTF-8')) ?></small></td>
                    <td><?= e((string) $cm['email']) ?></td>
                    <td><?= e(substr((string) $cm['created_at'], 0, 10)) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th>Action</th><th>Actor</th><th>Entity</th><th>Details</th><th>Time (UTC)</th></tr></thead>
        <tbody>
        <?php foreach ($auditLogs as $log): ?>
            <tr>
                <td><code><?= e((string) $log['action']) ?></code></td>
                <td><?= e((string) ($log['actor_email'] ?? 'system')) ?></td>
                <td><?= e((string) $log['entity_type']) ?></td>
                <td><?= e((string) ($log['details'] ?? '')) ?></td>
                <td><?= e((string) $log['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
