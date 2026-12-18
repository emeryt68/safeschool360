// F-06: zoom 100–400%, przesuwanie, reset, obsługa myszy, dotyku i klawiatury.
export function mapViewer() {
    return {
        scale: 1, x: 0, y: 0, dragging: false, start: null, pointers: new Map(), pinchDist: null,
        init() {
            this.$nextTick(() => this.bindObjects());
            this.$watch('$wire.selected', () => this.highlight());
            window.Livewire?.hook('commit', ({ succeed }) => succeed(() => this.$nextTick(() => this.bindObjects())));
        },
        bindObjects() {
            this.$refs.inner?.querySelectorAll('.map-object').forEach((el) => {
                const id = el.id;
                const allowed = el.hasAttribute('data-location');
                el.setAttribute('tabindex', allowed ? '0' : '-1');
                el.onclick = () => allowed && this.$wire.select(el.dataset.location);
                el.onkeydown = (e) => {
                    if (allowed && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); this.$wire.select(el.dataset.location); }
                };
            });
            this.markers();
            this.highlight();
        },
        // F-07: znacznik = ikona + tekst; tylko dla zgłoszeń widocznych dla użytkownika (atrybuty wstawia serwer).
        markers() {
            const NS = 'http://www.w3.org/2000/svg';
            this.$refs.inner?.querySelectorAll('.ss-marker').forEach((m) => m.remove());
            this.$refs.inner?.querySelectorAll('.map-object[data-count]').forEach((el) => {
                const b = el.getBBox();
                const g = document.createElementNS(NS, 'g');
                g.setAttribute('class', 'ss-marker'); g.setAttribute('aria-hidden', 'true'); g.setAttribute('pointer-events', 'none');
                const resolved = el.dataset.status === 'resolved';
                const label = `${resolved ? '✔' : '!'} ${el.dataset.count}`;
                const r = document.createElementNS(NS, 'rect');
                Object.entries({ x: b.x + b.width - 34, y: b.y + 3, width: 31, height: 16, rx: 8, fill: resolved ? '#15803d' : '#b45309' }).forEach(([k, v]) => r.setAttribute(k, v));
                const t = document.createElementNS(NS, 'text');
                Object.entries({ x: b.x + b.width - 18.5, y: b.y + 15, 'font-size': 11, 'text-anchor': 'middle', fill: '#fff', 'font-weight': 'bold' }).forEach(([k, v]) => t.setAttribute(k, v));
                t.textContent = label;
                g.append(r, t);
                el.parentNode.appendChild(g);
            });
        },
        highlight() {
            this.$refs.inner?.querySelectorAll('.map-object').forEach((el) => {
                el.classList.toggle('is-selected', el.dataset.location && el.dataset.location === this.$wire.selected);
            });
        },
        get transform() { return `translate(${this.x}px, ${this.y}px) scale(${this.scale})`; },
        zoom(f, cx = null, cy = null) {
            const rect = this.$refs.viewport.getBoundingClientRect();
            cx ??= rect.width / 2; cy ??= rect.height / 2;
            const ns = Math.min(4, Math.max(1, this.scale * f));
            this.x = cx - ((cx - this.x) * ns) / this.scale;
            this.y = cy - ((cy - this.y) * ns) / this.scale;
            this.scale = ns;
            this.clamp();
        },
        reset() { this.scale = 1; this.x = 0; this.y = 0; },
        clamp() {
            const r = this.$refs.viewport.getBoundingClientRect();
            const w = r.width * this.scale; const h = this.$refs.inner.offsetHeight * this.scale;
            this.x = Math.min(0, Math.max(r.width - w, this.x));
            this.y = Math.min(0, Math.max(Math.min(0, r.height - h), this.y));
            if (this.scale === 1) { this.x = 0; }
        },
        wheel(e) { e.preventDefault(); const r = this.$refs.viewport.getBoundingClientRect(); this.zoom(e.deltaY < 0 ? 1.2 : 1 / 1.2, e.clientX - r.left, e.clientY - r.top); },
        down(e) {
            this.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (this.pointers.size === 1) this.start = { px: e.clientX, py: e.clientY, x: this.x, y: this.y, moved: false };
        },
        move(e) {
            if (!this.pointers.has(e.pointerId)) return;
            this.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (this.pointers.size === 2) {
                const [a, b] = [...this.pointers.values()];
                const d = Math.hypot(a.x - b.x, a.y - b.y);
                if (this.pinchDist) this.zoom(d / this.pinchDist);
                this.pinchDist = d;
                return;
            }
            if (!this.start) return;
            const dx = e.clientX - this.start.px; const dy = e.clientY - this.start.py;
            if (Math.abs(dx) + Math.abs(dy) > 4) this.start.moved = true;
            if (this.start.moved && this.scale > 1) { this.x = this.start.x + dx; this.y = this.start.y + dy; this.clamp(); }
        },
        up(e) {
            this.pointers.delete(e.pointerId);
            if (this.pointers.size < 2) this.pinchDist = null;
            if (this.start?.moved) { e.preventDefault(); e.stopPropagation(); }
            if (this.pointers.size === 0) this.start = null;
        },
        key(e) {
            const step = 40;
            const map = { '+': () => this.zoom(1.25), '=': () => this.zoom(1.25), '-': () => this.zoom(0.8), '0': () => this.reset(),
                ArrowLeft: () => { this.x += step; }, ArrowRight: () => { this.x -= step; }, ArrowUp: () => { this.y += step; }, ArrowDown: () => { this.y -= step; } };
            if (map[e.key] && e.target === this.$refs.viewport) { e.preventDefault(); map[e.key](); this.clamp(); }
        },
    };
}
