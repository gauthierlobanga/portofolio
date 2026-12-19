const CACHE_NAME = 'gaudev-pwa-v2';
const PRECACHE_CACHE = `${CACHE_NAME}-shell`;
const OFFLINE_URL = '/offline';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/manifest.webmanifest',
    '/favicon.ico',
    '/favicon.svg',
    '/apple-touch-icon.png',
    '/pwa-192.png',
    '/pwa-512.png',
    '/pwa-maskable-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(PRECACHE_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME && key !== PRECACHE_CACHE)
                    .map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (
        url.pathname.startsWith('/livewire')
        || url.pathname.startsWith('/admin')
        || url.pathname.startsWith('/dashboard')
        || url.pathname.startsWith('/api/')
        || url.pathname.startsWith('/assessments/')
        || url.pathname.startsWith('/paiements/')
    ) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, copy);
                        }).catch(() => {});
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    return cached || caches.match(OFFLINE_URL);
                }),
        );
        return;
    }

    const isStaticAsset =
        url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/images/')
        || url.pathname.startsWith('/fonts/')
        || url.pathname.endsWith('.css')
        || url.pathname.endsWith('.js')
        || url.pathname.endsWith('.woff')
        || url.pathname.endsWith('.woff2');

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, copy);
                        }).catch(() => {});
                    }
                    return response;
                });
            }),
        );
    }
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = {};
    }

    const title = String(payload.title || 'GauDev');
    const options = {
        body: String(payload.body || 'Nouvelle notification GauDev'),
        icon: '/pwa-192.png',
        badge: '/pwa-192.png',
        data: {
            url: String(payload.url || '/dashboard'),
        },
        tag: String(payload.tag || 'gaudev-notification'),
        renotify: Boolean(payload.renotify),
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = event.notification.data?.url || '/dashboard';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((clients) => {
                const matchingClient = clients.find((client) =>
                    new URL(client.url).origin === self.location.origin,
                );

                if (matchingClient) {
                    return matchingClient.navigate(targetUrl).then((client) => client?.focus());
                }

                return self.clients.openWindow(targetUrl);
            }),
    );
});
