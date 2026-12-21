<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var array<int, array<string, mixed>> $plans */
/** @var array<string, mixed> $activeSub */
/** @var array<int, array<string, mixed>> $payments */
/** @var array<int, array<string, mixed>> $invoices */
/** @var string $baridimobRip */
/** @var string $baridimobHolder */
/** @var string $baridimobInstructions */
/** @var string|null $success */
/** @var string|null $error */
$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
?>
<h1 class="qn-mt-0">Plans, BaridiMob Payments &amp; Invoices</h1>
<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => 'Submitted', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => 'Error', 'message' => $error]) ?><?php endif; ?>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Current Active Plan</h2>
        <p>Plan: <strong><?= e((string) ($activeSub['plan_name'] ?? 'Free')) ?></strong></p>
        <p class="qn-muted">Status: <?= e((string) ($activeSub['status'] ?? 'active')) ?> | Ends: <?= e((string) ($activeSub['ends_at'] ?? 'Unlimited (Free)')) ?></p>
        <?php if (((string) ($activeSub['plan_slug'] ?? 'free')) !== 'free'): ?>
            <form method="post" action="<?= e($router->route('dashboard.billing.cancel')) ?>">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm" data-confirm="Cancel active subscription? Your QR records will be kept.">Cancel Subscription</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.1rem;">Official BaridiMob Payment Instructions</h2>
        <p><strong>RIP:</strong> <code><?= e($baridimobRip) ?></code><br><strong>Account Holder:</strong> <?= e($baridimobHolder) ?></p>
        <p class="qn-muted qn-mb-0"><?= e($baridimobInstructions) ?></p>
    </section>
</div>

<section class="qn-card qn-mb-16">
    <h2 class="qn-mt-0" style="font-size:1.1rem;">Submit Manual Payment Reference (DZD)</h2>
    <form method="post" action="<?= e($router->route('dashboard.billing.pay')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="pay-plan">Plan</label>
                <select id="pay-plan" name="plan_id" class="qn-select" required>
                    <?php foreach ($plans as $plan): if ((float) $plan['price'] <= 0) continue; ?>
                        <option value="<?= (int) $plan['id'] ?>"><?= e((string) $plan['name']) ?> — <?= number_format((float) $plan['price'], 2) ?> DZD</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="pay-method">Method</label>
                <select id="pay-method" name="method" class="qn-select">
                    <option value="baridimob">BaridiMob</option>
                    <option value="bank_transfer">Bank / CCP Transfer</option>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="pay-ref">Official Transaction Reference</label>
                <input id="pay-ref" name="transaction_reference" class="qn-input" type="text" required placeholder="e.g. BM-2026-XXXXXX">
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="pay-note">Note (optional — NEVER enter PIN, password, or OTP)</label>
            <input id="pay-note" name="sender_note" class="qn-input" type="text" maxlength="250">
        </div>
        <button type="submit" class="qn-btn qn-btn--primary">Submit for Admin Verification</button>
    </form>
</section>

<div class="qn-grid qn-grid--2">
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>Order</th><th>Plan</th><th>Tx Ref</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($payments)): ?><tr><td colspan="4" class="qn-empty">No payments submitted.</td></tr>
            <?php else: foreach ($payments as $p): ?>
                <tr>
                    <td><?= e((string) $p['order_reference']) ?></td>
                    <td><?= e((string) ($p['plan_name'] ?? '')) ?></td>
                    <td><code><?= e((string) $p['transaction_reference']) ?></code></td>
                    <td><?= $view->component('badge', ['label' => (string) $p['status'], 'variant' => $p['status'] === 'verified' ? 'success' : ($p['status'] === 'rejected' ? 'danger' : 'warning')]) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="qn-table-wrap">
        <table class="qn-table">
            <thead><tr><th>Invoice</th><th>Plan</th><th>Amount</th><th>PDF</th></tr></thead>
            <tbody>
            <?php if (empty($invoices)): ?><tr><td colspan="4" class="qn-empty">No invoices issued yet.</td></tr>
            <?php else: foreach ($invoices as $inv): ?>
                <tr>
                    <td><strong><?= e((string) $inv['invoice_number']) ?></strong></td>
                    <td><?= e((string) $inv['plan_name']) ?></td>
                    <td><?= number_format((float) $inv['amount'], 2) ?> <?= e((string) $inv['currency']) ?></td>
                    <td><a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.invoice.pdf', ['number' => $inv['invoice_number']])) ?>">PDF</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
