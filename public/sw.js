/* SafeSchool360 service worker (F-25, F-18).
 * Buforuje wyłącznie zasoby statyczne i procedury zapisane świadomie przez użytkownika.
 * Odpowiedzi prywatne (no-store) nie są buforowane. */
const STATIC = 'ss-static-v1';
const PROCEDURES = 'ss-procedures';

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(STATIC).then((c) => c.addAll(['/offline.html', '/manifest.webmanifest', '/icons/icon-192.png'])));
    self.skipWaiting();
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('ss-static-') && k !== STATIC).map((k) => caches.delete(k)))));
    self.clients.claim();
});

self.addEventListener('fetch', (e) => {
    const url = new URL(e.request.url);
    if (e.request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        e.respondWith(caches.open(STATIC).then(async (c) => {
            const hit = await c.match(e.request);
            if (hit) return hit;
            const r = await fetch(e.request);
            if (r.ok) c.put(e.request, r.clone());
            return r;
        }));
        return;
    }

    if (e.request.mode === 'navigate') {
        e.respondWith(fetch(e.request).catch(async () => {
            if (url.pathname.startsWith('/procedures/')) {
                const hit = await (await caches.open(PROCEDURES)).match(url.pathname);
                if (hit) return hit;
            }
            return caches.match('/offline.html');
        }));
    }
});

self.addEventListener('push', (e) => {
    let data = { title: 'SafeSchool360', body: 'Masz nowe powiadomienie.', url: '/notifications' };
    try { data = { ...data, ...e.data.json() }; } catch (_) {}
    e.waitUntil(self.registration.showNotification(data.title, { body: data.body, icon: '/icons/icon-192.png', data: { url: data.url } }));
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    e.waitUntil(self.clients.openWindow(e.notification.data?.url || '/notifications'));
});
