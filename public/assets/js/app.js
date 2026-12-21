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
})();
