<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $items */
/** @var \App\Helpers\Paginator $paginator */
/** @var string $search */
/** @var string $statusFilter */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0">My QR Codes</h1>
    <a href="<?= e($router->route('dashboard.qr.studio')) ?>" class="qn-btn qn-btn--primary qn-btn--sm">Create New QR</a>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Done', 'message' => $success]) ?><?php endif; ?>

<form class="qn-card qn-mb-16" method="get" action="<?= e($router->route('dashboard.qr.list')) ?>">
    <div class="qn-form-row">
        <input class="qn-input" type="search" name="q" value="<?= e($search) ?>" placeholder="Search title, type, or payload...">
        <select class="qn-select" name="status">
            <option value="">All Statuses</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="disabled" <?= $statusFilter === 'disabled' ? 'selected' : '' ?>>Disabled</option>
        </select>
        <button type="submit" class="qn-btn qn-btn--outline">Filter</button>
    </div>
</form>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead>
            <tr><th>Title</th><th>Type</th><th>Mode</th><th>Scans</th><th>Status</th><th>Export</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="7" class="qn-empty">No QR codes yet. Create your first one in QR Studio.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $qr): ?>
                <tr>
                    <td><strong><?= e((string) $qr['title']) ?></strong><br><small class="qn-muted"><?= e(substr((string) $qr['public_uuid'], 0, 8)) ?></small></td>
                    <td><?= e(strtoupper((string) $qr['type'])) ?></td>
                    <td><?= !empty($qr['is_dynamic']) ? 'Dynamic' : 'Static' ?></td>
                    <td><?= (int) $qr['scan_count'] ?></td>
                    <td><?= $view->component('badge', ['label' => (string) $qr['status'], 'variant' => $qr['status'] === 'active' ? 'success' : 'warning']) ?></td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
                    </td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.edit', ['uuid' => $qr['public_uuid']])) ?>">Edit</a>
                        <form method="post" action="<?= e($router->route('dashboard.qr.duplicate', ['uuid' => $qr['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Duplicate</button>
                        </form>
                        <form method="post" action="<?= e($router->route('dashboard.qr.toggle', ['uuid' => $qr['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= $qr['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('dashboard.qr.delete', ['uuid' => $qr['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm" data-confirm="Delete this QR code?">Delete</button>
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
