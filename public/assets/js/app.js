(function () {
    'use strict';

    var STORAGE_KEY = 'qrnova_theme';
    var root = document.documentElement;

    function applyTheme(theme) {
        var next = theme === 'dark' ? 'dark' : 'light';
        root.setAttribute('data-theme', next);
        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch (err) {
            // Storage may be blocked in strict private mode.
        }
    }

    var saved = null;
    try {
        saved = localStorage.getItem(STORAGE_KEY);
    } catch (err) {
        saved = null;
    }
    if (saved) {
        applyTheme(saved);
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        applyTheme('dark');
    }

    var themeToggle = document.getElementById('qn-theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    }

    // Public navbar mobile glass drawer toggle
    var navToggle = document.getElementById('qn-nav-toggle');
    var mobileDrawer = document.getElementById('qn-mobile-drawer');
    if (navToggle && mobileDrawer) {
        navToggle.addEventListener('click', function () {
            var isOpen = mobileDrawer.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Mobile sidebar drawer toggle + backdrop overlay
    var sidebar = document.getElementById('qn-sidebar');
    var sidebarToggle = document.getElementById('qn-sidebar-toggle');
    var sidebarBackdrop = document.getElementById('qn-sidebar-backdrop');
    if (sidebar && sidebarToggle) {
        var setSidebarOpen = function (open) {
            sidebar.classList.toggle('is-open', open);
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('is-open', open);
            }
        };
        sidebarToggle.addEventListener('click', function () {
            setSidebarOpen(!sidebar.classList.contains('is-open'));
        });
        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', function () {
                setSidebarOpen(false);
            });
        }
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 860 && sidebar.classList.contains('is-open')) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    setSidebarOpen(false);
                }
            }
        });
    }

    // Drag & Drop PDF Zone validation (max 50 MB, PDF only — never fakes uploads when disabled)
    var dropzone = document.getElementById('qn-pdf-dropzone');
    var pdfInput = document.getElementById('qn-pdf-file');
    var pdfStatus = document.getElementById('qn-pdf-status');
    if (dropzone && pdfInput && pdfStatus) {
        var maxMb = parseInt(dropzone.getAttribute('data-max-mb') || '50', 10);
        var localOnly = dropzone.getAttribute('data-local-only') === '1';

        function inspectPdfFile(file) {
            pdfStatus.classList.remove('is-error');
            if (!file) {
                pdfStatus.textContent = '';
                return;
            }
            var isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
            var sizeMb = file.size / 1048576;
            var msgInvalid = dropzone.getAttribute('data-msg-invalid') || 'Invalid file type. Only PDF documents are allowed.';
            var msgLarge = dropzone.getAttribute('data-msg-large') || ('File is too large (' + sizeMb.toFixed(1) + ' MB). Max allowed: ' + maxMb + ' MB.');
            var msgLocalOk = dropzone.getAttribute('data-msg-local-ok') || 'Valid PDF selected. Paste its link below to generate your QR code.';
            var msgReady = dropzone.getAttribute('data-msg-ready') || 'Ready to upload:';

            if (!isPdf) {
                pdfStatus.classList.add('is-error');
                pdfStatus.textContent = msgInvalid;
                pdfInput.value = '';
                return;
            }
            if (sizeMb > maxMb) {
                pdfStatus.classList.add('is-error');
                pdfStatus.textContent = msgLarge;
                pdfInput.value = '';
                return;
            }
            var titleInput = document.getElementById(localOnly ? 'pdf-link-title' : 'pdf-up-title');
            if (titleInput && !titleInput.value) {
                titleInput.value = file.name.replace(/\.pdf$/i, '');
            }
            if (localOnly) {
                pdfStatus.textContent = file.name + ' (' + sizeMb.toFixed(2) + ' MB) — ' + msgLocalOk;
            } else {
                pdfStatus.textContent = msgReady + ' ' + file.name + ' (' + sizeMb.toFixed(2) + ' MB)';
            }
        }

        ['dragenter', 'dragover'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function (e) {
            var dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                try {
                    pdfInput.files = dt.files;
                } catch (err) {
                    // Some browsers restrict programmatic assignment.
                }
                inspectPdfFile(dt.files[0]);
            }
        });
        pdfInput.addEventListener('change', function () {
            if (pdfInput.files && pdfInput.files.length > 0) {
                inspectPdfFile(pdfInput.files[0]);
            }
        });
    }

    // Billing plan card quick-select buttons
    document.querySelectorAll('[data-select-plan]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var planId = btn.getAttribute('data-select-plan');
            var select = document.getElementById('pay-plan');
            var formSection = document.getElementById('qn-pay-form');
            var refInput = document.getElementById('pay-ref');
            if (select && planId) {
                select.value = planId;
            }
            if (formSection && formSection.scrollIntoView) {
                formSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            if (refInput) {
                setTimeout(function () { refInput.focus(); }, 300);
            }
        });
    });

    // Copy-to-clipboard buttons (e.g. BaridiMob RIP)
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy') || '';
            var copiedLabel = btn.getAttribute('data-copied-text') || 'Copied!';
            var origHtml = btn.innerHTML;
            if (!text) return;
            var done = function () {
                btn.textContent = copiedLabel;
                setTimeout(function () { btn.innerHTML = origHtml; }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    window.prompt('Copy:', text);
                });
            } else {
                window.prompt('Copy:', text);
            }
        });
    });

    // Confirmation prompts on destructive forms
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var message = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Print buttons
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // Auto-hide toast notifications
    document.querySelectorAll('[data-auto-dismiss]').forEach(function (toast) {
        setTimeout(function () {
            toast.remove();
        }, 4500);
    });

    // PWA Service Worker Registration (only over HTTPS or localhost)
    if ('serviceWorker' in navigator && (window.location.protocol === 'https:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1')) {
        var swUrl = root.getAttribute('data-sw-url');
        if (swUrl) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register(swUrl).catch(function () {
                    // Fail silently when host disallows service workers.
                });
            });
        }
    }

    // Contact page quick topic chips
    var topicWrap = document.getElementById('qn-contact-topics');
    var subjectField = document.getElementById('c-subject');
    if (topicWrap && subjectField) {
        topicWrap.querySelectorAll('.qn-topic-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                topicWrap.querySelectorAll('.qn-topic-chip').forEach(function (c) { c.classList.remove('is-active'); });
                chip.classList.add('is-active');
                subjectField.value = chip.getAttribute('data-topic') || '';
                subjectField.focus();
            });
        });
    }

    // Scroll Progress Bar + Sticky Glass Navbar Elevation
    var progressBar = document.getElementById('qn-scroll-progress');
    var headerEl = document.getElementById('qn-header');
    if (progressBar || headerEl) {
        var onScroll = function () {
            var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
            if (headerEl) {
                headerEl.classList.toggle('is-scrolled', scrollTop > 18);
            }
            if (progressBar) {
                var docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                var pct = Math.min(100, Math.max(0, (scrollTop / docHeight) * 100));
                progressBar.style.width = pct.toFixed(1) + '%';
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Smooth Scroll Reveal Animations (with IntersectionObserver + safe fallback)
    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReduced && document.querySelector('.qn-main')) {
        var revealTargets = document.querySelectorAll('.qn-main .qn-hero, .qn-main .qn-dev-hero, .qn-main .qn-section, .qn-main .qn-card, .qn-main .qn-cat-tile, .qn-main .qn-cta-band, .qn-main .qn-table-wrap');
        if ('IntersectionObserver' in window && revealTargets.length > 0) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

            revealTargets.forEach(function (el, idx) {
                el.classList.add('qn-reveal');
                el.style.setProperty('--qn-delay', ((idx % 4) * 65) + 'ms');
                var rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight * 0.95) {
                    el.classList.add('is-visible');
                } else {
                    observer.observe(el);
                }
            });

            // Safety net: ensure no element remains invisible after fast scroll or unusual viewport height
            setTimeout(function () {
                revealTargets.forEach(function (el) { el.classList.add('is-visible'); });
            }, 1800);
        }
    }

    // PWA Install Prompt handler on /download page
    var deferredInstallPrompt = null;
    var pwaInstallBtn = document.getElementById('qn-pwa-install');
    var pwaMsg = document.getElementById('qn-pwa-msg');
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredInstallPrompt = e;
    });
    if (pwaInstallBtn) {
        pwaInstallBtn.addEventListener('click', function () {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                deferredInstallPrompt.userChoice.then(function (choice) {
                    if (pwaMsg) {
                        pwaMsg.textContent = choice.outcome === 'accepted'
                            ? 'QRNova installed successfully!'
                            : 'Installation dismissed. You can install anytime from your browser menu.';
                    }
                    deferredInstallPrompt = null;
                });
            } else if (pwaMsg) {
                pwaMsg.textContent = 'To install: on iPhone Safari tap Share → "Add to Home Screen"; on Chrome/Edge tap the install icon in the address bar.';
            }
        });
    }
})();
