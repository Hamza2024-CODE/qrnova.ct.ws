<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, string> $formats */
/** @var array<int, array<string, mixed>> $items */
/** @var string|null $previewSvg */
/** @var string|null $lastUuid */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">Barcode Studio</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Success', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-studio qn-mb-16">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.barcode.create')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="bc-format">Symbology</label>
                <select id="bc-format" name="format" class="qn-select">
                    <?php foreach ($formats as $fmt): ?>
                        <option value="<?= e($fmt) ?>"><?= e($fmt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-title">Title</label>
                <input id="bc-title" name="title" class="qn-input" type="text" placeholder="Product SKU" required>
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="bc-payload">Barcode Payload (checksum auto-calculated where applicable)</label>
            <input id="bc-payload" name="payload" class="qn-input" type="text" placeholder="e.g. 590123412345 or QRNOVA-2026" required>
        </div>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="bc-label">Top Label (optional)</label>
                <input id="bc-label" name="label" class="qn-input" type="text" placeholder="QRNova Store">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-height">Height (px)</label>
                <input id="bc-height" name="height" class="qn-input" type="number" min="30" max="200" value="80">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="bc-fg">Bar Color</label>
                <input id="bc-fg" name="fg" class="qn-input" type="color" value="#0F172A">
            </div>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary">Generate &amp; Save Barcode</button>
    </form>

    <aside class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Barcode Preview</h2>
        <div class="qn-preview-box">
            <?= !empty($previewSvg) ? $previewSvg : '<p class="qn-muted">Preview appears here after generation.</p>' ?>
        </div>
        <?php if (!empty($lastUuid)): ?>
            <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
                <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'svg'])) ?>">SVG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'png'])) ?>">PNG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $lastUuid, 'format' => 'pdf'])) ?>">PDF</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<section class="qn-card qn-mb-16">
    <h2 class="qn-mt-0" style="font-size:1.1rem;">Batch Barcode Generator (up to 50 lines)</h2>
    <form method="post" action="<?= e($router->route('dashboard.barcode.batch')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <select name="format" class="qn-select" style="max-width:220px;">
                <?php foreach ($formats as $fmt): ?><option value="<?= e($fmt) ?>"><?= e($fmt) ?></option><?php endforeach; ?>
            </select>
            <textarea name="batch_payloads" class="qn-textarea" placeholder="One barcode value per line..." required></textarea>
        </div>
        <button type="submit" class="qn-btn qn-btn--outline qn-mt-16">Generate Batch</button>
    </form>
</section>

<div class="qn-table-wrap">
    <table class="qn-table">
        <thead><tr><th>Title</th><th>Format</th><th>Payload</th><th>Exports</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="5" class="qn-empty">No barcodes saved yet.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $b): ?>
                <tr>
                    <td><strong><?= e((string) $b['title']) ?></strong></td>
                    <td><?= e((string) $b['format']) ?></td>
                    <td><code><?= e((string) $b['payload']) ?></code></td>
                    <td class="qn-actions-inline">
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
                        <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.barcode.export', ['uuid' => $b['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
                    </td>
                    <td>
                        <form method="post" action="<?= e($router->route('dashboard.barcode.delete', ['uuid' => $b['public_uuid']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm" data-confirm="Delete barcode?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
