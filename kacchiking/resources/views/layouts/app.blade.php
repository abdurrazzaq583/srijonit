<!DOCTYPE html>
<html lang="en" data-theme="kacchi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#bd4f16">

    <title>@yield('title', config('shop.name'))</title>
    <meta name="description" content="@yield('meta_description', 'Kacchi King - authentic Kacchi Biryani, mutton, beef & chicken biriyani. Physical shop and fast home delivery. Order online & cash on delivery.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Baloo+Da+2:wght@600;700;800&display=swap" rel="stylesheet">

    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-cream">

    <!-- Announcement bar -->
    @if (setting('announcement_text'))
        <div class="bg-charcoal px-4 py-2 text-center text-xs font-semibold text-brand-100 sm:text-sm">
            {{ setting('announcement_text') }}
        </div>
    @endif

    @include('partials.header')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')

    @include('partials.cart-drawer')

    <!-- Mobile sticky order bar -->
    <div x-data="{}" x-show="false" x-cloak></div>

    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-brand-100 bg-white/95 backdrop-blur lg:hidden"
         x-data="{ show: $store.cart.hasItems }"
         x-show="show"
         x-transition
         @cart:updated.window="show = $store.cart.hasItems">
        <div class="safe-bottom flex items-center gap-3 px-4 py-3">
            <div class="flex-1">
                <p class="text-[11px] font-medium text-base-content/60" x-text="$store.cart.count + ' item(s) in cart'"></p>
                <p class="font-display text-base font-bold text-brand-700">
                    <span x-text="money($store.cart.subtotal)"></span>
                </p>
            </div>
            <a href="{{ route('cart.index') }}" class="btn-brand btn-sm px-5">Checkout</a>
        </div>
    </div>

    <!-- Toast -->
    <div x-data="{ show: false, message: '' }"
         x-show="show" x-transition
         class="toast toast-center toast-top z-50 mt-16"
         @kk-toast.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 2600)">
        <div class="alert border-0 bg-charcoal text-sm font-semibold text-white shadow-lift">
            <x-icon name="check-circle" class="h-5 w-5 text-brand-300" />
            <span x-text="message"></span>
        </div>
    </div>

    <a href="https://wa.me/{{ config('shop.whatsapp') }}"
       target="_blank" rel="noopener"
       class="fixed bottom-24 right-4 z-30 flex h-12 w-12 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lift transition hover:scale-105 lg:bottom-6 lg:right-6"
       aria-label="WhatsApp order">
        <x-icon name="whatsapp" class="h-6 w-6" />
    </a>

    @stack('scripts')
</body>
</html>