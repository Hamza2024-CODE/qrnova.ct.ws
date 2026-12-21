<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $payments */
/** @var array<int, array<string, mixed>> $invoices */
/** @var string $statusFilter */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$t = [
    'title' => $isAr ? 'مراجعة وتأكيد مدفوعات بريدي موب' : ($isFr ? 'Vérification des paiements BaridiMob' : 'BaridiMob Payment Verification Queue'),
    'all' => $isAr ? 'الكل' : ($isFr ? 'Tous' : 'All'),
    'pend' => $isAr ? 'معلّق' : ($isFr ? 'En attente' : 'Pending'),
    'ver' => $isAr ? 'مؤكّد' : ($isFr ? 'Vérifié' : 'Verified'),
    'rej' => $isAr ? 'مرفوض' : ($isFr ? 'Rejeté' : 'Rejected'),
    'c_o' => $isAr ? 'الطلب / المستخدم' : ($isFr ? 'Commande / Utilisateur' : 'Order / User'),
    'c_p' => $isAr ? 'الخطة والمبلغ' : ($isFr ? 'Plan & Montant' : 'Plan & Amount'),
    'c_r' => $isAr ? 'مرجع المعاملة' : ($isFr ? 'Référence' : 'Tx Ref'),
    'c_s' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'c_a' => $isAr ? 'إجراء المراجعة' : ($isFr ? 'Décision' : 'Review Action'),
    'empty' => $isAr ? 'لا توجد طلبات دفع مطابقة.' : ($isFr ? 'Aucun paiement.' : 'No payment records found.'),
    'approve' => $isAr ? 'اعتماد وتفعيل' : ($isFr ? 'Approuver' : 'Approve'),
    'reject' => $isAr ? 'رفض' : ($isFr ? 'Rejeter' : 'Reject'),
    'reason' => $isAr ? 'سبب الرفض' : ($isFr ? 'Motif' : 'Reason'),
    'done' => $isAr ? 'تمت المعالجة' : ($isFr ? 'Traité' : 'Processed'),
];
?>
<h1 class="qn-mt-0"><?= e($t['title']) ?></h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $isAr ? 'تم' : 'Done', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $isAr ? 'خطأ' : 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-tabs">
    <?php foreach (['' => $t['all'], 'pending' => $t['pend'], 'verified' => $t['ver'], 'rejected' => $t['rej']] as $val => $lbl): ?>
        <a class="qn-tab <?= $statusFilter === $val ? 'is-active' : '' ?>" href="<?= e($router->route('admin.payments')) ?><?= $val !== '' ? '?status=' . urlencode($val) : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th><?= e($t['c_o']) ?></th><th><?= e($t['c_p']) ?></th><th><?= e($t['c_r']) ?></th><th><?= e($t['c_s']) ?></th><th><?= e($t['c_a']) ?></th></tr></thead>
        <tbody>
        <?php if (empty($payments)): ?>
            <tr><td colspan="5" class="qn-empty"><?= e($t['empty']) ?></td></tr>
        <?php else: foreach ($payments as $p): ?>
            <tr>
                <td><strong><?= e((string) $p['order_reference']) ?></strong><br><small class="qn-muted" dir="ltr"><?= e((string) $p['user_email']) ?></small></td>
                <td><?= e((string) ($p['plan_name'] ?? '')) ?> — <?= number_format((float) $p['amount'], 0) ?> <?= e((string) $p['currency']) ?></td>
                <td><code dir="ltr"><?= e((string) $p['transaction_reference']) ?></code></td>
                <td><?= $view->component('badge', ['label' => (string) $p['status'], 'variant' => $p['status'] === 'verified' ? 'success' : ($p['status'] === 'rejected' ? 'danger' : 'warning')]) ?></td>
                <td class="qn-actions-inline">
                    <?php if (in_array((string) $p['status'], ['pending', 'under_review'], true)): ?>
                        <form method="post" action="<?= e($router->route('admin.payments.approve', ['id' => (int) $p['id']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--success qn-btn--sm" data-confirm="Approve this verified BaridiMob payment?"><?= e($t['approve']) ?></button>
                        </form>
                        <form method="post" action="<?= e($router->route('admin.payments.reject', ['id' => (int) $p['id']])) ?>" class="qn-actions-inline">
                            <?= $csrf->inputField() ?>
                            <input class="qn-input" style="max-width:150px; min-height:34px; padding:4px 8px;" name="rejection_reason" placeholder="<?= e($t['reason']) ?>" required>
                            <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm"><?= e($t['reject']) ?></button>
                        </form>
                    <?php else: ?>
                        <span class="qn-muted"><?= e($t['done']) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
