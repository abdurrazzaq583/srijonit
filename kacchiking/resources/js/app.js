import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

const money = (value) => (Number(value) || 0).toFixed(2);

const CART_KEY = 'kk_cart';
const CART_EXPIRES_MS = 1000 * 60 * 60 * 24 * 7;

const readCart = () => {
    try {
        const raw = localStorage.getItem(CART_KEY);

        if (!raw) return {};

        const parsed = JSON.parse(raw);

        if (!parsed || typeof parsed !== 'object' || !parsed.expires) return {};

        if (Date.now() > parsed.expires) {
            localStorage.removeItem(CART_KEY);

            return {};
        }

        return parsed.items || {};
    } catch {
        return {};
    }
};

const writeCart = (items) => {
    localStorage.setItem(
        CART_KEY,
        JSON.stringify({ items, expires: Date.now() + CART_EXPIRES_MS }),
    );
};

Alpine.store('cart', {
    items: readCart(),

    get lines() {
        return Object.values(this.items);
    },

    get count() {
        return this.lines.reduce((total, line) => total + line.qty, 0);
    },

    get subtotal() {
        return this.lines.reduce((total, line) => total + line.price * line.qty, 0);
    },

    get hasItems() {
        return this.count > 0;
    },

    unitPrice(item) {
        const base = Number(item.price) || 0;
        const extra = (item.addons || []).reduce(
            (total, addon) => total + Number(addon.price || 0) * Number(addon.qty || 1),
            0,
        );

        return base + extra;
    },

    add(payload, qty = 1) {
        const addonKey = (payload.addons || [])
            .map((addon) => `${addon.id}:${addon.qty}`)
            .sort()
            .join('|');
        const key = `${payload.id}::${payload.variant || ''}::${addonKey}`;
        const existing = this.items[key];

        if (existing) {
            existing.qty += Number(qty) || 1;
        } else {
            this.items[key] = {
                id: payload.id,
                name: payload.name,
                slug: payload.slug || '',
                image: payload.image || '',
                variant: payload.variant || '',
                price: Number(payload.price) || 0,
                qty: Number(qty) || 1,
                addons: payload.addons || [],
            };
        }

        this.persist();
        this.toast(`${payload.name} cart e add holo`);
    },

    setQty(key, qty) {
        const line = this.items[key];

        if (!line) return;

        const next = Math.max(0, Number(qty) || 0);

        if (next === 0) {
            delete this.items[key];
        } else {
            line.qty = next;
        }

        this.persist();
    },

    remove(key) {
        delete this.items[key];
        this.persist();
    },

    clear() {
        this.items = {};
        this.persist();
    },

    persist() {
        writeCart(this.items);

        this.dispatch('cart:updated');
    },

    toast(message) {
        window.dispatchEvent(new CustomEvent('kk-toast', { detail: { message } }));
    },

    payload() {
        return this.lines.map((line) => ({
            product_id: line.id,
            variant: line.variant || null,
            qty: line.qty,
            addons: (line.addons || []).map((addon) => ({
                id: addon.id,
                name: addon.name,
                price: Number(addon.price) || 0,
                qty: Number(addon.qty) || 1,
            })),
        }));
    },
});

Alpine.start();