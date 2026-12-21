<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<section class="qn-card" style="max-width:680px; margin:0 auto;">
    <h1 class="qn-mt-0"><?= e($translator->trans('site.contact_title')) ?></h1>
    <?php if (!empty($success)): ?>
        <?= $view->component('alert', ['type' => 'success', 'title' => 'Sent', 'message' => $success]) ?>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?>
    <?php endif; ?>

    <form method="post" action="<?= e($router->route('contact.submit')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="c-name"><?= e($translator->trans('site.full_name')) ?></label>
                <input id="c-name" class="qn-input" type="text" name="full_name" required>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="c-email"><?= e($translator->trans('site.email')) ?></label>
                <input id="c-email" class="qn-input" type="email" name="email" required>
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="c-subject">Subject</label>
            <input id="c-subject" class="qn-input" type="text" name="subject" required>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="c-msg">Message</label>
            <textarea id="c-msg" class="qn-textarea" name="message" required minlength="10"></textarea>
        </div>
        <button type="submit" class="qn-btn qn-btn--primary"><?= e($translator->trans('site.contact_send')) ?></button>
    </form>
</section>
