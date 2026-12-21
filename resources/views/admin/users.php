<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $users */
/** @var string $search */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'إدارة المستخدمين والصلاحيات' : ($isFr ? 'Gestion des utilisateurs & rôles' : 'User Administration'),
    'upd' => $isAr ? 'تم التحديث' : ($isFr ? 'Mis à jour' : 'Updated'),
    'ph' => $isAr ? 'ابحث بالاسم أو البريد الإلكتروني...' : ($isFr ? 'Rechercher par nom ou e-mail...' : 'Search by name or email...'),
    'btn' => $isAr ? 'بحث' : ($isFr ? 'Rechercher' : 'Search'),
    'c_u' => $isAr ? 'المستخدم' : ($isFr ? 'Utilisateur' : 'User'),
    'c_r' => $isAr ? 'الدور' : ($isFr ? 'Rôle' : 'Role'),
    'c_s' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'c_j' => $isAr ? 'تاريخ التسجيل' : ($isFr ? 'Inscrit le' : 'Joined'),
    'c_a' => $isAr ? 'إجراءات' : ($isFr ? 'Action' : 'Action'),
    'sus' => $isAr ? 'تعليق' : ($isFr ? 'Suspendre' : 'Suspend'),
    'act' => $isAr ? 'تفعيل' : ($isFr ? 'Activer' : 'Activate'),
    'set' => $isAr ? 'تغيير الدور' : ($isFr ? 'Définir' : 'Set Role'),
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['upd'], 'message' => $success]) ?><?php endif; ?>

<form class="qn-card qn-mb-16" method="get" action="<?= e($router->route('admin.users')) ?>">
    <div class="qn-actions-inline">
        <input class="qn-input" style="max-width:340px;" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e($t['ph']) ?>">
        <button type="submit" class="qn-btn qn-btn--outline"><?= e($t['btn']) ?></button>
    </div>
</form>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th><?= e($t['c_u']) ?></th><th><?= e($t['c_r']) ?></th><th><?= e($t['c_s']) ?></th><th><?= e($t['c_j']) ?></th><th><?= e($t['c_a']) ?></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e((string) $u['full_name']) ?></strong><br><small class="qn-muted" dir="ltr"><?= e((string) $u['email']) ?></small></td>
                <td><span class="qn-badge qn-badge--primary"><?= e((string) $u['role_slug']) ?></span></td>
                <td><?= $view->component('badge', ['label' => (string) $u['status'], 'variant' => $u['status'] === 'active' ? 'success' : 'danger']) ?></td>
                <td dir="ltr"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
                <td class="qn-actions-inline">
                    <?php if ((string) $u['role_slug'] !== 'super_admin'): ?>
                        <form method="post" action="<?= e($router->route('admin.users.status', ['id' => (int) $u['id']])) ?>">
                            <?= $csrf->inputField() ?>
                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= $u['status'] === 'active' ? e($t['sus']) : e($t['act']) ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('admin.users.role', ['id' => (int) $u['id']])) ?>" class="qn-actions-inline">
                            <?= $csrf->inputField() ?>
                            <select name="role_slug" class="qn-select" style="width:auto; min-height:34px; padding:4px 8px;">
                                <?php foreach (['free_user','premium_user','support_agent','admin'] as $rs): ?>
                                    <option value="<?= $rs ?>" <?= $u['role_slug'] === $rs ? 'selected' : '' ?>><?= $rs ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($t['set']) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
