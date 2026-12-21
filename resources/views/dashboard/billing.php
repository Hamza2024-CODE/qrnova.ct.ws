<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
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
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$activeSlug = (string) ($activeSub['plan_slug'] ?? 'free');

$t = [
    'title' => $isAr ? 'الخطط والاشتراكات والفواتير' : ($isFr ? 'Plans, Paiements BaridiMob & Factures' : 'Plans, BaridiMob Payments & Invoices'),
    'sub' => $isAr ? 'اختر خطتك وقم بالتحويل عبر بريدي موب بالدينار الجزائري ثم أرسل مرجع المعاملة للتفعيل.' : ($isFr ? 'Choisissez votre plan, payez par BaridiMob en DZD puis envoyez la référence officielle.' : 'Choose your plan, transfer in DZD via BaridiMob, and submit the official reference for verification.'),
    'curr_plan' => $isAr ? 'الخطة النشطة حالياً' : ($isFr ? 'Plan actif actuel' : 'Current Active Plan'),
    'curr_plan_lbl' => $isAr ? 'الخطة الحالية' : ($isFr ? 'Plan actuel' : 'Current Plan'),
    'select_plan' => $isAr ? 'اختيار هذه الخطة' : ($isFr ? 'Choisir ce plan' : 'Select This Plan'),
    'status' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'ends' => $isAr ? 'تنتهي في' : ($isFr ? 'Expire le' : 'Ends'),
    'unlimited' => $isAr ? 'مفتوحة (مجانية)' : ($isFr ? 'Illimité (Gratuit)' : 'Unlimited (Free)'),
    'cancel' => $isAr ? 'إلغاء الاشتراك' : ($isFr ? 'Annuler l’abonnement' : 'Cancel Subscription'),
    'cancel_cfm' => $isAr ? 'هل تريد إلغاء الاشتراك؟ ستبقى جميع رموزك محفوظة.' : 'Cancel active subscription? Your QR records will be kept.',
    'bm_title' => $isAr ? 'بيانات التحويل الرسمية (بريدي موب)' : ($isFr ? 'Instructions BaridiMob officielles' : 'Official BaridiMob Payment Details'),
    'holder' => $isAr ? 'صاحب الحساب' : ($isFr ? 'Titulaire' : 'Account Holder'),
    'copy' => $isAr ? 'نسخ' : ($isFr ? 'Copier' : 'Copy'),
    'copied' => $isAr ? 'تم النسخ!' : ($isFr ? 'Copié !' : 'Copied!'),
    'safe_note' => $isAr ? 'لا تشارك أبداً كلمة مرور بريدي موب أو رقم PIN أو رمز OTP. نطلب مرجع المعاملة الرسمي فقط.' : ($isFr ? 'Ne partagez jamais votre mot de passe, code PIN ou OTP BaridiMob.' : 'Never share your BaridiMob password, PIN, or OTP. Submit only the official transaction reference.'),
    'form_t' => $isAr ? 'إرسال مرجع التحويل للمراجعة (DZD)' : ($isFr ? 'Soumettre la référence de paiement (DZD)' : 'Submit Manual Payment Reference (DZD)'),
    'plan_lbl' => $isAr ? 'الخطة المطلوبة' : ($isFr ? 'Plan' : 'Plan'),
    'method_lbl' => $isAr ? 'طريقة الدفع' : ($isFr ? 'Méthode' : 'Method'),
    'method_bm' => $isAr ? 'بريدي موب (BaridiMob)' : 'BaridiMob',
    'method_bank' => $isAr ? 'تحويل بريدي / بنكي (CCP)' : ($isFr ? 'Virement CCP / Bancaire' : 'Bank / CCP Transfer'),
    'ref_lbl' => $isAr ? 'رقم مرجع المعاملة الرسمي' : ($isFr ? 'Référence de transaction' : 'Official Transaction Reference'),
    'note_lbl' => $isAr ? 'ملاحظة اختيارية (بدون PIN أو OTP)' : ($isFr ? 'Note (optionnelle — jamais PIN/OTP)' : 'Note (optional — never PIN/OTP)'),
    'submit' => $isAr ? 'إرسال طلب التفعيل للمراجعة' : ($isFr ? 'Envoyer pour vérification' : 'Submit for Admin Verification'),
    'pay_hist' => $isAr ? 'سجل طلبات الدفع' : ($isFr ? 'Historique des paiements' : 'Payment History'),
    'inv_hist' => $isAr ? 'الفواتير (PDF)' : ($isFr ? 'Factures (PDF)' : 'Invoices (PDF)'),
    'no_pay' => $isAr ? 'لا توجد طلبات دفع بعد.' : ($isFr ? 'Aucun paiement.' : 'No payments submitted yet.'),
    'no_inv' => $isAr ? 'لا توجد فواتير صادرة بعد.' : ($isFr ? 'Aucune facture.' : 'No invoices issued yet.'),
    'col_ord' => $isAr ? 'الطلب' : ($isFr ? 'Commande' : 'Order'),
    'col_plan' => $isAr ? 'الخطة' : ($isFr ? 'Plan' : 'Plan'),
    'col_ref' => $isAr ? 'المرجع' : ($isFr ? 'Référence' : 'Tx Ref'),
    'col_status' => $isAr ? 'الحالة' : ($isFr ? 'Statut' : 'Status'),
    'col_inv' => $isAr ? 'رقم الفاتورة' : ($isFr ? 'Facture' : 'Invoice'),
    'col_amt' => $isAr ? 'المبلغ' : ($isFr ? 'Montant' : 'Amount'),
    'cur_badge' => $isAr ? 'خطتك الحالية' : ($isFr ? 'Actuel' : 'Current'),
];
?>
<div class="qn-section__head">
    <div>
        <h1 class="qn-mt-0 qn-mb-0"><?= e($t['title']) ?></h1>
        <p class="qn-muted" style="margin:4px 0 0; font-size:0.92rem;"><?= e($t['sub']) ?></p>
    </div>
