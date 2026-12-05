/**
 * "En direct du four" — client side.
 *
 * Server state arrives through Livewire re-renders triggered by Echo events on the
 * public "oven" channel. Between two events, everything that depends on time
 * (progress bars, countdowns, "sorti il y a X min", counters) runs here.
 */

const POLL_INTERVAL = 30_000;
const STORAGE_KEY = 'atelier-doree:notify';

const minutesBetween = (from, to) => Math.max(0, Math.round((to - from) / 60_000));

function readStorage() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') ?? {};
    } catch {
        return {};
    }
}

function writeStorage(value) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(value));
    } catch {
        // Private mode / blocked storage: the watch list simply lives for this page only.
    }
}

/** US-05 — fall back to polling every 30 s while the WebSocket is unavailable. */
function watchConnection(store) {
    let timer = null;

    const startPolling = () => {
        if (timer) return;
        store.polling = true;
        timer = setInterval(() => window.Livewire?.dispatch('oven-refresh'), POLL_INTERVAL);
    };

    const stopPolling = () => {
        if (!timer) return;
        clearInterval(timer);
        timer = null;
        store.polling = false;
        window.Livewire?.dispatch('oven-refresh'); // catch up on anything missed
    };

    const connection = window.Echo?.connector?.pusher?.connection;

    if (!connection) {
        startPolling();
        return;
    }

    connection.bind('state_change', ({ current }) => (current === 'connected' ? stopPolling() : startPolling()));
    connection.bind('error', startPolling);

    // Give the socket a few seconds to connect on first load before declaring it down.
    setTimeout(() => connection.state !== 'connected' && startPolling(), 5_000);
}

/** US-04 — "Me prévenir": browser notification when the next batch of a product is ready. */
function listenForReadyBatches(store) {
    window.Echo?.channel('oven').listen('.batch.status-changed', ({ batch }) => {
        if (batch?.status !== 'ready' || !store.has(batch.product.slug)) return;

        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(`${batch.product.name} sort du four`, {
                body: `${batch.remaining_quantity} pièces toutes chaudes vous attendent chez Atelier Dorée.`,
                tag: `ready-${batch.product.slug}`,
            });
        }

        store.forget(batch.product.slug);
    });
}

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.store('live', { polling: false });

    /** Latest available quantity per product hashid, fed by StockUpdated events. */
    Alpine.store('stock', {});

    Alpine.data('availability', (productId, initial) => ({
        get quantity() {
            return Alpine.store('stock')[productId] ?? initial;
        },
    }));

    Alpine.store('notify', {
        watched: readStorage(),

        has(slug) {
            return Object.hasOwn(this.watched, slug);
        },

        async toggle(slug, name) {
            if (this.has(slug)) {
                this.forget(slug);
                return;
            }

            // The permission prompt is only ever triggered by this click.
            if ('Notification' in window && Notification.permission === 'default') {
                await Notification.requestPermission();
            }

            if (!('Notification' in window) || Notification.permission !== 'granted') {
                window.alert('Activez les notifications de votre navigateur pour être prévenu·e.');
                return;
            }

            this.watched = { ...this.watched, [slug]: name };
            writeStorage(this.watched);
        },

        forget(slug) {
            const { [slug]: _removed, ...rest } = this.watched;
            this.watched = rest;
            writeStorage(rest);
        },
    });

    Alpine.data('ovenLive', () => ({
        get polling() {
            return Alpine.store('live').polling;
        },
    }));

    /** Progress + "Prêt dans X min", computed every second from data-started / data-ready. */
    Alpine.data('batchTimer', () => ({
        progress: 0,
        label: '',
        timer: null,

        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1_000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        tick() {
            const started = Date.parse(this.$el.dataset.started);
            const ready = Date.parse(this.$el.dataset.ready);
            const now = Date.now();

            if (Number.isNaN(started) || Number.isNaN(ready)) {
                this.progress = 0;
                this.label = 'En préparation';
                return;
            }

            this.progress = Math.min(1, Math.max(0, (now - started) / Math.max(1, ready - started)));
            const left = minutesBetween(now, ready);
            this.label = now >= ready ? 'Sort du four d’un instant à l’autre' : left <= 1 ? 'Prêt dans 1 min' : `Prêt dans ${left} min`;
        },
    }));

    /** "Sorti du four il y a X min". */
    Alpine.data('sinceTimer', () => ({
        label: '',
        timer: null,

        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 30_000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        tick() {
            const ready = Date.parse(this.$el.dataset.ready);
            const minutes = minutesBetween(ready, Date.now());

            if (minutes < 1) this.label = 'Sorti du four à l’instant';
            else if (minutes < 60) this.label = `Sorti du four il y a ${minutes} min`;
            else this.label = `Sorti du four il y a ${Math.floor(minutes / 60)} h ${String(minutes % 60).padStart(2, '0')}`;
        },
    }));

    /** Smoothly counts towards data-target whenever Livewire morphs a new value in. */
    Alpine.data('counter', () => ({
        value: 0,
        observer: null,
        frame: null,

        init() {
            this.value = Number(this.$el.dataset.target) || 0;
            this.observer = new MutationObserver(() => this.animateTo(Number(this.$el.dataset.target) || 0));
            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-target'] });
        },

        destroy() {
            this.observer?.disconnect();
            cancelAnimationFrame(this.frame);
        },

        animateTo(target) {
            cancelAnimationFrame(this.frame);

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.value = target;
                return;
            }

            const from = this.value;
            const start = performance.now();
            const duration = 900;

            const step = (now) => {
                const t = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - t, 3); // easeOutCubic
                this.value = Math.round(from + (target - from) * eased);
                if (t < 1) this.frame = requestAnimationFrame(step);
            };

            this.frame = requestAnimationFrame(step);
        },
    }));

    watchConnection(Alpine.store('live'));
    listenForReadyBatches(Alpine.store('notify'));

    window.Echo?.channel('oven').listen('.stock.updated', ({ product }) => {
        Alpine.store('stock')[product.id] = product.available_quantity;
    });
});
