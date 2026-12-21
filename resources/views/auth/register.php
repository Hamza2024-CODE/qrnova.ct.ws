<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<section class="qn-card">
    <h1 class="qn-mt-0" style="font-size:1.35rem;"><?= e($translator->trans('site.register_title')) ?></h1>
    <?php if (!empty($error)): ?>
        <?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?>
    <?php endif; ?>

    <form method="post" action="<?= e($router->route('register.submit')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="reg-name"><?= e($translator->trans('site.full_name')) ?></label>
            <input id="reg-name" class="qn-input" type="text" name="full_name" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="reg-email"><?= e($translator->trans('site.email')) ?></label>
            <input id="reg-email" class="qn-input" type="email" name="email" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="reg-pass"><?= e($translator->trans('site.password')) ?></label>
            <input id="reg-pass" class="qn-input" type="password" name="password" minlength="8" required>
            <small class="qn-form-hint">Minimum 8 characters with letters and digits.</small>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="reg-pass2"><?= e($translator->trans('site.password_confirm')) ?></label>
            <input id="reg-pass2" class="qn-input" type="password" name="password_confirmation" minlength="8" required>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= e($translator->trans('site.nav_register')) ?></button>
    </form>
    <p class="qn-muted qn-mt-16 qn-mb-0" style="text-align:center; font-size:0.9rem;">
        <a href="<?= e($router->route('login')) ?>"><?= e($translator->trans('site.nav_login')) ?></a>
    </p>
</section>