</div>

<?php if (!empty($success)): ?><?= $view->component('alert', ['type' => 'success', 'title' => $isAr ? 'تم الإرسال' : 'Submitted', 'message' => $success]) ?><?php endif; ?>
<?php if (!empty($error)): ?><?= $view->component('alert', ['type' => 'danger', 'title' => $isAr ? 'تنبيه' : 'Error', 'message' => $error]) ?><?php endif; ?>

<!-- Plan Cards -->
<div class="qn-grid qn-grid--3 qn-mb-16">
    <?php foreach ($plans as $plan): ?>
        <?php
        $slug = (string) ($plan['slug'] ?? '');
        $isCurrent = $slug === $activeSlug;
        $isPro = $slug === 'pro';
        ?>
        <article class="qn-card <?= $isPro ? 'qn-card--featured' : '' ?>" style="padding:20px; display:flex; flex-direction:column;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                <h3 class="qn-mt-0 qn-mb-0"><?= e((string) $plan['name']) ?></h3>
                <?php if ($isCurrent): ?>
                    <span class="qn-badge qn-badge--success"><?= e($t['cur_badge']) ?></span>
                <?php endif; ?>
            </div>
            <div class="qn-price" style="font-size:1.65rem;">
                <?php if ((float) $plan['price'] <= 0): ?>
                    <?= e($translator->trans('site.free_label')) ?>
                <?php else: ?>
                    <?= number_format((float) $plan['price'], 0) ?> <?= e($translator->trans('site.currency')) ?>
                    <small class="qn-muted" style="font-size:0.8rem;">/ <?= e($translator->trans('site.per_month')) ?></small>
                <?php endif; ?>
            </div>
            <ul class="qn-feature-list" style="font-size:0.85rem; flex:1; margin-bottom:14px;">
                <li><?= Icon::svg('check', 15) ?> <strong><?= number_format((int) $plan['active_qr_limit']) ?></strong> <?= $isAr ? 'رمز QR نشط' : 'active QR' ?></li>
                <li><?= Icon::svg('check', 15) ?> <?= !empty($plan['dynamic_qr_enabled']) ? ($isAr ? 'رموز ديناميكية وإحصائيات' : 'Dynamic QR & Analytics') : ($isAr ? 'رموز ثابتة وباركود' : 'Static QR & Barcodes') ?></li>
                <li><?= Icon::svg('check', 15) ?> <?= !empty($plan['svg_pdf_export_enabled']) ? ($isAr ? 'تصدير SVG و PNG و PDF' : 'SVG, PNG & PDF') : 'PNG' ?></li>
            </ul>
            <?php if (!$isCurrent && (float) $plan['price'] > 0): ?>
                <button type="button" class="qn-btn <?= $isPro ? 'qn-btn--teal' : 'qn-btn--primary' ?> qn-btn--sm qn-btn--block" data-select-plan="<?= (int) $plan['id'] ?>">
                    <?= Icon::svg('credit-card', 15) ?> <?= e($t['select_plan']) ?>
                </button>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<div class="qn-grid qn-grid--2 qn-mb-16">
    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.08rem;"><?= e($t['curr_plan']) ?></h2>
        <div class="qn-kv-list">
            <div class="qn-kv-row">
                <span class="qn-muted"><?= e($t['curr_plan_lbl']) ?></span>
                <strong><?= e((string) ($activeSub['plan_name'] ?? 'Free')) ?></strong>
            </div>
            <div class="qn-kv-row">
                <span class="qn-muted"><?= e($t['status']) ?></span>
                <?= $view->component('badge', ['label' => (string) ($activeSub['status'] ?? 'active'), 'variant' => 'success']) ?>
            </div>
            <div class="qn-kv-row">
                <span class="qn-muted"><?= e($t['ends']) ?></span>
                <strong><?= e((string) ($activeSub['ends_at'] ?? $t['unlimited'])) ?></strong>
            </div>
        </div>
        <?php if ($activeSlug !== 'free'): ?>
            <form method="post" action="<?= e($router->route('dashboard.billing.cancel')) ?>" class="qn-mt-16">
                <?= $csrf->inputField() ?>
                <button type="submit" class="qn-btn qn-btn--outline qn-btn--sm" data-confirm="<?= e($t['cancel_cfm']) ?>"><?= e($t['cancel']) ?></button>
            </form>
        <?php endif; ?>
    </section>

    <section class="qn-card">
        <h2 class="qn-mt-0" style="font-size:1.08rem;"><?= e($t['bm_title']) ?></h2>
        <div class="qn-rip-box">
            <div style="min-width:0;">
                <span class="qn-card__label" style="margin-bottom:2px;">RIP (BaridiMob)</span>
                <code id="qn-rip-val" dir="ltr" style="font-size:0.98rem; font-weight:800; word-break:break-all;"><?= e($baridimobRip) ?></code>
            </div>
            <button type="button" class="qn-btn qn-btn--outline qn-btn--sm" data-copy="<?= e($baridimobRip) ?>" data-copied-text="<?= e($t['copied']) ?>">
                <?= Icon::svg('layers', 14) ?> <?= e($t['copy']) ?>
            </button>
        </div>
        <p style="font-size:0.88rem; margin:10px 0 8px;"><strong><?= e($t['holder']) ?>:</strong> <?= e($baridimobHolder) ?></p>
        <div class="qn-alert qn-alert--info qn-mb-0" style="padding:10px 14px;">
            <p class="qn-alert__body" style="font-size:0.82rem;"><?= e($t['safe_note']) ?></p>
        </div>
    </section>
