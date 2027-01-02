try {
    importScripts('https://js.pusher.com/beams/service-worker.js');
} catch (error) {
    console.error('GauDev: Pusher Beams service worker could not be loaded.', error);
}

const CACHE_NAME = 'gaudev-pwa-v5';
const PRECACHE_CACHE = `${CACHE_NAME}-shell`;
const OFFLINE_URL = '/offline';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/manifest.webmanifest',
    '/favicon.ico',
    '/favicon.svg',
    '/favicon-16x16.png',
    '/favicon-32x32.png',
    '/favicon-48x48.png',
    '/apple-touch-icon.png',
    '/pwa-192.png',
    '/pwa-512.png',
    '/pwa-maskable-512.png',
    '/pwa-badge-96.png',
];

const safeSameOriginUrl = (candidate) => {
    try {
        const resolved = new URL(candidate || '/', self.location.origin);
        return resolved.origin === self.location.origin ? resolved.href : self.location.origin;
    } catch {
        return self.location.origin;
    }
};

const focusedApplicationClient = async () => {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

    return windows.find((client) => {
        try {
            return client.focused && new URL(client.url).origin === self.location.origin;
        } catch {
            return false;
        }
    }) || null;
};

const showExplicitPushNotification = (raw = {}) => {
    const title = typeof raw.title === 'string' && raw.title.trim() !== '' ? raw.title.trim() : '';
    const body = typeof raw.body === 'string' && raw.body.trim() !== '' ? raw.body.trim() : '';

    if (!title || !body) {
        console.warn('[push] charge utile incomplète', raw);
    }

    const tag = typeof raw.tag === 'string' && raw.tag.trim() !== '' ? raw.tag.trim() : undefined;
    const actions = Array.isArray(raw.actions) ? raw.actions.slice(0, 2) : [];
    const targetUrl = safeSameOriginUrl(raw.data?.url || raw.url || '/');

    return self.registration.showNotification(title || 'GauDev', {
        body: body || 'Ouvrez GauDev pour voir le détail.',
        icon: raw.icon || '/pwa-192.png',
        badge: raw.badge || '/pwa-badge-96.png',
        tag,
        renotify: Boolean(tag) && raw.renotify !== false,
        data: {
            url: targetUrl,
            type: raw.data?.type || raw.type || null,
            actions,
        },
        actions: actions
            .filter((item) => item && typeof item.action === 'string' && typeof item.title === 'string')
            .map((item) => ({ action: item.action, title: item.title })),
    });
};

if (self.PusherPushNotifications) {
    self.PusherPushNotifications.onNotificationReceived = ({ payload, pushEvent }) => {
        const notification = payload?.notification || {};
        const data = payload?.data || {};

        const work = (async () => {
            if (notification.hide_notification_if_site_has_focus === true) {
                const focusedClient = await focusedApplicationClient();

                if (focusedClient) {
                    focusedClient.postMessage({
                        type: 'gaudev-push-notification',
                        notification: {
                            title: notification.title,
                            body: notification.body,
                            tag: data.tag,
                            actions: data.actions,
                            data: {
                                notification_id: data.notification_id || null,
                                url: data.url || notification.deep_link || '/',
                                type: data.type || null,
                            },
                        },
                    });

                    return;
                }
            }

            await showExplicitPushNotification({
                title: notification.title,
                body: notification.body,
                icon: notification.icon,
                badge: data.badge,
                tag: data.tag,
                renotify: data.renotify,
                actions: data.actions,
                data: {
                    url: data.url || notification.deep_link || '/',
                    type: data.type || null,
                },
            });
        })();

        if (pushEvent && typeof pushEvent.waitUntil === 'function') {
            pushEvent.waitUntil(work);
        }
    };
}

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data?.json() ?? {};
    } catch {
        payload = { body: event.data?.text() };
    }

    if (payload?.data?.pusher && self.PusherPushNotifications?.onNotificationReceived) {
        return;
    }

    event.waitUntil(showExplicitPushNotification(payload));
});

self.addEventListener('notificationclick', (event) => {
    if (event.notification.data?.pusher) {
        return;
    }

    event.notification.close();

    if (event.action === 'later') {
        return;
    }

    const storedActions = Array.isArray(event.notification.data?.actions) ? event.notification.data.actions : [];
    const matchedAction = event.action
        ? storedActions.find((item) => item && item.action === event.action && typeof item.url === 'string' && item.url.trim() !== '')
        : null;
    const target = safeSameOriginUrl(matchedAction?.url || event.notification.data?.url || '/');

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            const same = list.find((client) => client.url === target);
            return same ? same.focus() : self.clients.openWindow(target);
        }),
    );
});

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
