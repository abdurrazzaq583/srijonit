@extends('layouts.admin')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.selling-packages.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Add Selling Package</h1>
            <p class="text-gray-400 text-sm mt-0.5">Link a MikroTik profile to a retail price for selling.</p>
        </div>
    </div>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
        <form method="POST" action="{{ route('admin.selling-packages.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Router <span class="text-red-400">*</span></label>
                    <select name="router_id" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm @error('router_id') border-red-500 @enderror">
                        <option value="" disabled selected>Select Router</option>
                        @foreach ($routers as $router)
                            <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }} ({{ $router->ip_address }})</option>
                        @endforeach
                    </select>
                    @error('router_id')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">MikroTik Profile (Base Package) <span class="text-red-400">*</span></label>
                    <select name="base_package_id" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm @error('base_package_id') border-red-500 @enderror">
                        <option value="" disabled selected>Select Profile</option>
                        @foreach ($basePackages as $package)
                            <option value="{{ $package->id }}" @selected(old('base_package_id') == $package->id)>{{ $package->name }}@if ($package->user_profile) ({{ $package->user_profile }})@endif — {{ $package->router->name ?? '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        @if (($mode ?? 'radius') === 'radius')
                            RADIUS mode: speed comes from the package's RADIUS group — no MikroTik profile needed.
                        @else
                            Sync hotspot profiles via Router &rarr; Sync &rarr; Packages first.
                        @endif
                    </p>
                    @error('base_package_id')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Package Name <span class="text-red-400">*</span></label>
                <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm @error('name') border-red-500 @enderror" placeholder="e.g. Premium 30 Days">
                @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Retail Price (৳) <span class="text-red-400">*</span></label>
                    <input type="number" name="price" step="0.01" min="0" required value="{{ old('price') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="0.00">
                    @error('price')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Bulk Price (৳)</label>
                    <input type="number" name="bulk_price" step="0.01" min="0" value="{{ old('bulk_price') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="Optional, for bulk purchase">
                    @error('bulk_price')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Duration</label>
                    <input type="number" name="duration" min="1" value="{{ old('duration') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="e.g. 30">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Duration Type</label>
                    <select name="duration_type" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        <option value="hours">Hours</option>
                        <option value="days" selected>Days</option>
                        <option value="months">Months</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Device Limit</label>
                    <input type="number" name="device_limit" min="0" value="{{ old('device_limit') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="0 = unlimited">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="Optional description">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-700">
                <a href="{{ route('admin.selling-packages.index') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors">Cancel</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500 transition-colors">Save Selling Package</button>
            </div>
        </form>
    </div>
</div>
@endsection
