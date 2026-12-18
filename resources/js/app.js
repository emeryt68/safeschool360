import '@tabler/core/dist/js/tabler.min.js';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { mapViewer } from './map';
import { offlineProcedures } from './offline';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
const userId = document.querySelector('meta[name="user-id"]')?.content;

// --- Alpine (dostarczane przez Livewire) ---
document.addEventListener('alpine:init', () => {
    window.Alpine.data('mapViewer', mapViewer);
    window.Alpine.data('offlineProcedures', offlineProcedures);
});

// --- Stan offline (F-26) ---
function updateOnline() {
    document.querySelectorAll('[data-offline-banner]').forEach((el) => el.classList.toggle('d-none', navigator.onLine));
    document.querySelectorAll('[data-requires-network]').forEach((el) => { el.toggleAttribute('data-offline', !navigator.onLine); });
}
window.addEventListener('online', updateOnline);
window.addEventListener('offline', updateOnline);
document.addEventListener('DOMContentLoaded', updateOnline);

// --- Skrzynka: Reverb (F-14) z odpytywaniem co 30 s jako fallback (F-15) ---
async function refreshInbox() {
    if (!userId || document.hidden || !navigator.onLine) return;
    try {
        const r = await fetch('/api/v1/notifications?unread=1&count_only=1', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) return;
        const { unread } = await r.json();
        document.querySelectorAll('[data-inbox-count]').forEach((el) => {
            el.textContent = unread > 0 ? unread : '';
            el.classList.toggle('d-none', unread === 0);
        });
        window.Livewire?.dispatch('inbox-updated');
    } catch (_) { /* brak sieci – stan offline obsługuje baner */ }
}

let realtime = false;
const key = import.meta.env.VITE_REVERB_APP_KEY;
if (userId && key) {
    window.Pusher = Pusher;
    try {
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key,
            wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
            wsPort: import.meta.env.VITE_REVERB_PORT || 80,
            wssPort: import.meta.env.VITE_REVERB_PORT || 443,
            forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'https') === 'https',
            enabledTransports: ['ws', 'wss'],
            authEndpoint: '/broadcasting/auth',
            auth: { headers: { 'X-CSRF-TOKEN': csrf() } },
        });
        // Zdarzenie zawiera tylko identyfikator – stan pobieramy po HTTPS.
        window.Echo.private(`users.${userId}`).listen('.inbox.updated', () => refreshInbox());
        window.Echo.connector.pusher.connection.bind('state_change', (s) => { realtime = s.current === 'connected'; });
    } catch (_) { realtime = false; }
}
if (userId) {
    setInterval(() => { if (!realtime) refreshInbox(); }, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshInbox(); });
}

// --- PWA: service worker, Web Push po akcji użytkownika (F-25) ---
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const raw = atob((base64String + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

window.ssEnablePush = async (btn) => {
    const vapid = document.querySelector('meta[name="vapid-key"]')?.content;
    const out = document.querySelector('[data-push-status]');
    const say = (t) => { if (out) out.textContent = t; };
    if (!vapid || !('PushManager' in window)) return say('Powiadomienia push nie są dostępne na tym urządzeniu.');
    btn.disabled = true;
    try {
        const perm = await Notification.requestPermission();
        if (perm !== 'granted') return say('Odmówiono zgody. Aplikacja działa dalej bez powiadomień push.');
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(vapid) });
        const r = await fetch('/api/v1/push-subscriptions', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ ...sub.toJSON(), device_label: navigator.userAgent.slice(0, 120) }),
        });
        say(r.ok ? 'Powiadomienia push włączone na tym urządzeniu.' : 'Nie udało się zapisać subskrypcji.');
    } catch (_) {
        say('Nie udało się włączyć powiadomień push.');
    } finally { btn.disabled = false; }
};

// Wylogowanie: usuń procedury offline i subskrypcję push z tego urządzenia (F-18).
document.addEventListener('submit', async (e) => {
    if (!e.target.matches('[data-logout-form]')) return;
    e.preventDefault();
    try {
        await caches.delete('ss-procedures');
        localStorage.removeItem('ss-offline-procedures');
        const reg = await navigator.serviceWorker?.getRegistration();
        const sub = await reg?.pushManager?.getSubscription();
        if (sub) {
            await fetch('/api/v1/push-subscriptions', { method: 'DELETE', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ endpoint: sub.endpoint }) });
            await sub.unsubscribe();
        }
    } catch (_) { /* kontynuuj wylogowanie */ }
    e.target.submit();
});
if (document.querySelector('meta[name="clear-offline"]')) {
    caches?.delete('ss-procedures');
    localStorage.removeItem('ss-offline-procedures');
}
