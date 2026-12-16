const cachePrefix = 'doafacil-home-';
const cacheName = `${cachePrefix}v6`;
const offlinePage = '/offline';
const assets = [
    '/css/app.css',
    '/js/app.js',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    const precache = [offlinePage, ...assets]
        .map((path) => new Request(path, { credentials: 'omit', cache: 'reload', redirect: 'error' }));

    event.waitUntil(caches.open(cacheName)
        .then((cache) => cache.addAll(precache))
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
    const isPage = request.mode === 'navigate';

    if (request.method !== 'GET' || url.origin !== self.location.origin
        || url.pathname === '/api' || url.pathname.startsWith('/api/')
        || (!isPage && !assets.includes(url.pathname))) {
        return;
    }

    // Rede primeiro. Só os recursos estáticos da lista fixa são atualizados no cache;
    // páginas (inclusive autenticadas) nunca são armazenadas, apenas substituídas por /offline.
    event.respondWith(fetch(request).then((response) => {
        if (!isPage && response.ok && response.type === 'basic') {
            const copy = response.clone();

            event.waitUntil(caches.open(cacheName).then((cache) => cache.put(url.pathname, copy)));
        }

        return response;
    }).catch(async () => {
        const cache = await caches.open(cacheName);

        return (await cache.match(isPage ? offlinePage : url.pathname)) ?? Response.error();
    }));
});
