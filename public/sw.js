/* Education Insight 24/7 — service worker: offline page, cache-first static assets, network-first pages.
   Works at the domain root or in a sub-folder (base path is taken from the registration scope). */
const VERSION = 'ei-v2';
const BASE = new URL(self.registration.scope).pathname.replace(/\/$/, '');
const STATIC = ['/offline', '/images/favicon.png', '/images/logo-header.png', '/images/placeholder.svg'].map((p) => BASE + p);

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSION).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== location.origin || !url.pathname.startsWith(BASE + '/')) return;
    const path = url.pathname.slice(BASE.length);
    // never cache the admin panel, Livewire or AJAX endpoints
    if (/^\/(ei-panel|livewire|ajax|account|login|logout)/.test(path)) return;

    if (/^\/(build|storage|images)\//.test(path)) {
        e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
            if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
            return res;
        })));
        return;
    }

    if (req.headers.get('accept')?.includes('text/html')) {
        e.respondWith(fetch(req).then((res) => {
            if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
            return res;
        }).catch(() => caches.match(req).then((hit) => hit || caches.match(BASE + '/offline'))));
    }
});
