<?php
/** @var \App\Core\Translator $translator */
/** @var \App\Core\Router $router */
use App\Helpers\Icon;
$locale = $translator->locale();
$isAr = $locale === 'ar';
$isFr = $locale === 'fr';
?>
<section class="qn-dev-hero">
    <div class="qn-dev-avatar" aria-hidden="true">HB</div>
    <h1 class="qn-mt-0" style="font-size:clamp(1.75rem, 3.4vw, 2.55rem); margin-bottom:6px; font-weight:900;">
        <?= $isAr ? 'حمزة بوبكر الصديق' : 'Hamza Boubakar Seddik' ?>
    </h1>
    <p style="margin:0; font-size:1.05rem; color:rgba(255,255,255,0.88); font-weight:500;">
        <?php if ($isAr): ?>
            مهندس برمجيات ومطور متعدد المنصات · معماري الأنظمة المؤسسية
        <?php elseif ($isFr): ?>
            Ingénieur Logiciel &amp; Développeur Full-Stack · Architecte de Systèmes d’Entreprise
        <?php else: ?>
            Software Engineer &amp; Full-Stack Developer · Enterprise Systems Architect
        <?php endif; ?>
    </p>

    <div class="qn-dev-badges">
        <span class="qn-dev-pill"><?= Icon::svg('briefcase', 15) ?> MFEP Algeria</span>
        <span class="qn-dev-pill"><?= Icon::svg('award', 15) ?> <?= $isAr ? 'المركز الأول — الهاكاثون الوطني 2026' : ($isFr ? '1re Place — Hackathon National 2026' : '1st Place — National Hackathon 2026') ?></span>
        <span class="qn-dev-pill"><?= Icon::svg('map-pin', 15) ?> <?= $isAr ? 'الجزائر العاصمة، الجزائر' : 'Algiers, Algeria' ?></span>
        <span class="qn-dev-pill"><?= Icon::svg('sparkles', 15) ?> <?= $isAr ? '+7 سنوات خبرة' : '7+ Years Experience' ?></span>
    </div>

    <div class="qn-actions-inline" style="justify-content:center; margin-top:24px;">
        <a href="mailto:boubakarseddikh@gmail.com" class="qn-btn qn-btn--teal qn-btn--sm"><?= Icon::svg('mail', 15) ?> boubakarseddikh@gmail.com</a>
        <a href="https://www.linkedin.com/in/hamza-boubakare-seddike" target="_blank" rel="noopener noreferrer" class="qn-btn qn-btn--outline qn-btn--sm" style="color:#FFFFFF !important; border-color:rgba(255,255,255,0.35); background:rgba(255,255,255,0.12);"><?= Icon::svg('external', 15) ?> LinkedIn</a>
        <a href="https://github.com/Hamza2024-CODE/hamza-Portfolio" target="_blank" rel="noopener noreferrer" class="qn-btn qn-btn--outline qn-btn--sm" style="color:#FFFFFF !important; border-color:rgba(255,255,255,0.35); background:rgba(255,255,255,0.12);"><?= Icon::svg('code', 15) ?> GitHub Portfolio</a>
        <a href="https://hamza-boubakare-seddike.gt.tc/?i=1" target="_blank" rel="noopener noreferrer" class="qn-btn qn-btn--outline qn-btn--sm" style="color:#FFFFFF !important; border-color:rgba(255,255,255,0.35); background:rgba(255,255,255,0.12);"><?= Icon::svg('globe', 15) ?> Website</a>
    </div>
</section>

