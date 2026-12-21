<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<string, mixed>|null $user */
/** @var array<int, array<string, mixed>> $sessions */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">Profile &amp; Security</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Saved', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.profile.update')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Personal Information</h2>
        <div class="qn-form-group"><label class="qn-label">Full Name</label><input class="qn-input" name="full_name" value="<?= e((string) ($user['full_name'] ?? '')) ?>" required></div>
        <div class="qn-form-group"><label class="qn-label">Phone</label><input class="qn-input" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>"></div>
        <div class="qn-form-group"><label class="qn-label">Company</label><input class="qn-input" name="company_name" value="<?= e((string) ($user['company_name'] ?? '')) ?>"></div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label">Language</label>
                <select class="qn-select" name="locale">
                    <?php foreach (['ar' => 'Arabic', 'fr' => 'French', 'en' => 'English'] as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (($user['locale'] ?? 'ar') === $k) ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group"><label class="qn-label">Theme</label>
                <select class="qn-select" name="theme">
                    <option value="light" <?= (($user['theme'] ?? 'light') === 'light') ? 'selected' : '' ?>>Light</option>
                    <option value="dark" <?= (($user['theme'] ?? 'light') === 'dark') ? 'selected' : '' ?>>Dark</option>
                </select>
            </div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary">Save Profile</button>
    </form>

    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.profile.password')) ?>">
        <?= $csrf->inputField() ?>
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Change Password</h2>
        <div class="qn-form-group"><label class="qn-label">Current Password</label><input class="qn-input" type="password" name="current_password" required></div>
        <div class="qn-form-group"><label class="qn-label">New Password</label><input class="qn-input" type="password" name="new_password" minlength="8" required></div>
        <button type="submit" class="qn-btn qn-btn--outline">Update Password</button>
    </form>
</div>

<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th>Session Type</th><th>Device / Agent</th><th>Created UTC</th><th>Expires UTC</th></tr></thead>
        <tbody>
        <?php foreach ($sessions as $s): ?>
            <tr>
                <td><?= e((string) $s['session_type']) ?></td>
                <td><?= e(substr((string) ($s['user_agent'] ?? ''), 0, 80)) ?></td>
                <td><?= e((string) $s['created_at']) ?></td>
                <td><?= e((string) $s['expires_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="qn-card">
    <h2 class="qn-mt-0" style="font-size:1.05rem; color:var(--qn-danger);">Account Deletion Request</h2>
    <p class="qn-muted">Submitting a request flags your account for administrator review without immediately destroying audit/billing records.</p>
    <form method="post" action="<?= e($router->route('dashboard.profile.delete_request')) ?>">
        <?= $csrf->inputField() ?>
        <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm" data-confirm="Request deletion of your QRNova account?">Request Account Deletion</button>
    </form>
</div>
