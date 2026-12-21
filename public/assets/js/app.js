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

    // Mobile sidebar drawer toggle
    var sidebar = document.getElementById('qn-sidebar');
    var sidebarToggle = document.getElementById('qn-sidebar-toggle');
    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
        });
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 860 && sidebar.classList.contains('is-open')) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('is-open');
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
            if (!isPdf) {
                pdfStatus.classList.add('is-error');
                pdfStatus.textContent = 'Invalid file type. Only PDF documents are allowed.';
                pdfInput.value = '';
                return;
            }
            if (sizeMb > maxMb) {
                pdfStatus.classList.add('is-error');
                pdfStatus.textContent = 'File is too large (' + sizeMb.toFixed(1) + ' MB). Max allowed: ' + maxMb + ' MB.';
                pdfInput.value = '';
                return;
            }
            if (localOnly) {
                pdfStatus.textContent = 'Valid PDF: ' + file.name + ' (' + sizeMb.toFixed(2) + ' MB). Direct upload is disabled on InfinityFree — paste its Google Drive / HTTPS link below.';
            } else {
                pdfStatus.textContent = 'Ready to upload: ' + file.name + ' (' + sizeMb.toFixed(2) + ' MB)';
                var titleInput = document.getElementById('pdf-up-title');
                if (titleInput && !titleInput.value) {
                    titleInput.value = file.name.replace(/\.pdf$/i, '');
                }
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
