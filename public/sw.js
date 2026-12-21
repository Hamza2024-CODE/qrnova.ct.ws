/* QRNova Service Worker — Phase 14 PWA
 * SECURITY RULE: Never cache authenticated/private routes (/dashboard, /admin, /login, /register, /logout, /r/).
 */
'use strict';

var CACHE_NAME = 'qrnova-static-v1';
var PRECACHE_URLS = [
    './assets/css/app.css',
    './assets/js/app.js',
    './assets/icons/qrnova-icon.svg',
    './offline'
];

var PRIVATE_PREFIXES = ['/dashboard', '/admin', '/login', '/register', '/logout', '/forgot-password', '/r/', '/health'];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(PRECACHE_URLS).catch(function () {});
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) { return k !== CACHE_NAME; })
                    .map(function (k) { return caches.delete(k); })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    var url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    for (var i = 0; i < PRIVATE_PREFIXES.length; i++) {
        if (url.pathname.indexOf(PRIVATE_PREFIXES[i]) !== -1) {
            return; // Always network-only for private/dynamic/authenticated routes
        }
    }

    // Static assets: cache-first
    if (url.pathname.indexOf('/assets/') !== -1) {
        event.respondWith(
            caches.match(req).then(function (cached) {
                return cached || fetch(req).then(function (resp) {
                    if (resp && resp.status === 200) {
                        var copy = resp.clone();
                        caches.open(CACHE_NAME).then(function (cache) { cache.put(req, copy); });
                    }
                    return resp;
                });
            })
        );
        return;
    }

    // Public HTML navigation: network-first with offline fallback
    if (req.headers.get('accept') && req.headers.get('accept').indexOf('text/html') !== -1) {
        event.respondWith(
            fetch(req).catch(function () {
                return caches.match('./offline');
            })
        );
    }
});