</div>

<section class="qn-card qn-mb-16" id="qn-pay-form" style="background:var(--qn-surface-strong);">
    <h2 class="qn-mt-0" style="font-size:1.1rem;"><?= e($t['form_t']) ?></h2>
    <form method="post" action="<?= e($router->route('dashboard.billing.pay')) ?>">
        <?= $csrf->inputField() ?>
        <div class="qn-form-row">
            <div class="qn-form-group">
                <label class="qn-label" for="pay-plan"><?= e($t['plan_lbl']) ?></label>
                <select id="pay-plan" name="plan_id" class="qn-select" required>
                    <?php foreach ($plans as $plan): if ((float) $plan['price'] <= 0) continue; ?>
                        <option value="<?= (int) $plan['id'] ?>"><?= e((string) $plan['name']) ?> — <?= number_format((float) $plan['price'], 0) ?> DZD</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="pay-method"><?= e($t['method_lbl']) ?></label>
                <select id="pay-method" name="method" class="qn-select">
                    <option value="baridimob"><?= e($t['method_bm']) ?></option>
                    <option value="bank_transfer"><?= e($t['method_bank']) ?></option>
                </select>
            </div>
            <div class="qn-form-group">
                <label class="qn-label" for="pay-ref"><?= e($t['ref_lbl']) ?></label>
                <input id="pay-ref" name="transaction_reference" class="qn-input" type="text" required placeholder="BM-2026-XXXXXX" dir="ltr">
            </div>
        </div>
        <div class="qn-form-group">
            <label class="qn-label" for="pay-note"><?= e($t['note_lbl']) ?></label>
            <input id="pay-note" name="sender_note" class="qn-input" type="text" maxlength="250">
        </div>
        <button type="submit" class="qn-btn qn-btn--teal"><?= Icon::svg('check', 16) ?> <?= e($t['submit']) ?></button>
    </form>
