<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $payments */
/** @var array<int, array<string, mixed>> $invoices */
/** @var string $statusFilter */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">BaridiMob Payment Verification Queue</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Done', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-tabs">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $val => $lbl): ?>
        <a class="qn-tab <?= $statusFilter === $val ? 'is-active' : '' ?>" href="<?= e($router->route('admin.payments')) ?><?= $val !== '' ? '?status=' . urlencode($val) : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="qn-table-wrap qn-mb-16">
    <table class="qn-table">
        <thead><tr><th>Order / User</th><th>Plan &amp; Amount</th><th>Tx Ref</th><th>Status</th><th>Review Action</th></tr></thead>
        <tbody>
        <?php if (empty($payments)): ?>
            <tr><td colspan="5" class="qn-empty">No payment records found.</td></tr>
        <?php else: foreach ($payments as $p): ?>
            <tr>
                <td><strong><?= e((string) $p['order_reference']) ?></strong><br><small class="qn-muted"><?= e((string) $p['user_email']) ?></small></td>
                <td><?= e((string) ($p['plan_name'] ?? '')) ?> — <?= number_format((float) $p['amount'], 2) ?> <?= e((string) $p['currency']) ?></td>
                <td><code><?= e((string) $p['transaction_reference']) ?></code></td>
                <td><?= $view->component('badge', ['label' => (string) $p['status'], 'variant' => $p['status'] === 'verified' ? 'success' : ($p['status'] === 'rejected' ? 'danger' : 'warning')]) ?></td>
                <td class="qn-actions-inline">
                    <?php if (in_array((string) $p['status'], ['pending', 'under_review'], true)): ?>
                        <form method="post" action="<?= e($router->route('admin.payments.approve', ['id' => (int) $p['id']])) ?>">
                            <?= $csrf->inputField() ?>
                            <button type="submit" class="qn-btn qn-btn--success qn-btn--sm" data-confirm="Approve this verified BaridiMob payment?">Approve</button>
                        </form>
                        <form method="post" action="<?= e($router->route('admin.payments.reject', ['id' => (int) $p['id']])) ?>" class="qn-actions-inline">
                            <?= $csrf->inputField() ?>
                            <input class="qn-input" style="max-width:150px; min-height:34px; padding:4px 8px;" name="rejection_reason" placeholder="Reason" required>
                            <button type="submit" class="qn-btn qn-btn--danger qn-btn--sm">Reject</button>
                        </form>
                    <?php else: ?>
                        <span class="qn-muted">Processed</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
