@extends('layouts.app')

@section('title', 'Menu — '.config('shop.name'))
@section('meta_description', 'Order Kacchi Biryani, Mutton, Beef, Chicken, Add-ons. Filter by category and spice level. Fast home delivery in Dhaka.')

@section('content')

<section class="bg-brand-50/40 border-b border-brand-100 py-6">
    <div class="container-kk">
        <nav class="text-sm text-base-content/60">
            <a href="{{ route('home') }}" class="hover:text-brand-700">Home</a>
            <span class="mx-2">/</span>
            <span class="text-charcoal">Menu</span>
        </nav>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Our Menu</h1>
            <p class="text-sm text-base-content/60">{{ $products->total() }} items found</p>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <a href="{{ route('menu.index') }}"
               class="badge-kk {{ request()->missing('category') ? 'bg-brand-600 text-white' : 'bg-white text-charcoal' }} border border-brand-100">
                All
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('menu.index', array_merge(request()->query(), ['category' => $category->slug])) }}"
                   class="badge-kk {{ request('category') === $category->slug ? 'bg-brand-600 text-white' : 'bg-white text-charcoal' }} border border-brand-100">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>

        <!-- Filters -->
        <form method="GET" class="mt-5 grid gap-3 rounded-2xl border border-brand-100 bg-white p-3 shadow-soft sm:grid-cols-12">
            <div class="sm:col-span-3">
                <label class="label-kk">Search</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search biriyani, kacchi..."
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Min Price</label>
                <input type="number" name="min" value="{{ request('min') }}" min="0" step="10" placeholder="0"
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Max Price</label>
                <input type="number" name="max" value="{{ request('max') }}" min="0" step="10" placeholder="1500"
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Sort</label>
                <select name="sort" class="select-kk">
                    <option value="">Featured</option>
                    <option value="popular" @selected(request('sort')==='popular')>Most Popular</option>
                    <option value="rating" @selected(request('sort')==='rating')>Top Rated</option>
                    <option value="price_asc" @selected(request('sort')==='price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected(request('sort')==='price_desc')>Price: High to Low</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="label-kk">Spice</label>
                <select name="spice" class="select-kk">
                    <option value="">Any</option>
                    <option value="1" @selected(request('spice')==='1')>Mild</option>
                    <option value="2" @selected(request('spice')==='2')>Medium</option>
                    <option value="3" @selected(request('spice')==='3')>Hot</option>
                    <option value="4" @selected(request('spice')==='4')>Extra Hot</option>
                </select>
            </div>
            <div class="flex items-end gap-2 sm:col-span-12 sm:justify-end">
                <a href="{{ route('menu.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                <button class="btn-brand btn-sm px-6">
                    <x-icon name="filter" class="h-4 w-4" /> Apply Filters
                </button>
            </div>
        </form>
    </div>
</section>

<section class="section-pad">
    <div class="container-kk">
        @if ($products->isEmpty())
            <div class="card-kk p-10 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-brand-500">
                    <x-icon name="search" class="h-7 w-7" />
                </span>
                <h2 class="mt-4 font-display text-xl font-extrabold text-charcoal">No items found</h2>
                <p class="mt-1 text-sm text-base-content/60">Try a different category, search term or clear your filters.</p>
                <a href="{{ route('menu.index') }}" class="btn-outline-brand btn-sm mt-4">
                    Clear Filters
                </a>
            </div>
        @else
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</section>

<x-why-us />

@endsection