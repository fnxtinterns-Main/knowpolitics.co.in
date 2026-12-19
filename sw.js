// sw.js - KnowPolitics PWA Service Worker (Network-First for Assets so updates apply immediately)
const CACHE_NAME = 'knowpolitics-v5';
const STATIC_ASSETS = [
    '/assets/css/tailwind.min.css',
    '/assets/css/style.css',
    '/assets/js/main.js?v=5',
    '/assets/images/logo.jpg',
    '/assets/images/favicon.png',
    '/manifest.json'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;

    // Network-first for /assets/ and manifest.json so code/UI fixes take effect immediately, with offline cache fallback
    if (url.pathname.startsWith('/assets/') || url.pathname === '/manifest.json') {
        event.respondWith(
            fetch(event.request).then((resp) => {
                if (resp && resp.ok) {
                    const clone = resp.clone();
                    caches.open(CACHE_NAME).then((c) => c.put(event.request, clone)).catch(() => {});
                }
                return resp;
            }).catch(() => caches.match(event.request))
        );
    }
});
