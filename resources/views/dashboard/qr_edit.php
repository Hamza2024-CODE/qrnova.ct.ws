<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<string, mixed> $qr */
/** @var array<string, mixed> $qrConfig */
/** @var string $previewSvg */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0">Edit QR Code</h1>
    <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.list')) ?>">Back to My QR Codes</a>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Saved', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-studio">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.qr.update', ['uuid' => $qr['public_uuid']])) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="edit-title">Title</label>
            <input id="edit-title" name="title" class="qn-input" type="text" value="<?= e((string) $qr['title']) ?>" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="edit-payload">Payload / Destination URL</label>
            <textarea id="edit-payload" name="payload" class="qn-textarea" required><?= e((string) ($qr['destination_url'] ?: $qr['payload'])) ?></textarea>
        </div>
        <div class="qn-form-row">
            <div class="qn-form-group"><label class="qn-label">Foreground</label><input class="qn-input" type="color" name="fg" value="<?= e((string) ($qrConfig['fg'] ?? '#1455A0')) ?>"></div>
            <div class="qn-form-group"><label class="qn-label">Background</label><input class="qn-input" type="color" name="bg" value="<?= e((string) ($qrConfig['bg'] ?? '#FFFFFF')) ?>"></div>
            <div class="qn-form-group"><label class="qn-label">Dot Style</label>
                <select class="qn-select" name="dot_style">
                    <?php foreach (['square', 'rounded', 'dots'] as $ds): ?>
                        <option value="<?= $ds ?>" <?= (($qrConfig['dot_style'] ?? 'square') === $ds) ? 'selected' : '' ?>><?= ucfirst($ds) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group"><label class="qn-label">Status</label>
                <select class="qn-select" name="status">
                    <option value="active" <?= ($qr['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                    <option value="disabled" <?= ($qr['status'] === 'disabled') ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label">Frame CTA Label</label>
            <input class="qn-input" type="text" name="frame" maxlength="28" value="<?= e((string) ($qrConfig['frame'] ?? '')) ?>">
        </div>
        <button type="submit" class="qn-btn qn-btn--primary">Save Changes</button>
    </form>

    <aside class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Current Preview</h2>
        <div class="qn-preview-box"><?= $previewSvg ?></div>
        <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'svg'])) ?>">SVG</a>
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'png'])) ?>">PNG</a>
            <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $qr['public_uuid'], 'format' => 'pdf'])) ?>">PDF</a>
        </div>
    </aside>
</div>
