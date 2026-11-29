@php
    $navCategories = \App\Models\Category::query()->active()->ordered()->take(8)->get();
    $routeIs = fn (string $name) => request()->routeIs($name) ? 'font-bold text-brand-700' : 'text-charcoal/80 hover:text-brand-700';
@endphp

<header x-data="{ open: false, search: false, scrolled: false }"
        @scroll.window="scrolled = window.scrollY > 20"
        class="sticky top-0 z-40 border-b transition-all duration-300"
        :class="scrolled ? 'border-brand-100 bg-white/95 shadow-soft backdrop-blur' : 'border-transparent bg-white/80 backdrop-blur'">

    <!-- Top info strip -->
    <div class="hidden border-b border-brand-100 bg-brand-50/60 lg:block">
        <div class="container-kk flex h-9 items-center justify-between text-xs text-charcoal/70">
            <div class="flex items-center gap-5">
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="map-pin" class="h-3.5 w-3.5 text-brand-600" />
                    {{ config('shop.address') }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="clock" class="h-3.5 w-3.5 text-brand-600" />
                    Open daily {{ setting('open_time', '11:00 AM') }} &ndash; {{ setting('close_time', '11:00 PM') }}
                </span>
            </div>
            <div class="flex items-center gap-4">
                <a href="tel:{{ config('shop.phone') }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline">
                    <x-icon name="phone-call" class="h-3.5 w-3.5" />
                    {{ config('shop.phone') }}
                </a>
                <div class="flex items-center gap-2">
                    <a href="{{ config('shop.social.facebook') }}" target="_blank" rel="noopener" class="hover:text-brand-600" aria-label="Facebook"><x-icon name="facebook" class="h-4 w-4" /></a>
                    <a href="{{ config('shop.social.instagram') }}" target="_blank" rel="noopener" class="hover:text-brand-600" aria-label="Instagram"><x-icon name="instagram" class="h-4 w-4" /></a>
                    <a href="{{ config('shop.social.youtube') }}" target="_blank" rel="noopener" class="hover:text-brand-600" aria-label="YouTube"><x-icon name="youtube" class="h-4 w-4" /></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main bar -->
    <div class="container-kk flex h-16 items-center gap-3 lg:h-20 lg:gap-6">
        <!-- Mobile menu -->
        <button type="button" @click="open = true"
                class="btn btn-ghost btn-circle -ml-2 lg:hidden" aria-label="Open menu">
            <x-icon name="menu" class="h-6 w-6" />
        </button>

        <!-- Logo -->
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-brand-400 text-white shadow-soft lg:h-12 lg:w-12">
                <x-icon name="utensils" class="h-6 w-6 lg:h-7 lg:w-7" />
            </span>
            <span class="leading-none">
                <span class="block font-display text-xl font-extrabold text-brand-700 lg:text-2xl">Kacchi<span class="text-brand-400">King</span></span>
                <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-500">Biryani House</span>
            </span>
        </a>

        <!-- Desktop nav -->
        <nav class="ml-4 hidden items-center gap-1 lg:flex">
            <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ $routeIs('home') }}">Home</a>
            <div class="dropdown dropdown-hover">
                <div tabindex="0" role="button" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ request()->routeIs('menu*') ? 'font-bold text-brand-700' : 'text-charcoal/80 hover:text-brand-700' }}">
                    Menu
                    <x-icon name="chevron-down" class="inline h-3.5 w-3.5" />
                </div>
                <ul class="menu dropdown-content z-30 mt-1 w-60 rounded-2xl border border-brand-100 bg-white p-2 shadow-lift">
                    <li><a href="{{ route('menu.index') }}" class="rounded-lg font-semibold">All Items</a></li>
                    @foreach ($navCategories as $category)
                        <li>
                            <a href="{{ route('menu.index', ['category' => $category->slug]) }}" class="rounded-lg">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <a href="{{ route('offers') }}" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ $routeIs('offers') }}">Offers</a>
            <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ $routeIs('about') }}">About</a>
            <a href="{{ route('contact') }}" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ $routeIs('contact') }}">Contact</a>
            <a href="{{ route('track') }}" class="rounded-lg px-3 py-2 text-sm transition hover:bg-brand-50 {{ $routeIs('track') }}">Track Order</a>
        </nav>

        <div class="ml-auto flex items-center gap-1.5 lg:gap-2">
            <!-- Search toggle -->
            <button type="button" @click="search = !search" class="btn btn-ghost btn-circle" aria-label="Search">
                <x-icon name="search" class="h-5 w-5" />
            </button>

            <!-- Account -->
            @auth
                <div class="dropdown dropdown-end">
                    <div tabindex="0" role="button" class="btn btn-ghost btn-circle" aria-label="Account">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{{ auth()->user()->initials() }}</span>
                    </div>
                    <ul class="menu dropdown-content z-30 mt-2 w-56 rounded-2xl border border-brand-100 bg-white p-2 shadow-lift">
                        <li class="menu-title text-xs">{{ auth()->user()->name }}</li>
                        <li><a href="{{ route('account.orders') }}" class="rounded-lg"><x-icon name="list" class="h-4 w-4" />My Orders</a></li>
                        @if (auth()->user()->canAccessPanel())
                            <li><a href="{{ route('admin.dashboard') }}" class="rounded-lg"><x-icon name="dashboard" class="h-4 w-4" />Admin Panel</a></li>
                        @endif
                        <li><a href="{{ route('account.index') }}" class="rounded-lg"><x-icon name="user" class="h-4 w-4" />Profile</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full rounded-lg text-left text-error">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-circle" aria-label="Login">
                    <x-icon name="user" class="h-5 w-5" />
                </a>
            @endauth

            <!-- Cart -->
            <button type="button" @click="$dispatch('cart:open')"
                    class="btn btn-ghost btn-circle relative" aria-label="Open cart">
                <x-icon name="cart" class="h-5 w-5" />
                <span x-show="$store.cart.count > 0" x-cloak
                      x-text="$store.cart.count"
                      class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white"></span>
            </button>

            <a href="{{ route('menu.index') }}" class="btn-brand btn-sm ml-1 hidden px-5 sm:inline-flex lg:px-6">
                Order Now
            </a>
        </div>
    </div>

    <!-- Search panel -->
    <div x-show="search" x-cloak x-transition class="border-t border-brand-100 bg-white">
        <form action="{{ route('menu.index') }}" method="GET" class="container-kk py-4">
            <label class="input input-bordered flex w-full items-center gap-2 border-brand-200 focus-within:border-brand-500">
                <x-icon name="search" class="h-5 w-5 text-base-content/40" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search biriyani, mutton, kacchi..."
                       class="grow text-sm" autofocus>
                @if (request('q'))
                    <a href="{{ route('menu.index') }}" class="text-base-content/40 hover:text-error" aria-label="Clear">
                        <x-icon name="x-circle" class="h-5 w-5" />
                    </a>
                @endif
            </label>
        </form>
    </div>

    <!-- Mobile drawer -->
    <div x-show="open" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-charcoal/50" @click="open = false"></div>
        <div x-show="open"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="safe-bottom absolute inset-y-0 left-0 flex w-[85%] max-w-xs flex-col bg-white shadow-lift">
            <div class="flex items-center justify-between border-b border-brand-100 px-4 py-4">
                <span class="font-display text-lg font-extrabold text-brand-700">Kacchi<span class="text-brand-400">King</span></span>
                <button type="button" @click="open = false" class="btn btn-ghost btn-circle btn-sm" aria-label="Close menu">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto p-3">
                <ul class="menu gap-0.5 p-0 text-[15px]">
                    <li><a href="{{ route('home') }}" class="rounded-xl py-3 font-semibold"><x-icon name="home" class="h-5 w-5 text-brand-600" />Home</a></li>
                    <li><a href="{{ route('menu.index') }}" class="rounded-xl py-3 font-semibold"><x-icon name="utensils" class="h-5 w-5 text-brand-600" />Full Menu</a></li>
                    <li class="menu-title mt-3 px-3 text-xs uppercase tracking-wider">Categories</li>
                    @foreach ($navCategories as $category)
                        <li>
                            <a href="{{ route('menu.index', ['category' => $category->slug]) }}" class="rounded-xl py-2.5">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                    <li class="menu-title mt-3 px-3 text-xs uppercase tracking-wider">More</li>
                    <li><a href="{{ route('offers') }}" class="rounded-xl py-3 font-semibold"><x-icon name="percent" class="h-5 w-5 text-brand-600" />Offers</a></li>
                    <li><a href="{{ route('track') }}" class="rounded-xl py-3 font-semibold"><x-icon name="truck" class="h-5 w-5 text-brand-600" />Track Order</a></li>
                    <li><a href="{{ route('about') }}" class="rounded-xl py-3 font-semibold"><x-icon name="info" class="h-5 w-5 text-brand-600" />About Us</a></li>
                    <li><a href="{{ route('contact') }}" class="rounded-xl py-3 font-semibold"><x-icon name="message" class="h-5 w-5 text-brand-600" />Contact</a></li>
                </ul>
            </nav>

            <div class="safe-bottom space-y-2 border-t border-brand-100 p-4">
                <a href="tel:{{ config('shop.phone') }}" class="btn-outline-brand btn-block btn-sm">
                    <x-icon name="phone-call" class="h-4 w-4" /> {{ config('shop.phone') }}
                </a>
                @auth
                    @if (auth()->user()->canAccessPanel())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-neutral btn-block btn-sm">
                            <x-icon name="dashboard" class="h-4 w-4" /> Admin Panel
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn-neutral btn-block btn-sm">
                        <x-icon name="login" class="h-4 w-4" /> Login
                    </a>
                @endauth
            </div>
        </div>
    </div>
</header>