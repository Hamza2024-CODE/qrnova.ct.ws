<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $notifications */
/** @var array<int, array<string, mixed>> $tickets */
/** @var string|null $success */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'الإشعارات والدعم الفني' : ($isFr ? 'Notifications & Support' : 'Notifications & Support'),
    'mark' => $isAr ? 'تحديد الكل كمقروء' : ($isFr ? 'Tout marquer lu' : 'Mark All Read'),
    'done' => $isAr ? 'تم' : ($isFr ? 'Fait' : 'Done'),
    'in_app' => $isAr ? 'الإشعارات' : ($isFr ? 'Notifications' : 'In-App Notifications'),
    'no_notif' => $isAr ? 'لا توجد إشعارات بعد.' : ($isFr ? 'Aucune notification.' : 'No notifications yet.'),
    'open_t' => $isAr ? 'فتح تذكرة دعم فني' : ($isFr ? 'Ouvrir un ticket' : 'Open Support Ticket'),
    'subj' => $isAr ? 'الموضوع' : ($isFr ? 'Objet' : 'Subject'),
    'msg' => $isAr ? 'الرسالة' : ($isFr ? 'Message' : 'Message'),
    'send' => $isAr ? 'إرسال التذكرة' : ($isFr ? 'Envoyer le ticket' : 'Submit Ticket'),
    'my_tk' => $isAr ? 'تذاكري السابقة' : ($isFr ? 'Mes tickets' : 'My Support Tickets'),
    'reply' => $isAr ? 'رد الإدارة' : ($isFr ? 'Réponse admin' : 'Admin Reply'),
];
?>
<div class="qn-section__head">
    <h1 class="qn-mt-0 qn-mb-0"><?= e($t['title']) ?></h1>
    <form method="post" action="<?= e($router->route('dashboard.notifications.read')) ?>">
        <?= $csrf->inputField() ?>
        <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm"><?= Icon::svg('check', 15) ?> <?= e($t['mark']) ?></button>
    </form>
</div>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $t['done'], 'message' => $success]) ?><?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['in_app']) ?></h2>
        <?php if (empty($notifications)): ?><p class="qn-muted qn-mb-0"><?= e($t['no_notif']) ?></p>
        <?php else: foreach ($notifications as $n): ?>
            <div class="qn-alert <?= empty($n['is_read']) ? 'qn-alert--info' : '' ?>">
                <strong class="qn-alert__title"><?= e((string) $n['title']) ?></strong>
                <p class="qn-alert__body"><?= e((string) $n['message']) ?></p>
            </div>
        <?php endforeach; endif; ?>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['open_t']) ?></h2>
        <form method="post" action="<?= e($router->route('dashboard.tickets.create')) ?>">
            <?= $csrf->inputField() ?>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['subj']) ?></label><input class="qn-input" name="subject" required></div>
            <div class="qn-form-group"><label class="qn-label"><?= e($t['msg']) ?></label><textarea class="qn-textarea" name="message" required></textarea></div>
            <button type="submit" class="qn-btn qn-btn--primary qn-btn--block"><?= Icon::svg('mail', 16) ?> <?= e($t['send']) ?></button>
        </form>
    </section>
</div>

<?php if (!empty($tickets)): ?>
    <h2 style="font-size:1.05rem; margin:0 0 10px;"><?= e($t['my_tk']) ?></h2>
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>#</th><th><?= e($t['subj']) ?></th><th><?= e($isAr ? 'الحالة' : 'Status') ?></th><th><?= e($t['reply']) ?></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $tk): ?>
                <tr>
                    <td dir="ltr"><?= e((string) $tk['ticket_ref']) ?></td>
                    <td><strong><?= e((string) $tk['subject']) ?></strong></td>
                    <td><?= $view->component('badge', ['label' => (string) $tk['status'], 'variant' => $tk['status'] === 'resolved' ? 'success' : 'warning']) ?></td>
                    <td><?= e((string) ($tk['admin_reply'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
