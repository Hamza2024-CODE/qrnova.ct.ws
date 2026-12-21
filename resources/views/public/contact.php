<?php
/** @var \App\Core\View $view */
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
/** @var \App\Core\Session $session */
/** @var \App\Core\Config $config */
/** @var string|null $success */
/** @var string|null $error */
/** @var string|null $contactEmail */
use App\Helpers\Icon;

$csrf = new \App\Helpers\Csrf($session, (string) $config->get('security.csrf.token_name', '_csrf_token'));
$loc = $translator->locale();
$isAr = $loc === 'ar';
$isFr = $loc === 'fr';
$email = !empty($contactEmail) ? (string) $contactEmail : 'boubakarseddikh@gmail.com';

$t = [
    'badge' => $isAr ? 'دعم فني واستشارات' : ($isFr ? 'Support & Contact' : 'Support & Inquiries'),
    'subject' => $isAr ? 'موضوع الرسالة' : ($isFr ? 'Objet' : 'Subject'),
    'subject_ph' => $isAr ? 'مثال: استفسار حول خطة Pro أو حساب مؤسسة' : ($isFr ? 'Ex. : Question sur le plan Pro' : 'e.g. Question about Pro plan or enterprise use'),
    'message' => $isAr ? 'نص الرسالة' : ($isFr ? 'Message' : 'Message'),
    'message_ph' => $isAr ? 'اكتب تفاصيل سؤالك أو طلبك هنا (10 أحرف على الأقل)...' : ($isFr ? 'Décrivez votre besoin ici (10 caractères min.)...' : 'Write your question or request here (10+ characters)...'),
    'name_ph' => $isAr ? 'الاسم واللقب' : ($isFr ? 'Votre nom complet' : 'Your full name'),
    'email_ph' => 'name@example.com',
    'sent_title' => $isAr ? 'تم الإرسال بنجاح' : ($isFr ? 'Message envoyé' : 'Message Sent'),
    'err_title' => $isAr ? 'تنبيه' : ($isFr ? 'Erreur' : 'Notice'),
    'direct_email' => $isAr ? 'البريد الإلكتروني المباشر' : ($isFr ? 'E-mail direct' : 'Direct Email'),
    'location_t' => $isAr ? 'الموقع' : ($isFr ? 'Localisation' : 'Location'),
    'location_v' => $isAr ? 'الجزائر العاصمة، الجزائر' : ($isFr ? 'Alger, Algérie' : 'Algiers, Algeria'),
    'reply_t' => $isAr ? 'وقت الاستجابة' : ($isFr ? 'Délai de réponse' : 'Response Time'),
    'reply_v' => $isAr ? 'خلال 24 ساعة (أيام العمل)' : ($isFr ? 'Sous 24 heures ouvrées' : 'Within 24 business hours'),
    'quick_t' => $isAr ? 'روابط مساعدة سريعة' : ($isFr ? 'Liens rapides' : 'Quick Links'),
    'topics_t' => $isAr ? 'اختر موضوعاً سريعاً:' : ($isFr ? 'Sujets fréquents :' : 'Quick topics:'),
    'topics' => $isAr
        ? ['الخطط والاشتراكات', 'الدفع عبر بريدي موب', 'الدعم التقني', 'حساب شركات ومؤسسات']
        : ($isFr
            ? ['Plans & Tarifs', 'Paiement BaridiMob', 'Support technique', 'Offre Entreprise']
            : ['Plans & Pricing', 'BaridiMob Payment', 'Technical Support', 'Enterprise Account']),
    'form_title' => $isAr ? 'أرسل لنا رسالة' : ($isFr ? 'Envoyez-nous un message' : 'Send Us a Message'),
    'form_sub' => $isAr
        ? 'املأ النموذج وسيتواصل معك فريق QRNova في أقرب وقت.'
        : ($isFr ? 'Remplissez le formulaire et notre équipe vous répondra rapidement.' : 'Fill out the form and the QRNova team will get back to you soon.'),
];
?>
<section class="qn-section qn-mt-0">
    <div class="qn-section__center">
        <span class="qn-badge qn-badge--teal"><?= Icon::svg('mail', 14) ?> <?= e($t['badge']) ?></span>
        <h1 class="qn-section__title" style="margin-top:12px;"><?= e($translator->trans('site.contact_title')) ?></h1>
        <p class="qn-section__subtitle"><?= e($translator->trans('site.contact_subtitle')) ?></p>
    </div>

    <div class="qn-contact-grid">
        <!-- Info Column -->
        <aside class="qn-contact-info">
            <article class="qn-card qn-card--hover">
                <div class="qn-contact-item">
                    <div class="qn-stat-icon" style="margin-bottom:0;"><?= Icon::svg('mail', 20) ?></div>
                    <div>
                        <span class="qn-card__label"><?= e($t['direct_email']) ?></span>
                        <a href="mailto:<?= e($email) ?>" style="font-weight:700; word-break:break-all;"><?= e($email) ?></a>
                    </div>
                </div>
            </article>

            <article class="qn-card qn-card--hover">
                <div class="qn-contact-item">
                    <div class="qn-stat-icon qn-stat-icon--teal" style="margin-bottom:0;"><?= Icon::svg('globe', 20) ?></div>
                    <div>
                        <span class="qn-card__label"><?= e($t['location_t']) ?></span>
                        <strong><?= e($t['location_v']) ?></strong>
                    </div>
                </div>
            </article>

            <article class="qn-card qn-card--hover">
                <div class="qn-contact-item">
                    <div class="qn-stat-icon qn-stat-icon--violet" style="margin-bottom:0;"><?= Icon::svg('activity', 20) ?></div>
                    <div>
                        <span class="qn-card__label"><?= e($t['reply_t']) ?></span>
                        <strong><?= e($t['reply_v']) ?></strong>
                    </div>
                </div>
            </article>

            <article class="qn-card qn-card--featured">
                <h3 class="qn-mt-0" style="font-size:1rem; margin-bottom:10px;"><?= e($t['quick_t']) ?></h3>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <a href="<?= e($router->route('pricing')) ?>" class="qn-btn qn-btn--outline qn-btn--sm" style="justify-content:flex-start;">
                        <?= Icon::svg('credit-card', 16) ?> <?= e($translator->trans('site.nav_pricing')) ?>
                    </a>
                    <a href="<?= e($router->route('page.faq')) ?>" class="qn-btn qn-btn--outline qn-btn--sm" style="justify-content:flex-start;">
                        <?= Icon::svg('sparkles', 16) ?> <?= e($translator->trans('site.nav_faq')) ?>
                    </a>
                    <a href="<?= e($router->route('download')) ?>" class="qn-btn qn-btn--outline qn-btn--sm" style="justify-content:flex-start;">
                        <?= Icon::svg('download', 16) ?> <?= e($translator->trans('site.nav_download')) ?>
                    </a>
                    <a href="<?= e($router->route('developer')) ?>" class="qn-btn qn-btn--teal qn-btn--sm" style="justify-content:flex-start;">
                        <?= Icon::svg('code', 16) ?> <?= e($translator->trans('site.nav_developer')) ?>
                    </a>
                </div>
            </article>
        </aside>

        <!-- Form Column -->
        <article class="qn-card" style="background:var(--qn-surface-strong); padding:30px;">
            <h2 class="qn-mt-0" style="font-size:1.3rem; margin-bottom:4px;"><?= e($t['form_title']) ?></h2>
            <p class="qn-muted" style="font-size:0.92rem; margin-top:0; margin-bottom:18px;"><?= e($t['form_sub']) ?></p>

            <?php if (!empty($success)): ?>
                <?= $view->component('alert', ['type' => 'success', 'title' => $t['sent_title'], 'message' => $success]) ?>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <?= $view->component('alert', ['type' => 'danger', 'title' => $t['err_title'], 'message' => $error]) ?>
            <?php endif; ?>

            <div class="qn-form-group">
                <span class="qn-label" style="margin-bottom:8px;"><?= e($t['topics_t']) ?></span>
                <div class="qn-topic-chips" id="qn-contact-topics">
                    <?php foreach ($t['topics'] as $topic): ?>
                        <button type="button" class="qn-topic-chip" data-topic="<?= e($topic) ?>"><?= e($topic) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <form method="post" action="<?= e($router->route('contact.submit')) ?>">
                <?= $csrf->inputField() ?>
                <div class="qn-form-row">
                    <div class="qn-form-group">
                        <label class="qn-label" for="c-name"><?= e($translator->trans('site.full_name')) ?></label>
                        <input id="c-name" class="qn-input" type="text" name="full_name" placeholder="<?= e($t['name_ph']) ?>" required maxlength="150">
                    </div>
                    <div class="qn-form-group">
                        <label class="qn-label" for="c-email"><?= e($translator->trans('site.email')) ?></label>
                        <input id="c-email" class="qn-input" type="email" name="email" placeholder="<?= e($t['email_ph']) ?>" required maxlength="191">
                    </div>
                </div>
                <div class="qn-form-group">
                    <label class="qn-label" for="c-subject"><?= e($t['subject']) ?></label>
                    <input id="c-subject" class="qn-input" type="text" name="subject" placeholder="<?= e($t['subject_ph']) ?>" required minlength="3" maxlength="200">
                </div>
                <div class="qn-form-group">
                    <label class="qn-label" for="c-msg"><?= e($t['message']) ?></label>
                    <textarea id="c-msg" class="qn-textarea" style="min-height:135px;" name="message" placeholder="<?= e($t['message_ph']) ?>" required minlength="10" maxlength="2000"></textarea>
                </div>
                <button type="submit" class="qn-btn qn-btn--primary qn-btn--lg qn-btn--block">
                    <?= Icon::svg('mail', 18) ?> <?= e($translator->trans('site.contact_send')) ?>
                </button>
            </form>

            <div class="qn-alert qn-alert--info qn-mt-16 qn-mb-0">
                <p class="qn-alert__body"><?= e($translator->trans('site.legal_honest_note')) ?></p>
            </div>
        </article>
    </div>
</section>
