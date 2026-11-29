@extends('layouts.admin')

@section('title', 'Generate Vouchers - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.vouchers.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Generate Vouchers</h1>
            <p class="text-gray-400 text-sm mt-0.5">Create new voucher codes in bulk</p>
        </div>
    </div>

    <form action="{{ route('admin.vouchers.generate') }}" method="POST" class="max-w-3xl">
        @csrf

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="selling_package_id" class="block text-sm font-medium text-gray-300 mb-1.5">Selling Package <span class="text-red-400">*</span></label>
                    <select id="selling_package_id" name="selling_package_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="">Select a selling package</option>
                        @foreach($sellingPackages as $pkg)
                            <option value="{{ $pkg->id }}" @selected(old('selling_package_id') == $pkg->id)>
                                {{ $pkg->name }} — ৳{{ number_format($pkg->price, 2) }}
                                @if($pkg->bulk_price !== null) (Bulk: ৳{{ number_format($pkg->bulk_price, 2) }}) @endif
                                — {{ $pkg->getDurationText() }}
                            </option>
                        @endforeach
                    </select>
                    @error('selling_package_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="quantity" class="block text-sm font-medium text-gray-300 mb-1.5">Quantity <span class="text-red-400">*</span></label>
                    <input type="number" id="quantity" name="quantity" min="1" max="1000" value="{{ old('quantity', 10) }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('quantity') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="batch_name" class="block text-sm font-medium text-gray-300 mb-1.5">Batch Name <span class="text-red-400">*</span></label>
                    <input type="text" id="batch_name" name="batch_name" value="{{ old('batch_name') }}" required placeholder="e.g. BATCH-2026-08-01" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('batch_name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Prices --}}
            <div class="border-t border-gray-700/50 pt-5">
                <label class="block text-sm font-medium text-gray-300 mb-3">Prices (৳)</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="price_retail" class="block text-xs font-medium text-amber-400 mb-1">Retail Price <span class="text-red-400">*</span></label>
                        <input type="number" id="price_retail" name="price_retail" step="0.01" min="0" value="{{ old('price_retail') }}" required
                            placeholder="e.g. 500" class="w-full px-4 py-2.5 bg-gray-900/50 border border-amber-500/30 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/50 focus:border-amber-500/50 transition-all">
                        @error('price_retail') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="price_bulk" class="block text-xs font-medium text-emerald-400 mb-1">Bulk Price</label>
                        <input type="number" id="price_bulk" name="price_bulk" step="0.01" min="0" value="{{ old('price_bulk') }}"
                            placeholder="e.g. 400 (optional)" class="w-full px-4 py-2.5 bg-gray-900/50 border border-emerald-500/30 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50 transition-all">
                        @error('price_bulk') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Code Settings --}}
            <div class="border-t border-gray-700/50 pt-5">
                <label class="block text-sm font-medium text-gray-300 mb-3">Voucher Code Settings</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="length" class="block text-xs font-medium text-gray-400 mb-1">Code Length <span class="text-red-400">*</span></label>
                        <input type="number" id="length" name="length" min="4" max="20" value="{{ old('length', 10) }}" required
                            class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        @error('length') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="charset" class="block text-xs font-medium text-gray-400 mb-1">Character Set <span class="text-red-400">*</span></label>
                        <select id="charset" name="charset" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                            <option value="mixed" @selected(old('charset', 'mixed') === 'mixed')>Mixed (A-Z, a-z, 0-9)</option>
                            <option value="upper" @selected(old('charset') === 'upper')>Uppercase only</option>
                            <option value="lower" @selected(old('charset') === 'lower')>Lowercase only</option>
                            <option value="digits" @selected(old('charset') === 'digits')>Digits only</option>
                            <option value="symbols" @selected(old('charset') === 'symbols')>With symbols (@#$%&*)</option>
                        </select>
                        @error('charset') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="expires_at" class="block text-xs font-medium text-gray-400 mb-1">Voucher Expiry</label>
                        <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}"
                            class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <p class="text-xs text-gray-500 mt-1">Optional. Leave empty for no expiry.</p>
                        @error('expires_at') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 mt-6">
            <a href="{{ route('admin.vouchers.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-400 hover:text-white bg-gray-700 hover:bg-gray-600 rounded-xl transition-colors">Cancel</a>
            <button type="submit" name="action" value="list" class="px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 transition-all duration-200">Generate</button>
            <button type="submit" name="action" value="print" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 rounded-xl shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/40 transition-all duration-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                Generate & Print
            </button>
        </div>
    </form>
</div>
@endsection
