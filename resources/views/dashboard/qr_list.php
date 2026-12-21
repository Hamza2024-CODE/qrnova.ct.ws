<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $items */
/** @var \App\Helpers\Paginator $paginator */
/** @var string $search */
/** @var string $statusFilter */
/** @var string|null $success */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'رموز QR الخاصة بي' : ($isFr ? 'Mes QR Codes' : 'My QR Codes'),
    'new' => $isAr ? 'إنشاء رمز QR جديد' : ($isFr ? 'Nouveau QR Code' : 'Create New QR'),
    'done' => $isAr ? 'تم' : ($isFr ? 'Fait' : 'Done'),
    'search' => $isAr ? 'ابحث بالعنوان أو النوع أو المحتوى...' : ($isFr ? 'Rechercher par titre, type ou contenu...' : 'Search title, type, or payload...'),
    'all' => $isAr ? 'كل الحالات' : ($isFr ? 'Tous les statuts' : 'All Statuses'),
    'active' => $isAr ? 'نشط' : ($isFr ? 'Actif' : 'Active'),
    'disabled' => $isAr ? 'معطّل' : ($isFr ? 'Désactivé' : 'Disabled'),
    'filter' => $isAr ? 'تصفية' : ($isFr ? 'Filtrer' : 'Filter'),
    'c_title' => $isAr ? 'العنوان' : ($isFr ? 'Titre' : 'Title'),
    'c_type' => $isAr ? 'النوع' : ($isFr ? 'Type' : 'Type'),
    'c_mode' => $isAr ? 'النمط' : ($isFr ? 'Mode' : 'Mode'),
    'c_scans' => $isAr ? 'المسح' : ($isFr ? 'Scans' : 'Scans'),
    'c_status' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'c_exp' => $isAr ? 'التصدير' : ($isFr ? 'Export' : 'Export'),
    'c_act' => $isAr ? 'إجراءات' : ($isFr ? 'Actions' : 'Actions'),
    'empty' => $isAr ? 'لا توجد رموز QR بعد. أنشئ أول رمز من استوديو QR.' : ($isFr ? 'Aucun QR Code pour le moment.' : 'No QR codes yet. Create your first one in QR Studio.'),
    'dyn' => $isAr ? 'ديناميكي' : ($isFr ? 'Dynamique' : 'Dynamic'),
    'stat' => $isAr ? 'ثابت' : ($isFr ? 'Statique' : 'Static'),
    'edit' => $isAr ? 'تعديل' : ($isFr ? 'Modifier' : 'Edit'),
    'dup' => $isAr ? 'نسخ' : ($isFr ? 'Dupliquer' : 'Duplicate'),
    'dis' => $isAr ? 'تعطيل' : ($isFr ? 'Désactiver' : 'Disable'),
    'ena' => $isAr ? 'تفعيل' : ($isFr ? 'Activer' : 'Enable'),
    'del' => $isAr ? 'حذف' : ($isFr ? 'Supprimer' : 'Delete'),
    'del_cfm' => $isAr ? 'هل تريد حذف رمز الـ QR هذا؟' : 'Delete this QR code?',
];
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0"><?= e($t['title']) ?></h1>
    <a href="<?= e($router->route('dashboard.qr.studio')) ?>" class="qn-btn qn-btn--primary qn-btn--sm"><?= Icon::svg('plus', 15) ?> <?= e($t['new']) ?></a>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['done'], 'message' => $success]) ?><?php endif; ?>

<form class="qn-card qn-mb-16" method="get" action="<?= e($router->route('dashboard.qr.list')) ?>">
    <div class="qn-form-row" style="grid-template-columns: 1.5fr 0.7fr auto;">
        <input class="qn-input" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e($t['search']) ?>">
        <select class="qn-select" name="status">
            <option value=""><?= e($t['all']) ?></option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= e($t['active']) ?></option>
            <option value="disabled" <?= $statusFilter === 'disabled' ? 'selected' : '' ?>><?= e($t['disabled']) ?></option>
        </select>
        <button type="submit" class="qn-btn qn-btn--outline"><?= e($t['filter']) ?></button>
    </div>
</form>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead>
            <tr><th><?= e($t['c_title']) ?></th><th><?= e($t['c_type']) ?></th><th><?= e($t['c_mode']) ?></th><th><?= e($t['c_scans']) ?></th><th><?= e($t['c_status']) ?></th><th><?= e($t['c_exp']) ?></th><th><?= e($t['c_act']) ?></th></tr>
        </thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="7" class="qn-empty"><?= e($t['empty']) ?></td></tr>
        <?php else: ?>
            <?php foreach ($items as $qr): ?>
                <tr>
                    <td><strong><?= e((string) $qr['title']) ?></strong><br><small class="qn-muted" dir="ltr"><?= e(substr((string) $qr['public_uuid'], 0, 8)) ?></small></td>
                    <td><?= e(strtoupper((string) $qr['type'])) ?></td>
                    <td><?= !empty($qr['is_dynamic']) ? e($t['dyn']) : e($t['stat']) ?></td>
                    <td><?= (int) $qr['scan_count'] ?></td>
                    <td><?= $view->component('badge', ['label' => $qr['status'] === 'active' ? $t['active'] : $t['disabled'], 'variant' => $qr['status'] === 'active' ? 'success' : 'warning']) ?></td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
                    </td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.edit', ['uuid' => $qr['public_uuid']])) ?>"><?= e($t['edit']) ?></a>
                        <form method="post" action="<?= e($router->route('dashboard.qr.duplicate', ['uuid' => $qr['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= e($t['dup']) ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('dashboard.qr.toggle', ['uuid' => $qr['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= $qr['status'] === 'active' ? e($t['dis']) : e($t['ena']) ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('dashboard.qr.delete', ['uuid' => $qr['public_uuid']])) ?>">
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

<?php if ($paginator->totalPages() > 1): ?>
    <nav class="qn-pagination">
        <?php foreach ($paginator->pages() as $p): ?>
            <a class="qn-page-link <?= $p === $paginator->currentPage() ? 'is-active' : '' ?>" href="?page=<?= $p ?>&amp;q=<?= urlencode($search) ?>"><?= $p ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
