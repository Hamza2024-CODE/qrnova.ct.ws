<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<section class="qn-card">
    <h1 class="qn-mt-0" style="font-size:1.3rem;">Two-Factor Verification (Admin)</h1>
    <p class="qn-muted">Enter the 6-digit code from your authenticator app or a single-use recovery code.</p>
    <?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

    <form method="post" action="<?= e($router->route('admin.mfa.verify.submit')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="mfa-code">TOTP or Recovery Code</label>
            <input id="mfa-code" name="code" class="qn-input" type="text" required autocomplete="one-time-code" placeholder="123456 or ABCD-1234">
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block">Verify &amp; Continue</button>
    </form>
</section>