<!-- Bilingual / Localized About Section -->
<section class="qn-grid qn-grid--2 qn-mb-16">
    <article class="qn-card" dir="rtl" style="text-align:right;">
        <span class="qn-badge qn-badge--teal">نبذة تعريفية</span>
        <h2 class="qn-mt-16" style="font-size:1.25rem; margin-bottom:10px;">مهندس برمجيات بوزارة التكوين والتعليم المهنيين (MFEP)</h2>
        <p class="qn-muted" style="margin-bottom:12px;">
            مرحباً بكم! أنا <strong>حمزة بوبكر الصديق</strong>، مهندس برمجيات ومطور متعدد المنصات بالجزائر العاصمة. طوّرت منصة <strong>QRNova</strong> لتوفير حل جزائري احترافي لتوليد وإدارة رموز QR والباركود.
        </p>
        <ul class="qn-feature-list qn-mb-0">
            <li><?= Icon::svg('zap', 16) ?> بناء الأنظمة الرقمية المؤسسية وتطبيقات ERP وREST APIs وPWA.</li>
            <li><?= Icon::svg('award', 16) ?> الفائز بالمركز الأول في الهاكاثون الوطني لتطوير الأنظمة والتحول الرقمي 2026.</li>
            <li><?= Icon::svg('globe', 16) ?> بناء بنية تحتية رقمية حديثة تمتد عبر التراب الوطني.</li>
        </ul>
    </article>

    <article class="qn-card" dir="ltr" style="text-align:left;">
        <span class="qn-badge qn-badge--primary">About Me</span>
        <h2 class="qn-mt-16" style="font-size:1.25rem; margin-bottom:10px;">Software Engineer at MFEP Algeria</h2>
        <p class="qn-muted" style="margin-bottom:12px;">
            Welcome! I am <strong>Hamza Boubakar Seddik</strong>, Software Engineer and Multi-Platform Developer at the Ministry of Vocational Training and Education in Algiers. I architected and built <strong>QRNova</strong> end-to-end.
        </p>
        <ul class="qn-feature-list qn-mb-0">
            <li><?= Icon::svg('zap', 16) ?> Enterprise Systems Architecture, ERP Platforms, Microservices &amp; PWAs.</li>
            <li><?= Icon::svg('award', 16) ?> 1st Place Winner — National Digital Transformation Hackathon 2026.</li>
            <li><?= Icon::svg('server', 16) ?> 7+ years designing scalable databases and production cloud systems.</li>
        </ul>
    </article>
</section>

