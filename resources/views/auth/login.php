<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var bool $isAdminLogin */
/** @var string|null $error */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$action = !empty($isAdminLogin) ? $router->route('admin.login.submit') : $router->route('login.submit');
?>
<section class="qn-card">
    <h1 class="qn-mt-0" style="font-size:1.35rem;"><?= !empty($isAdminLogin) ? 'Administrator Sign In' : e($translator->trans('site.login_title')) ?></h1>
    <?php if (!empty($error)): ?>
        <?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <?= $view->component('alert', ['type' => 'success', 'title' => 'Notice', 'message' => $success]) ?>
    <?php endif; ?>

    <form method="post" action="<?= e($action) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-group">
            <label class="qn-label" for="login-email"><?= e($translator->trans('site.email')) ?></label>
            <input id="login-email" class="qn-input" type="email" name="email" required autocomplete="email">
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="login-password"><?= e($translator->trans('site.password')) ?></label>
            <input id="login-password" class="qn-input" type="password" name="password" required autocomplete="current-password">
        </div>
        <?php if (empty($isAdminLogin)): ?>
            <div class="qn-form-group" style="display:flex; justify-content:space-between; align-items:center;">
                <label class="qn-checkbox"><input type="checkbox" name="remember" value="1"> <?= e($translator->trans('site.remember_me')) ?></label>
                <a href="<?= e($router->route('password.forgot')) ?>" style="font-size:0.86rem;"><?= e($translator->trans('site.forgot_password')) ?></a>
            </div>
        <?php endif; ?>
        <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= e($translator->trans('site.nav_login')) ?></button>
    </form>
    <?php if (empty($isAdminLogin)): ?>
        <p class="qn-muted qn-mt-16 qn-mb-0" style="text-align:center; font-size:0.9rem;">
            <a href="<?= e($router->route('register')) ?>"><?= e($translator->trans('site.nav_register')) ?></a>
        </p>
    <?php endif; ?>
</section>
