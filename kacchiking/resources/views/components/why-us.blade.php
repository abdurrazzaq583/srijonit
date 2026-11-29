<section class="bg-white py-12 sm:py-16">
    <div class="container-kk">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['icon' => 'truck', 'title' => 'Fast Home Delivery', 'text' => 'Hot biriyani at your door in 25-60 minutes.'],
                ['icon' => 'flame', 'title' => 'Cooked Fresh Daily', 'text' => 'No reheating. Every order cooked to order.'],
                ['icon' => 'shield', 'title' => 'Hygienic Kitchen', 'text' => 'Clean cooking, sealed packaging, gloves.'],
                ['icon' => 'wallet', 'title' => 'Cash on Delivery', 'text' => 'Pay when it arrives. bKash & Nagad too.'],
            ] as $item)
                <div class="flex gap-3.5 rounded-2xl border border-brand-100 bg-cream/60 p-4 transition hover:border-brand-200 hover:bg-brand-50/50">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 shadow-sm">
                        <x-icon :name="$item['icon']" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-charcoal">{{ $item['title'] }}</h3>
                        <p class="mt-0.5 text-xs leading-relaxed text-base-content/60">{{ $item['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>