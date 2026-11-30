const cachePrefix = 'doafacil-home-';
const cacheName = `${cachePrefix}v2`;
const assets = [
    '/css/app.css',
    '/js/app.js',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    const offline = new Request('/offline', { credentials: 'omit', cache: 'reload' });

    event.waitUntil(caches.open(cacheName)
        .then((cache) => cache.addAll([offline, ...assets]))
        .then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        const obsoleteKeys = keys.filter((key) => key.startsWith(cachePrefix) && key !== cacheName);

        await Promise.all(obsoleteKeys.map((key) => caches.delete(key)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    const isHome = request.mode === 'navigate' && url.pathname === '/';

    if (request.method !== 'GET' || url.origin !== self.location.origin
        || (!isHome && !assets.includes(url.pathname))) {
        return;
    }

    event.respondWith(fetch(request).catch(async () => {
        const cache = await caches.open(cacheName);

        return (await cache.match(isHome ? '/offline' : url.pathname)) ?? Response.error();
    }));
});
