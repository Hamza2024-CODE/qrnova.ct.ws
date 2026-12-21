<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, string> $types */
/** @var array<int, array<string, mixed>> $templates */
/** @var array<string, mixed> $entitlements */
/** @var string|null $previewSvg */
/** @var string|null $lastUuid */
/** @var string|null $contrastWarning */
/** @var string|null $success */
/** @var string|null $error */
use App\Helpers\Icon;
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">QR Studio</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Success', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>
<?php if (!empty($contrastWarning)): ?><?= $view->component('alert', ['type' => 'warning', 'title' => 'Contrast Warning', 'message' => $contrastWarning]) ?><?php endif; ?>

<div class="qn-studio">
    <form class="qn-card" method="post" action="<?= e($router->route('dashboard.qr.create')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-type">QR Type</label>
                <select id="qr-type" name="type" class="qn-select">
                    <?php foreach ($types as $t): ?>
                        <option value="<?= e($t) ?>"><?= e(strtoupper($t)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-title">Title</label>
                <input id="qr-title" name="title" class="qn-input" type="text" placeholder="My Business Card QR" required>
            </div>
        </div>

        <div class="qn-form-group">
            <label class="qn-label" for="qr-url">Destination URL (URL / PDF / Image / Video / Menu / App / Social)</label>
            <input id="qr-url" name="url" class="qn-input" type="url" placeholder="https://example.com">
            <small class="qn-form-hint">File-type QR codes link to external permitted URLs (file hosting is disabled on InfinityFree).</small>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="qr-content">Plain Text / Content (for TEXT type)</label>
            <textarea id="qr-content" name="content" class="qn-textarea" placeholder="Optional plain text content"></textarea>
        </div>

        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-phone">Phone / WhatsApp / SMS</label>
                <input id="qr-phone" name="phone" class="qn-input" type="text" placeholder="+213555000000">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-email">Email (for EMAIL / vCard)</label>
                <input id="qr-email" name="email" class="qn-input" type="email" placeholder="contact@example.com">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-ssid">Wi-Fi SSID</label>
                <input id="qr-ssid" name="ssid" class="qn-input" type="text" placeholder="GuestWiFi">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-wpass">Wi-Fi Password</label>
                <input id="qr-wpass" name="wifi_password" class="qn-input" type="text">
            </div>
        </div>

        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-fg">Foreground Color</label>
                <input id="qr-fg" name="fg" class="qn-input" type="color" value="#1455A0">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-bg">Background Color</label>
                <input id="qr-bg" name="bg" class="qn-input" type="color" value="#FFFFFF">
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-ec">Error Correction</label>
                <select id="qr-ec" name="ec" class="qn-select">
                    <option value="L">L (7%)</option>
                    <option value="M" selected>M (15%)</option>
                    <option value="Q">Q (25%)</option>
                    <option value="H">H (30%)</option>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="qr-dot">Dot Style</label>
                <select id="qr-dot" name="dot_style" class="qn-select">
                    <option value="square">Square</option>
                    <option value="rounded">Rounded</option>
                    <option value="dots">Dots</option>
                </select>
            </div>
        </div>

        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="qr-frame">Frame CTA Label (optional)</label>
                <input id="qr-frame" name="frame" class="qn-input" type="text" maxlength="28" placeholder="SCAN ME">
            </div>
            <div class="qn-form-group" style="display:flex; align-items:flex-end; padding-bottom:10px;">
                <label class="qn-checkbox">
                    <input type="checkbox" name="is_dynamic" value="1" <?= empty($entitlements['dynamic_qr_enabled']) ? 'disabled' : '' ?>>
                    Dynamic QR (trackable redirect)
                </label>
            </div>
        </div>

        <button type="submit" class="qn-btn qn-btn--primary"><?= Icon::svg('qr', 18) ?> Generate &amp; Save QR</button>

        <?php if (!empty($templates)): ?>
            <div class="qn-mt-16">
                <span class="qn-label">Quick Style Templates</span>
                <div class="qn-actions-inline">
                    <?php foreach ($templates as $tpl): ?>
                        <?php $cfg = json_decode((string) ($tpl['qr_configuration'] ?? '{}'), true) ?: []; ?>
                        <button type="button" class="qn-btn qn-btn--outline qn-btn--sm"
                            data-qr-tpl-fg="<?= e((string) ($cfg['fg'] ?? '#1455A0')) ?>"
                            data-qr-tpl-bg="<?= e((string) ($cfg['bg'] ?? '#FFFFFF')) ?>"
                            data-qr-tpl-dot="<?= e((string) ($cfg['dot_style'] ?? 'square')) ?>"
                            data-qr-tpl-ec="<?= e((string) ($cfg['ec'] ?? 'M')) ?>"
                            data-qr-tpl-frame="<?= e((string) ($cfg['frame'] ?? '')) ?>"
                            onclick="document.getElementById('qr-fg').value=this.dataset.qrTplFg;document.getElementById('qr-bg').value=this.dataset.qrTplBg;document.getElementById('qr-dot').value=this.dataset.qrTplDot;document.getElementById('qr-ec').value=this.dataset.qrTplEc;document.getElementById('qr-frame').value=this.dataset.qrTplFrame;">
                            <?= e((string) $tpl['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </form>

    <aside class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Live Output Preview</h2>
        <div class="qn-preview-box">
            <?php if (!empty($previewSvg)): ?>
                <?= $previewSvg ?>
            <?php else: ?>
                <p class="qn-muted">Fill in the form and submit to generate a real scannable QR Code (SVG, PNG, PDF).</p>
            <?php endif; ?>
        </div>
        <?php if (!empty($lastUuid)): ?>
            <div class="qn-actions-inline qn-mt-16" style="justify-content:center;">
                <a class="qn-btn qn-btn--primary qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'svg'])) ?>"><?= Icon::svg('download', 14) ?> SVG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'png'])) ?>"><?= Icon::svg('download', 14) ?> PNG</a>
                <a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.qr.export', ['uuid' => $lastUuid, 'format' => 'pdf'])) ?>"><?= Icon::svg('download', 14) ?> PDF</a>
            </div>
        <?php endif; ?>
    </aside>
</div>
