<footer class="mt-16 bg-charcoal text-brand-100">
    <div class="container-kk py-12 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12">
            <!-- Brand -->
            <div class="lg:col-span-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-300 text-charcoal">
                        <x-icon name="utensils" class="h-6 w-6" />
                    </span>
                    <span class="font-display text-2xl font-extrabold text-white">Kacchi<span class="text-brand-300">King</span></span>
                </a>

                <p class="mt-4 max-w-sm text-sm leading-relaxed text-brand-100/70">
                    {{ setting('footer_about', 'Authentic Kacchi Biryani cooked with aged basmati, hand-pounded masala and slow-dum meat. Order online, we deliver hot to your door.') }}
                </p>

                <div class="mt-5 flex items-center gap-2">
                    <a href="{{ config('shop.social.facebook') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm border-0 bg-white/10 text-white hover:bg-brand-600" aria-label="Facebook"><x-icon name="facebook" class="h-4 w-4" /></a>
                    <a href="{{ config('shop.social.instagram') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm border-0 bg-white/10 text-white hover:bg-brand-600" aria-label="Instagram"><x-icon name="instagram" class="h-4 w-4" /></a>
                    <a href="{{ config('shop.social.youtube') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm border-0 bg-white/10 text-white hover:bg-brand-600" aria-label="YouTube"><x-icon name="youtube" class="h-4 w-4" /></a>
                    <a href="https://wa.me/{{ config('shop.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-circle btn-sm border-0 bg-[#25D366] text-white hover:bg-[#1da851]" aria-label="WhatsApp"><x-icon name="whatsapp" class="h-4 w-4" /></a>
                </div>
            </div>

            <!-- Menu links -->
            <div class="lg:col-span-2">
                <h4 class="font-display text-sm font-bold uppercase tracking-wider text-white">Menu</h4>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('menu.index') }}" class="transition hover:text-brand-300">All Biryani</a></li>
                    <li><a href="{{ route('menu.index', ['q' => 'mutton']) }}" class="transition hover:text-brand-300">Mutton</a></li>
                    <li><a href="{{ route('menu.index', ['q' => 'beef']) }}" class="transition hover:text-brand-300">Beef</a></li>
                    <li><a href="{{ route('menu.index', ['q' => 'chicken']) }}" class="transition hover:text-brand-300">Chicken</a></li>
                    <li><a href="{{ route('menu.index', ['q' => 'kacchi']) }}" class="transition hover:text-brand-300">Kacchi Biryani</a></li>
                    <li><a href="{{ route('offers') }}" class="transition hover:text-brand-300">Deals</a></li>
                </ul>
            </div>

            <!-- Company -->
            <div class="lg:col-span-2">
                <h4 class="font-display text-sm font-bold uppercase tracking-wider text-white">Company</h4>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('about') }}" class="transition hover:text-brand-300">About Us</a></li>
                    <li><a href="{{ route('contact') }}" class="transition hover:text-brand-300">Contact</a></li>
                    <li><a href="{{ route('track') }}" class="transition hover:text-brand-300">Track Order</a></li>
                    <li><a href="{{ route('delivery') }}" class="transition hover:text-brand-300">Delivery Info</a></li>
                    @auth
                        <li><a href="{{ route('account.orders') }}" class="transition hover:text-brand-300">My Orders</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="transition hover:text-brand-300">Login</a></li>
                    @endauth
                    <li><a href="{{ route('admin.login') }}" class="transition hover:text-brand-300">Admin</a></li>
                </ul>
            </div>

            <!-- Contact + Newsletter -->
            <div class="lg:col-span-4">
                <h4 class="font-display text-sm font-bold uppercase tracking-wider text-white">Order Hotline</h4>
                <a href="tel:{{ config('shop.phone') }}" class="mt-3 flex items-center gap-2 font-display text-2xl font-extrabold text-brand-300 transition hover:text-white">
                    <x-icon name="phone-call" class="h-5 w-5" /> {{ config('shop.phone') }}
                </a>

                <ul class="mt-4 space-y-2.5 text-sm">
                    <li class="flex items-start gap-2">
                        <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-brand-300" />
                        <span>{{ config('shop.address') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-brand-300" />
                        <span>Open daily {{ setting('open_time', '11:00 AM') }} &ndash; {{ setting('close_time', '11:00 PM') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0 text-brand-300" />
                        <a href="mailto:{{ config('shop.email') }}" class="transition hover:text-white">{{ config('shop.email') }}</a>
                    </li>
                </ul>

                <form action="{{ route('newsletter.store') }}" method="POST" class="mt-5">
                    @csrf
                    <label class="text-xs font-semibold uppercase tracking-wider text-white">Get offers first</label>
                    <div class="mt-2 flex gap-2">
                        <input type="email" name="email" required placeholder="your@email.com"
                               class="input input-sm w-full border-white/15 bg-white/10 text-sm text-white placeholder:text-white/40 focus:border-brand-400">
                        <button class="btn btn-sm border-0 bg-brand-500 text-white hover:bg-brand-600">Join</button>
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-red-300">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        </div>

        <!-- Delivery zones -->
        @php
            $zones = \App\Models\DeliveryZone::query()->active()->ordered()->get();
        @endphp
        @if ($zones->isNotEmpty())
            <div class="mt-10 border-t border-white/10 pt-6">
                <h4 class="text-xs font-bold uppercase tracking-wider text-white/70">We Deliver To</h4>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($zones as $zone)
                        <span class="rounded-full border border-white/15 px-3 py-1 text-xs text-brand-100/80">
                            {{ $zone->name }} &middot; {{ money($zone->delivery_fee) }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="border-t border-white/10">
        <div class="container-kk flex flex-col items-center justify-between gap-3 py-5 text-xs text-brand-100/60 sm:flex-row">
            <p>&copy; {{ now()->year }} {{ config('shop.name') }}. All rights reserved.</p>
            <p class="flex items-center gap-1.5">
                Made with <span class="text-brand-400">&#9829;</span> in Dhaka, Bangladesh
            </p>
        </div>
    </div>
</footer>