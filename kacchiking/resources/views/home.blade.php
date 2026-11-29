@extends('layouts.app')

@section('title', config('shop.name').' | Authentic Kacchi Biryani & Fast Home Delivery')

@section('content')

    <!-- ============ HERO / BANNER CAROUSEL ============ -->
    <section x-data="{ slide: 0, total: {{ $banners->count() }}, timer: null }"
             x-init="if (total > 1) timer = setInterval(() => { slide = (slide + 1) % total }, 6000)"
             class="relative overflow-hidden bg-charcoal">
        @if ($banners->isEmpty())
            <div class="relative bg-gradient-to-br from-brand-800 via-brand-600 to-brand-500">
                <div class="container-kk grid gap-8 py-16 text-white sm:py-20 lg:grid-cols-2 lg:py-24">
                    <div class="flex flex-col justify-center text-center lg:text-left">
                        <span class="badge-kk mx-auto mb-4 bg-white/20 text-white lg:mx-0">
                            <x-icon name="sparkles" class="h-3 w-3" /> Since 1998
                        </span>
                        <h1 class="font-display text-4xl font-extrabold leading-tight text-balance sm:text-5xl lg:text-6xl">
                            The Real Taste of <span class="text-haldi-400">Kacchi</span> Biryani
                        </h1>
                        <p class="mx-auto mt-4 max-w-lg text-base text-brand-50/90 lg:mx-0">
                            Aged basmati rice, hand-pounded masala, slow-dumed mutton &amp; beef.
                            Cooked fresh daily and delivered hot to your door.
                        </p>
                        <div class="mt-7 flex flex-wrap justify-center gap-3 lg:justify-start">
                            <a href="{{ route('menu.index') }}" class="btn btn-lg border-0 bg-haldi-500 text-charcoal hover:bg-haldi-400">
                                Order Biryani <x-icon name="arrow-right" class="h-5 w-5" />
                            </a>
                            <a href="{{ route('offers') }}" class="btn btn-lg border-white/30 bg-white/10 text-white backdrop-blur hover:bg-white/20">
                                Today's Deals
                            </a>
                        </div>
                        <div class="mt-8 flex flex-wrap justify-center gap-6 text-center lg:justify-start">
                            <div><p class="font-display text-2xl font-extrabold">25+</p><p class="text-[11px] uppercase tracking-wider text-white/70">Years</p></div>
                            <div><p class="font-display text-2xl font-extrabold">50K+</p><p class="text-[11px] uppercase tracking-wider text-white/70">Orders</p></div>
                            <div><p class="font-display text-2xl font-extrabold">4.9</p><p class="text-[11px] uppercase tracking-wider text-white/70">Rating</p></div>
                        </div>
                    </div>
                    <div class="hidden place-items-center lg:grid">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-full bg-haldi-400/20 blur-3xl"></div>
                            <img src="{{ asset('img/hero-biryani.svg') }}" alt="Kacchi Biryani" class="relative w-full max-w-md drop-shadow-2xl">
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="relative h-[24rem] sm:h-[28rem] lg:h-[34rem]">
                @foreach ($banners as $banner)
                    <div x-show="slide === {{ $loop->index }}"
                         x-transition:enter="transition ease-out duration-700"
                         x-transition:enter-start="opacity-0 scale-105"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-500"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="absolute inset-0">
                        <picture>
                            @if ($banner->mobile_image)
                                <source media="(max-width: 640px)" srcset="{{ $banner->mobileImageUrl() }}">
                            @endif
                            @if ($banner->image)
                                <source srcset="{{ $banner->imageUrl() }}">
                            @endif
                            <img src="{{ $banner->mobileImageUrl() ?? $banner->imageUrl() ?? asset('img/hero-biryani.svg') }}"
                                 alt="{{ $banner->title }}" fetchpriority="high"
                                 class="h-full w-full object-cover">
                        </picture>
                        <div class="absolute inset-0 bg-gradient-to-r {{ $banner->themeClass() }}"></div>

                        <div class="container-kk relative flex h-full items-center">
                            <div class="max-w-xl text-center sm:text-left">
                                @if ($banner->badge_text)
                                    <span class="badge-kk mb-3 bg-white/20 text-white backdrop-blur">
                                        <x-icon name="sparkles" class="h-3 w-3" /> {{ $banner->badge_text }}
                                    </span>
                                @endif
                                <h1 class="font-display text-3xl font-extrabold leading-tight text-balance sm:text-4xl lg:text-5xl">
                                    {{ $banner->title }}
                                </h1>
                                @if ($banner->subtitle)
                                    <p class="mt-2 font-display text-lg font-semibold text-haldi-400 sm:text-xl">{{ $banner->subtitle }}</p>
                                @endif
                                @if ($banner->description)
                                    <p class="mt-3 text-sm text-white/85 sm:text-base">{{ $banner->description }}</p>
                                @endif
                                @if ($banner->button_text)
                                    <a href="{{ $banner->button_link ?: route('menu.index') }}"
                                       class="btn btn-lg mt-6 border-0 bg-haldi-500 text-charcoal hover:bg-haldi-400">
                                        {{ $banner->button_text }}
                                        <x-icon name="arrow-right" class="h-5 w-5" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($banners->count() > 1)
                    <div class="container-kk absolute inset-x-0 bottom-5">
                        <div class="flex items-center gap-2">
                            @foreach ($banners as $banner)
                                <button type="button" @click="slide = {{ $loop->index }}; if (timer) { clearInterval(timer); }"
                                        class="h-2 rounded-full transition-all duration-300"
                                        :class="slide === {{ $loop->index }} ? 'w-8 bg-haldi-400' : 'w-2 bg-white/50 hover:bg-white/80'"
                                        aria-label="Go to slide {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </section>

    <!-- ============ QUICK ORDER STRIP ============ -->
    <section class="border-b border-brand-100 bg-white">
        <div class="container-kk grid divide-y divide-brand-100 py-1 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
            <a href="tel:{{ config('shop.phone') }}" class="flex items-center gap-3 py-3 sm:px-4 lg:px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="phone-call" class="h-5 w-5" /></span>
                <span>
                    <span class="block text-[11px] uppercase tracking-wider text-base-content/50">Call to Order</span>
                    <span class="block font-display text-sm font-bold text-charcoal">{{ config('shop.phone') }}</span>
                </span>
            </a>
            <div class="flex items-center gap-3 py-3 sm:px-4 lg:px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="clock" class="h-5 w-5" /></span>
                <span>
                    <span class="block text-[11px] uppercase tracking-wider text-base-content/50">Delivery Time</span>
                    <span class="block font-display text-sm font-bold text-charcoal">{{ config('shop.delivery_time_inside') }} (Inside Dhaka)</span>
                </span>
            </div>
            <div class="flex items-center gap-3 py-3 sm:px-4 lg:px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="gift" class="h-5 w-5" /></span>
                <span>
                    <span class="block text-[11px] uppercase tracking-wider text-base-content/50">Free Delivery On</span>
                    <span class="block font-display text-sm font-bold text-charcoal">Orders {{ money(config('shop.free_delivery_min')) }}+</span>
                </span>
            </div>
            <div class="flex items-center gap-3 py-3 sm:px-4 lg:px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="wallet" class="h-5 w-5" /></span>
                <span>
                    <span class="block text-[11px] uppercase tracking-wider text-base-content/50">Payment</span>
                    <span class="block font-display text-sm font-bold text-charcoal">Cash / bKash / Nagad</span>
                </span>
            </div>
        </div>
    </section>

    <!-- ============ CATEGORIES ============ -->
    @if ($categories->isNotEmpty())
        <section class="section-pad">
            <div class="container-kk">
                <div class="mb-8 text-center">
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Browse Menu</p>
                    <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Order By Category</h2>
                </div>

                <div class="hide-scrollbar -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-6">
                    @foreach ($categories as $category)
                        <a href="{{ route('menu.index', ['category' => $category->slug]) }}"
                           class="group w-36 shrink-0 snap-start text-center sm:w-auto">
                            <div class="relative mx-auto mb-2.5 aspect-square w-28 overflow-hidden rounded-2xl bg-brand-50 shadow-soft transition group-hover:-translate-y-1 group-hover:shadow-lift sm:w-28">
                                @if ($category->image)
                                    <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" loading="lazy"
                                         class="h-full w-full object-cover">
                                @else
                                    <div class="grain flex h-full w-full items-center justify-center text-brand-400">
                                        <x-icon name="utensils" class="h-10 w-10" />
                                    </div>
                                @endif
                            </div>
                            <h3 class="text-[13px] font-bold leading-tight text-charcoal group-hover:text-brand-700">{{ $category->name }}</h3>
                            <p class="text-[11px] text-base-content/50">{{ $category->products_count }} items</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ============ FEATURED ============ -->
    @if ($featured->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="container-kk">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Our Best Sellers</p>
                        <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Chef's Recommended</h2>
                    </div>
                    <a href="{{ route('menu.index') }}" class="btn-outline-brand btn-sm">
                        View Full Menu <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ============ KACCHI BIRYANI SPECIAL BANNER ============ -->
    <section class="section-pad">
        <div class="container-kk">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-charcoal via-brand-900 to-brand-700 text-white shadow-lift">
                <div class="grain absolute inset-0 opacity-30"></div>
                <div class="relative grid items-center gap-8 p-6 sm:p-10 lg:grid-cols-2 lg:p-14">
                    <div>
                        <span class="badge-kk bg-haldi-500 text-charcoal">
                            <x-icon name="flame" class="h-3 w-3" /> Signature Dish
                        </span>
                        <h2 class="mt-4 font-display text-3xl font-extrabold leading-tight text-balance sm:text-4xl">
                            Traditional <span class="text-haldi-400">Kacchi</span> Biryani
                        </h2>
                        <p class="mt-3 max-w-lg text-sm leading-relaxed text-white/85 sm:text-base">
                            Raw marinated mutton &amp; beef cooked sealed with aged Kacchi chawal and
                            hand-ground spice. Opened at your table &mdash; every grain separate,
                            every bite smoky. This is the dish Bangladesh grew up on.
                        </p>

                        <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                ['icon' => 'leaf', 'text' => 'Aged Kacchi chawal'],
                                ['icon' => 'utensils', 'text' => 'Hand-pounded masala'],
                                ['icon' => 'flame', 'text' => 'Slow dum sealed pot'],
                                ['icon' => 'shield', 'text' => 'No artificial colour'],
                            ] as $point)
                                <li class="flex items-center gap-2.5 text-sm font-semibold">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15">
                                        <x-icon :name="$point['icon']" class="h-4 w-4 text-haldi-400" />
                                    </span>
                                    {{ $point['text'] }}
                                </li>
                            @endforeach
                        </ul>

                        <a href="{{ route('menu.index', ['q' => 'kacchi']) }}"
                           class="btn btn-lg mt-8 border-0 bg-haldi-500 text-charcoal hover:bg-haldi-400">
                            Order Kacchi Biryani <x-icon name="arrow-right" class="h-5 w-5" />
                        </a>
                    </div>

                    <div class="hidden place-items-center lg:grid">
                        <img src="{{ asset('img/kacchi-biryani.svg') }}" alt="Kacchi Biryani" loading="lazy" class="w-full max-w-sm drop-shadow-2xl">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ BESTSELLERS ============ -->
    @if ($bestsellers->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="container-kk">
                <div class="mb-8 text-center">
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Most Ordered</p>
                    <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Customer Favourites</h2>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($bestsellers as $product)
                        <div class="relative">
                            <span class="absolute -left-1 -top-1 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 font-display text-xs font-extrabold text-white shadow-md">
                                {{ $loop->iteration }}
                            </span>
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-why-us />

    <!-- ============ NEW ITEMS ============ -->
    @if ($latest->isNotEmpty())
        <section class="section-pad">
            <div class="container-kk">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Fresh Additions</p>
                        <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">New On The Menu</h2>
                    </div>
                    <a href="{{ route('menu.index') }}" class="btn-outline-brand btn-sm">
                        See All <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    @foreach ($latest as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ============ ORDER STEPS ============ -->
    <section class="section-pad bg-charcoal text-white">
        <div class="container-kk">
            <div class="mb-10 text-center">
                <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-300">How It Works</p>
                <h2 class="font-display text-2xl font-extrabold sm:text-3xl">Order In 4 Easy Steps</h2>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['step' => '01', 'icon' => 'menu', 'title' => 'Pick Your Biryani', 'text' => 'Browse our menu and choose mutton, beef, chicken or veg kacchi.'],
                    ['step' => '02', 'icon' => 'cart', 'title' => 'Add To Cart', 'text' => 'Customise with extra meat, fried onion, raita or salad.'],
                    ['step' => '03', 'icon' => 'wallet', 'title' => 'Checkout & Pay', 'text' => 'Cash on delivery, bKash or Nagad. No advance needed.'],
                    ['step' => '04', 'icon' => 'truck', 'title' => 'Hot At Your Door', 'text' => 'Tracked delivery rider brings it sealed and fresh.'],
                ] as $item)
                    <div class="relative text-center">
                        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-brand-300 backdrop-blur">
                            <x-icon :name="$item['icon']" class="h-7 w-7" />
                        </div>
                        <span class="absolute left-1/2 top-14 -translate-x-full -translate-y-full font-display text-5xl font-extrabold text-white/10">
                            {{ $item['step'] }}
                        </span>
                        <h3 class="font-display text-lg font-bold">{{ $item['title'] }}</h3>
                        <p class="mt-1.5 text-sm text-white/65">{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('menu.index') }}" class="btn btn-lg border-0 bg-haldi-500 text-charcoal hover:bg-haldi-400">
                    Start Ordering <x-icon name="arrow-right" class="h-5 w-5" />
                </a>
            </div>
        </div>
    </section>

    <!-- ============ DELIVERY ZONES ============ -->
    @if ($zones->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="container-kk">
                <div class="mb-8 text-center">
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Coverage</p>
                    <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Delivery Areas &amp; Charges</h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($zones as $zone)
                        <div class="card-kk p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-display text-lg font-bold text-charcoal">{{ $zone->name }}</h3>
                                    <p class="mt-0.5 text-xs uppercase tracking-wider text-brand-600">
                                        {{ $zone->type === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka' }}
                                    </p>
                                </div>
                                <span class="badge-kk shrink-0 bg-brand-50 text-brand-700">
                                    <x-icon name="clock" class="h-3 w-3" /> {{ $zone->estimated_time }}
                                </span>
                            </div>

                            <p class="mt-3 font-display text-xl font-extrabold text-brand-700">
                                {{ $zone->delivery_fee > 0 ? money($zone->delivery_fee) : 'FREE' }}
                            </p>

                            @if ($zone->areaList())
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach (array_slice($zone->areaList(), 0, 8) as $area)
                                        <span class="rounded-md bg-base-200 px-2 py-0.5 text-[11px] text-base-content/70">{{ $area }}</span>
                                    @endforeach
                                    @if (count($zone->areaList()) > 8)
                                        <span class="rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">
                                            +{{ count($zone->areaList()) - 8 }} more
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ============ REVIEWS ============ -->
    @if ($reviews->isNotEmpty())
        <section class="section-pad">
            <div class="container-kk">
                <div class="mb-8 text-center">
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-brand-500">Testimonials</p>
                    <h2 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">What Our Guests Say</h2>
                </div>

                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($reviews as $review)
                        <figure class="card-kk flex flex-col p-5">
                            <div class="flex items-center gap-1 text-haldi-500">
                                @for ($i = 0; $i < 5; $i++)
                                    <x-icon name="star" class="h-4 w-4 {{ $i < $review->rating ? 'fill-haldi-500' : 'text-brand-100' }}" />
                                @endfor
                            </div>

                            <blockquote class="mt-3 flex-1 text-sm leading-relaxed text-charcoal/80">
                                &ldquo;{{ $review->comment }}&rdquo;
                            </blockquote>

                            <figcaption class="mt-4 flex items-center gap-3 border-t border-brand-100 pt-4">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                                    {{ $review->initials() }}
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-charcoal">{{ $review->name }}</p>
                                    @if ($review->product)
                                        <p class="text-[11px] text-base-content/55">{{ $review->product->name }}</p>
                                    @endif
                                </div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ============ CTA ============ -->
    <section class="pb-16 sm:pb-20">
        <div class="container-kk">
            <div class="grain overflow-hidden rounded-3xl bg-gradient-to-r from-brand-600 to-brand-500 px-6 py-10 text-center text-white shadow-lift sm:px-12 sm:py-14">
                <h2 class="font-display text-2xl font-extrabold text-balance sm:text-4xl">Hungry? Biryani is 30 minutes away.</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white/90 sm:text-base">
                    Order now and get fresh, hot Kacchi Biryani delivered to your door &mdash;
                    cash on delivery available.
                </p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('menu.index') }}" class="btn btn-lg border-0 bg-white text-brand-700 hover:bg-brand-50">
                        <x-icon name="utensils" class="h-5 w-5" /> Order Now
                    </a>
                    <a href="tel:{{ config('shop.phone') }}" class="btn btn-lg border-white/40 bg-white/10 text-white backdrop-blur hover:bg-white/20">
                        <x-icon name="phone-call" class="h-5 w-5" /> {{ config('shop.phone') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

@endsection