@extends('layouts.app')

@section('title', 'Cart — '.config('shop.name'))

@section('content')

<section class="bg-brand-50/40 border-b border-brand-100 py-6">
    <div class="container-kk">
        <nav class="text-sm text-base-content/60">
            <a href="{{ route('home') }}" class="hover:text-brand-700">Home</a>
            <span class="mx-2">/</span>
            <span class="text-charcoal">Cart</span>
        </nav>
        <h1 class="mt-2 font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Your Cart</h1>
    </div>
</section>

<section class="section-pad" x-data="cartPage()">
    <div class="container-kk grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <template x-if="!items.length">
                <div class="card-kk flex flex-col items-center gap-3 px-6 py-16 text-center">
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                        <x-icon name="basket" class="h-9 w-9" />
                    </span>
                    <h2 class="font-display text-xl font-extrabold text-charcoal">Your cart is empty</h2>
                    <p class="text-sm text-base-content/60">Looks like you haven't added anything yet.</p>
                    <a href="{{ route('menu.index') }}" class="btn-brand btn-sm mt-2">
                        Browse Menu <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </template>

            <template x-if="items.length">
                <div class="card-kk divide-y divide-brand-100">
                    <template x-for="(line, key) in items" :key="key">
                        <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                            <img :src="line.image" :alt="line.name" class="h-24 w-24 rounded-xl object-cover sm:h-20 sm:w-20">
                            <div class="flex-1">
                                <p class="font-display text-base font-bold text-charcoal" x-text="line.name"></p>
                                <p class="text-xs text-base-content/55" x-text="line.variant || ''"></p>
                                <template x-if="line.addons && line.addons.length">
                                    <p class="mt-1 text-[11px] text-brand-600" x-text="line.addons.map(a => '+ ' + a.name + ' x' + a.qty).join(', ')"></p>
                                </template>
                            </div>
                            <div class="flex items-center justify-between gap-4 sm:justify-end">
                                <div class="join border border-brand-200">
                                    <button type="button" class="btn join-item btn-xs" @click="dec(key)"><x-icon name="minus" class="h-3 w-3" /></button>
                                    <span class="btn btn-xs join-item pointer-events-none px-2.5 text-xs font-bold" x-text="line.qty"></span>
                                    <button type="button" class="btn join-item btn-xs" @click="inc(key)"><x-icon name="plus" class="h-3 w-3" /></button>
                                </div>
                                <div class="text-right">
                                    <p class="font-display text-lg font-extrabold text-brand-700" x-text="money(unit(line) * line.qty)"></p>
                                    <button type="button" @click="remove(key)" class="mt-0.5 text-xs text-base-content/40 hover:text-error">Remove</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="lg:col-span-4">
            <div class="card-kk sticky top-24 p-5">
                <h2 class="font-display text-lg font-bold text-charcoal">Order Summary</h2>

                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-base-content/60">Subtotal (<span x-text="$store.cart.count"></span> items)</span>
                        <span class="font-semibold" x-text="money($store.cart.subtotal)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-base-content/60">Delivery</span>
                        <span x-text="fee === 0 ? 'FREE' : money(fee)"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="discount > 0">
                        <span class="text-base-content/60">Discount</span>
                        <span class="text-accent" x-text="'- ' + money(discount)"></span>
                    </div>
                    <div class="flex items-center justify-between border-t border-brand-100 pt-2 text-base">
                        <span class="font-semibold">Total</span>
                        <span class="font-display text-xl font-extrabold text-brand-700" x-text="money(total)"></span>
                    </div>
                </div>

                <form method="POST" action="{{ route('checkout.preview') }}" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="items" :value="JSON.stringify(formItems)">
                    <button class="btn-brand btn-block"
                            :disabled="!$store.cart.hasItems"
                            :class="!$store.cart.hasItems ? 'pointer-events-none opacity-50' : ''">
                        Checkout Securely <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>

                <p class="mt-3 text-center text-[11px] text-base-content/50">
                    By placing order you agree to our terms &amp; privacy policy
                </p>
            </div>
        </div>
    </div>
</section>

<script>
function cartPage() {
    return {
        items: Alpine.store('cart') ? Object.values(Alpine.store('cart').items) : [],
        fee: 0,
        discount: 0,
        total: 0,
        coupon: '',
        formItems: [],

        init() {
            this.sync();
            window.addEventListener('cart:updated', () => this.sync());
        },

        sync() {
            const store = Alpine.store('cart');
            this.items = Object.entries(store.items).map(([key, line]) => ({ key, ...line }));
            this.formItems = this.items.map(line => ({
                product_id: line.id,
                variant: line.variant || null,
                qty: line.qty,
                addons: (line.addons || []).map(a => ({ id: a.id, qty: a.qty }))
            }));
            this.fetchSummary();
        },

        fetchSummary() {
            fetch('{{ route('cart.summary') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ items: this.formItems })
            })
            .then(r => r.json())
            .then(d => {
                this.fee = d.delivery_fee;
                this.discount = d.discount;
                this.total = d.total;
            });
        },

        unit(line) {
            return Alpine.store('cart').unitPrice(line);
        },

        inc(key) {
            const store = Alpine.store('cart');
            store.setQty(key, (store.items[key].qty || 0) + 1);
        },

        dec(key) {
            const store = Alpine.store('cart');
            store.setQty(key, (store.items[key].qty || 0) - 1);
        },

        remove(key) {
            Alpine.store('cart').remove(key);
        },

        money(val) {
            return '{{ config('shop.currency') }}' + Number(val || 0).toFixed(0);
        }
    }
}
</script>

@endsection