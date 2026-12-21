<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $notifications */
/** @var array<int, array<string, mixed>> $tickets */
/** @var string|null $success */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0">Notifications &amp; Support</h1>
    <form method="post" action="<?= e($router->route('dashboard.notifications.read')) ?>">
        <?= $csrf->inputField() ?>
        <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm">Mark All Read</button>
    </form>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Done', 'message' => $success]) ?><?php endif; ?>

<div class="qn-grid qn-grid--2">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">In-App Notifications</h2>
        <?php if (empty($notifications)): ?><p class="qn-muted">No notifications yet.</p>
        <?php else: foreach ($notifications as $n): ?>
            <div class="qn-alert <?= empty($n['is_read']) ? 'qn-alert--info' : '' ?>">
                <strong class="qn-alert__title"><?= e((string) $n['title']) ?></strong>
                <p class="qn-alert__body"><?= e((string) $n['message']) ?></p>
            </div>
        <?php endforeach; endif; ?>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Open Support Ticket</h2>
        <form method="post" action="<?= e($router->route('dashboard.tickets.create')) ?>">
            <?= $csrf->inputField() ?>
            <div class="qn-form-group"><label class="qn-label">Subject</label><input class="qn-input" name="subject" required></div>
            <div class="qn-form-group"><label class="qn-label">Message</label><textarea class="qn-textarea" name="message" required></textarea></div>
            <button type="submit" class="qn-btn qn-btn--primary">Submit Ticket</button>
        </form>
    </section>
</div>
