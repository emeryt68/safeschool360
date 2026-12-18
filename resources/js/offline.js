// F-18: zapis procedury offline wyłącznie po świadomej akcji użytkownika.
const CACHE = 'ss-procedures';
const INDEX = 'ss-offline-procedures';

export function offlineProcedures(url, version, allowed) {
    return {
        saved: false, savedAt: null, stale: false, busy: false, error: null, allowed,
        init() {
            const idx = JSON.parse(localStorage.getItem(INDEX) || '{}');
            const rec = idx[url];
            if (rec) { this.saved = true; this.savedAt = rec.at; this.stale = rec.version !== version; }
        },
        async save() {
            if (!this.allowed) return;
            this.busy = true;
            try {
                const cache = await caches.open(CACHE);
                const r = await fetch(url + '?offline=1', { credentials: 'same-origin' });
                if (!r.ok) throw new Error();
                await cache.put(url, r);
                const idx = JSON.parse(localStorage.getItem(INDEX) || '{}');
                idx[url] = { version, at: new Date().toLocaleString('pl-PL') };
                localStorage.setItem(INDEX, JSON.stringify(idx));
                this.saved = true; this.savedAt = idx[url].at; this.stale = false;
            } catch (_) { this.error = 'Nie udało się zapisać procedury offline.'; } finally { this.busy = false; }
        },
        async remove() {
            const cache = await caches.open(CACHE);
            await cache.delete(url);
            const idx = JSON.parse(localStorage.getItem(INDEX) || '{}');
            delete idx[url];
            localStorage.setItem(INDEX, JSON.stringify(idx));
            this.saved = false;
        },
    };
}