<!-- Tech Stack -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? 'الخبرات والتقنيات الأساسية' : ($isFr ? 'Stack Technique & Expertise' : 'Tech Stack & Expertise') ?></h2>
        <p class="qn-section__subtitle"><?= $isAr ? 'مجموعة متكاملة من لغات البرمجة وأطر العمل وقواعد البيانات والبنية السحابية.' : 'Full-stack engineering across enterprise backends, modern interfaces, databases, and cloud.' ?></p>
    </div>

    <div class="qn-grid qn-grid--3">
        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('code', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">Languages</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">PHP 8.x</span>
                <span class="qn-tech-chip">C#</span>
                <span class="qn-tech-chip">Java</span>
                <span class="qn-tech-chip">JavaScript</span>
                <span class="qn-tech-chip">SQL</span>
                <span class="qn-tech-chip">C / C++</span>
                <span class="qn-tech-chip">Dart / Flutter</span>
            </div>
        </article>

        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('cpu', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">Backend &amp; Architecture</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">Native PHP MVC</span>
                <span class="qn-tech-chip">Laravel</span>
                <span class="qn-tech-chip">ASP.NET Core</span>
                <span class="qn-tech-chip">Java EE</span>
                <span class="qn-tech-chip">REST APIs</span>
                <span class="qn-tech-chip">Microservices</span>
            </div>
        </article>

        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('layers', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">Frontend &amp; Mobile</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">HTML5</span>
                <span class="qn-tech-chip">CSS3 / Glass UI</span>
                <span class="qn-tech-chip">Tailwind CSS</span>
                <span class="qn-tech-chip">Vanilla JS</span>
                <span class="qn-tech-chip">PWA</span>
                <span class="qn-tech-chip">Android / Flutter</span>
            </div>
        </article>

        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon"><?= Icon::svg('database', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">Databases &amp; Cache</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">MySQL</span>
                <span class="qn-tech-chip">MariaDB</span>
                <span class="qn-tech-chip">SQL Server</span>
                <span class="qn-tech-chip">Redis</span>
                <span class="qn-tech-chip">Query Optimization</span>
            </div>
        </article>

        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--teal"><?= Icon::svg('cloud', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">DevOps &amp; Cloud</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">Linux</span>
                <span class="qn-tech-chip">Nginx</span>
                <span class="qn-tech-chip">Google Cloud</span>
                <span class="qn-tech-chip">Huawei Cloud</span>
                <span class="qn-tech-chip">Server Hardening</span>
            </div>
        </article>

        <article class="qn-card qn-card--hover">
            <div class="qn-stat-icon qn-stat-icon--violet"><?= Icon::svg('shield', 22) ?></div>
            <h3 class="qn-mt-0 qn-mb-0">Security &amp; Quality</h3>
            <div class="qn-tech-chips">
                <span class="qn-tech-chip">OWASP Controls</span>
                <span class="qn-tech-chip">RBAC / MFA</span>
                <span class="qn-tech-chip">AES-256-GCM</span>
                <span class="qn-tech-chip">PDO Prepared</span>
                <span class="qn-tech-chip">Audit Logging</span>
            </div>
        </article>
    </div>
</section>

<!-- Featured Enterprise Systems -->
<section class="qn-section">
    <div class="qn-section__center">
        <h2 class="qn-section__title"><?= $isAr ? 'أبرز الأنظمة المؤسسية' : ($isFr ? 'Systèmes d’Entreprise Réalisés' : 'Featured Enterprise Systems') ?></h2>
        <p class="qn-section__subtitle"><?= $isAr ? 'مشاريع وطنية وحكومية ومنصات SaaS عالية الاعتمادية.' : 'National platforms, ERP suites, and AI-powered public systems.' ?></p>
    </div>

    <div class="qn-grid qn-grid--2">
        <article class="qn-cat-tile qn-cat-tile--blue">
            <span class="qn-badge qn-badge--gold" style="align-self:flex-start;"><?= Icon::svg('award', 14) ?> 1st Place National System</span>
            <h3 class="qn-mt-0 qn-mb-0">WSAP — WorldSkills Algeria</h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'منصة متكاملة للمسابقات المهنية الوطنية والتنقيط الآلي والشهادات الرقمية.' : 'Integrated platform for national vocational competitions, automated scoring, and digital certificates.' ?></p>
            <div class="qn-tech-chips"><span class="qn-tech-chip">PHP</span><span class="qn-tech-chip">Laravel</span><span class="qn-tech-chip">MySQL</span></div>
        </article>

        <article class="qn-cat-tile qn-cat-tile--teal">
            <span class="qn-badge qn-badge--teal" style="align-self:flex-start;"><?= Icon::svg('briefcase', 14) ?> Enterprise ERP</span>
            <h3 class="qn-mt-0 qn-mb-0">Tassyir ERP</h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'منصة موحدة لتخطيط موارد مؤسسات التكوين المهني عبر ولايات الوطن.' : 'Unified resource planning platform for vocational training centers across Algeria.' ?></p>
            <div class="qn-tech-chips"><span class="qn-tech-chip">C#</span><span class="qn-tech-chip">.NET</span><span class="qn-tech-chip">SQL Server</span></div>
        </article>

        <article class="qn-cat-tile qn-cat-tile--violet">
            <span class="qn-badge qn-badge--primary" style="align-self:flex-start;"><?= Icon::svg('chart', 14) ?> Gov Analytics</span>
            <h3 class="qn-mt-0 qn-mb-0">SGFEP Government Platform</h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'منصة وطنية للإحصائيات والتوجيه الاستراتيجي لصنّاع القرار في الوزارة.' : 'National statistics and strategic guidance platform for MFEP decision-makers.' ?></p>
            <div class="qn-tech-chips"><span class="qn-tech-chip">Java</span><span class="qn-tech-chip">Microservices</span><span class="qn-tech-chip">Redis</span></div>
        </article>

        <article class="qn-cat-tile qn-cat-tile--sky">
            <span class="qn-badge qn-badge--primary" style="align-self:flex-start;"><?= Icon::svg('cpu', 14) ?> AI &amp; PWA</span>
            <h3 class="qn-mt-0 qn-mb-0">Tawjih AI Guidance Engine</h3>
            <p class="qn-muted qn-mb-0"><?= $isAr ? 'نظام توجيه مهني ذكي مدعوم بالذكاء الاصطناعي وتوصيات المسارات المهنية.' : 'AI-powered vocational guidance system with candidate profiling and career recommendations.' ?></p>
            <div class="qn-tech-chips"><span class="qn-tech-chip">Python</span><span class="qn-tech-chip">TensorFlow</span><span class="qn-tech-chip">PWA</span></div>
        </article>
    </div>
</section>

<section class="qn-section">
    <div class="qn-cta-band">
        <h2 class="qn-mt-0" style="font-size:1.65rem; font-weight:800;">
            <?= $isAr ? 'هل لديك مشروع رقمي أو فكرة مؤسسية؟' : ($isFr ? 'Un projet numérique ou institutionnel ?' : 'Have a Digital or Enterprise Project?') ?>
        </h2>
        <p><?= $isAr ? 'تواصل مباشرةً مع حمزة بوبكر الصديق لمناقشة التعاون أو الحلول المخصّصة.' : 'Reach out directly to discuss custom platforms, architecture consulting, or collaboration.' ?></p>
        <div class="qn-actions-inline" style="justify-content:center;">
            <a href="mailto:boubakarseddikh@gmail.com" class="qn-btn qn-btn--outline" style="background:#FFFFFF; color:#1455A0 !important; border-color:#FFFFFF;"><?= Icon::svg('mail', 16) ?> <?= $isAr ? 'مراسلة عبر البريد' : 'Send Email' ?></a>
            <a href="<?= e($router->route('home')) ?>" class="qn-btn qn-btn--outline" style="background:rgba(255,255,255,0.16); color:#FFFFFF !important; border-color:rgba(255,255,255,0.35);"><?= Icon::svg('qr', 16) ?> <?= e($translator->trans('app.back_home')) ?></a>
        </div>
    </div>
</section>
