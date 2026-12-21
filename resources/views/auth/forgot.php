<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string|null $success */
/** @var string|null $resetToken */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<section class="qn-card">
    <h1 class="qn-mt-0" style="font-size:1.35rem;"><?= e($translator->trans('site.forgot_password')) ?></h1>
    <?php if (!empty($success)): ?>
        <?= $view->component('alert', ['type' => 'success', 'title' => 'Request Received', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($resetToken)): ?>
        <div class="qn-alert qn-alert--warning">
            <strong class="qn-alert__title">Debug Mode Reset Token</strong>
            <code><?= e($resetToken) ?></code>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($router->route('password.forgot.submit')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="fp-email"><?= e($translator->trans('site.email')) ?></label>
            <input id="fp-email" class="qn-input" type="email" name="email" required>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block">Request Reset Link</button>
    </form>
    <p class="qn-mt-16 qn-mb-0" style="text-align:center;">
        <a href="<?= e($router->route('login')) ?>"><?= e($translator->trans('site.nav_login')) ?></a>
    </p>
</section>
