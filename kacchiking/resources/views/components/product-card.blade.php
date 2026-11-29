@props(['product', 'compact' => false])

@php
    $rating = $product->averageRating();
    $ratingCount = $product->ratingCount();
    $inStock = $product->is_available && $product->is_active;
@endphp

<article class="card-kk group flex flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ route('menu.show', $product) }}" class="relative block aspect-[4/3] overflow-hidden bg-brand-50">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"
             class="h-full w-full object-cover transition duration-500 group-hover:scale-105">

        <div class="absolute inset-x-0 top-0 flex items-start justify-between p-2.5">
            <div class="flex flex-col gap-1.5">
                @if ($product->hasDiscount())
                    <span class="badge-kk bg-accent text-accent-content shadow-sm">
                        <x-icon name="percent" class="h-3 w-3" /> {{ $product->discountPercent() }}% OFF
                    </span>
                @endif
                @if ($product->is_featured)
                    <span class="badge-kk bg-haldi-500 text-charcoal shadow-sm">
                        <x-icon name="sparkles" class="h-3 w-3" /> Bestseller
                    </span>
                @endif
            </div>

            @if ($ratingCount > 0)
                <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[11px] font-bold text-charcoal shadow-sm">
                    <x-icon name="star" class="h-3 w-3 fill-haldi-500 text-haldi-500" />
                    {{ stars($rating) }}
                </span>
            @endif
        </div>

        @unless ($inStock)
            <div class="absolute inset-0 flex items-center justify-center bg-charcoal/60">
                <span class="rounded-full bg-white px-4 py-1.5 text-sm font-bold text-charcoal">Sold Out</span>
            </div>
        @endunless
    </a>

    <div class="flex flex-1 flex-col p-3.5">
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-display text-[15px] font-bold leading-snug text-charcoal">
                <a href="{{ route('menu.show', $product) }}" class="hover:text-brand-700">{{ $product->name }}</a>
            </h3>
            <span class="badge-kk shrink-0 bg-brand-50 text-[10px] text-brand-700">{{ $product->meatLabel() }}</span>
        </div>

        @unless ($compact)
            @if ($product->short_description)
                <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-base-content/60">
                    {{ $product->short_description }}
                </p>
            @endif

            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-base-content/55">
                <span class="inline-flex items-center gap-1">
                    <x-icon name="flame" class="h-3.5 w-3.5 text-brand-500" /> {{ $product->spiceLabel() }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <x-icon name="clock" class="h-3.5 w-3.5 text-brand-500" /> {{ $product->preparation_time }} min
                </span>
                @if ($product->serving_size)
                    <span class="inline-flex items-center gap-1">
                        <x-icon name="utensils" class="h-3.5 w-3.5 text-brand-500" /> {{ $product->serving_size }}
                    </span>
                @endif
            </div>
        @endunless

        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
            <div>
                @if ($product->hasDiscount())
                    <div class="flex items-center gap-1.5">
                        <span class="font-display text-lg font-extrabold text-brand-700">{{ money($product->final_price) }}</span>
                        <span class="price-strike">{{ money($product->price) }}</span>
                    </div>
                @else
                    <span class="font-display text-lg font-extrabold text-brand-700">{{ money($product->final_price) }}</span>
                @endif
            </div>

            @if ($inStock)
                <button type="button"
                        @click="$store.cart.add({
                            id: {{ $product->id }},
                            name: @js($product->name),
                            slug: @js($product->slug),
                            image: @js($product->imageUrl()),
                            price: {{ $product->final_price }}
                        }, 1)"
                        class="btn btn-circle btn-sm border-0 bg-brand-600 text-white shadow-sm transition hover:bg-brand-700 hover:scale-105"
                        aria-label="Add {{ $product->name }} to cart">
                    <x-icon name="plus" class="h-4 w-4" />
                </button>
            @else
                <button type="button" disabled class="btn btn-circle btn-sm border-0 bg-base-200 text-base-content/40" aria-label="Sold out">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            @endif
        </div>
    </div>
</article>