</section>

<div class="qn-grid qn-grid--2">
    <div>
        <h3 style="font-size:1rem; margin:0 0 10px;"><?= e($t['pay_hist']) ?></h3>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th><?= e($t['col_ord']) ?></th><th><?= e($t['col_plan']) ?></th><th><?= e($t['col_ref']) ?></th><th><?= e($t['col_status']) ?></th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?><tr><td colspan="4" class="qn-empty"><?= e($t['no_pay']) ?></td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><?= e((string) $p['order_reference']) ?></td>
                        <td><?= e((string) ($p['plan_name'] ?? '')) ?></td>
                        <td><code dir="ltr"><?= e((string) $p['transaction_reference']) ?></code></td>
                        <td><?= $view->component('badge', ['label' => (string) $p['status'], 'variant' => $p['status'] === 'verified' ? 'success' : ($p['status'] === 'rejected' ? 'danger' : 'warning')]) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div>
        <h3 style="font-size:1rem; margin:0 0 10px;"><?= e($t['inv_hist']) ?></h3>
        <div class="qn-table-wrap">
            <table class="qn-table">
                <thead><tr><th><?= e($t['col_inv']) ?></th><th><?= e($t['col_plan']) ?></th><th><?= e($t['col_amt']) ?></th><th>PDF</th></tr></thead>
                <tbody>
                <?php if (empty($invoices)): ?><tr><td colspan="4" class="qn-empty"><?= e($t['no_inv']) ?></td></tr>
                <?php else: foreach ($invoices as $inv): ?>
                    <tr>
                        <td><strong><?= e((string) $inv['invoice_number']) ?></strong></td>
                        <td><?= e((string) $inv['plan_name']) ?></td>
                        <td><?= number_format((float) $inv['amount'], 0) ?> <?= e((string) $inv['currency']) ?></td>
                        <td><a class="qn-btn qn-btn--outline qn-btn--sm" href="<?= e($router->route('dashboard.invoice.pdf', ['number' => $inv['invoice_number']])) ?>">PDF</a></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
