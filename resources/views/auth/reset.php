<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string $token */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<section class="qn-card">
    <h1 class="qn-mt-0" style="font-size:1.3rem;">Reset Your Password</h1>
    <?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

    <form method="post" action="<?= e($router->route('password.reset.submit')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="rst-token">Reset Token</label>
            <input id="rst-token" name="token" class="qn-input" type="text" value="<?= e($token) ?>" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="rst-pass">New Password</label>
            <input id="rst-pass" name="password" class="qn-input" type="password" minlength="8" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="rst-pass2">Confirm New Password</label>
            <input id="rst-pass2" name="password_confirmation" class="qn-input" type="password" minlength="8" required>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block">Set New Password</button>
    </form>
</section>
