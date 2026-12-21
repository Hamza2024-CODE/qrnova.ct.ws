<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $users */
/** @var string $search */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">User Administration</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Updated', 'message' => $success]) ?><?php endif; ?>

<form class="qn-card qn-mb-16" method="get" action="<?= e($router->route('admin.users')) ?>">
    <div class="qn-actions-inline">
        <input class="qn-input" style="max-width:340px;" type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name or email...">
        <button type="submit" class="qn-btn qn-btn--outline">Search</button>
    </div>
</form>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e((string) $u['full_name']) ?></strong><br><small class="qn-muted"><?= e((string) $u['email']) ?></small></td>
                <td><?= e((string) $u['role_slug']) ?></td>
                <td><?= $view->component('badge', ['label' => (string) $u['status'], 'variant' => $u['status'] === 'active' ? 'success' : 'danger']) ?></td>
                <td><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
                <td class="qn-actions-inline">
                    <?php if ((string) $u['role_slug'] !== 'super_admin'): ?>
                        <form method="post" action="<?= e($router->route('admin.users.status', ['id' => (int) $u['id']])) ?>">
                            <?= $csrf->inputField() ?>
                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('admin.users.role', ['id' => (int) $u['id']])) ?>" class="qn-actions-inline">
                            <?= $csrf->inputField() ?>
                            <select name="role_slug" class="qn-select" style="width:auto; min-height:34px; padding:4px 8px;">
                                <?php foreach (['free_user','premium_user','support_agent','admin'] as $rs): ?>
                                    <option value="<?= $rs ?>" <?= $u['role_slug'] === $rs ? 'selected' : '' ?>><?= $rs ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Set Role</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
