/* Education Insight 24/7 — service worker: offline page + cache-first static assets, network-first pages */
const VERSION = 'ei-v1';
const STATIC = ['/offline', '/favicon.svg', '/images/logo.svg', '/images/placeholder.svg'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSION).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== location.origin) return;
    if (url.pathname.startsWith('/ei-panel') || url.pathname.startsWith('/livewire') || url.pathname.startsWith('/ajax')) return;

    // Static build assets & images: cache first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/storage/') || url.pathname.startsWith('/images/')) {
        e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
            if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
            return res;
        })));
        return;
    }

    // HTML pages: network first, fall back to cache, then offline page
    if (req.headers.get('accept')?.includes('text/html')) {
        e.respondWith(fetch(req).then((res) => {
            if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
            return res;
        }).catch(() => caches.match(req).then((hit) => hit || caches.match('/offline'))));
    }
});
