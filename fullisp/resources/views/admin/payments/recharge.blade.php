@extends('layouts.admin')

@section('title', 'Manual Recharge - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.payments.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Manual Recharge</h1>
            <p class="text-gray-400 text-sm mt-0.5">Credit a client account manually</p>
        </div>
    </div>

    <form action="{{ route('admin.payments.recharge') }}" method="POST" class="max-w-3xl">
        @csrf
        @if (request('from_client'))
            <input type="hidden" name="from_client" value="1">
        @endif

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="client_id" class="block text-sm font-medium text-gray-300 mb-1.5">Client <span class="text-red-400">*</span></label>
                    <select id="client_id" name="client_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="">Select a client</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ old('client_id', $selectedClient->id ?? null) == $client->id ? 'selected' : '' }}>{{ $client->username }} — {{ $client->full_name ?? 'No name' }}{{ $client->phone ? ' (' . $client->phone . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('client_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-300 mb-1.5">Amount (৳) <span class="text-red-400">*</span></label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" value="{{ old('amount') }}" required placeholder="0.00" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('amount') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="method" class="block text-sm font-medium text-gray-300 mb-1.5">Method <span class="text-red-400">*</span></label>
                    <select id="method" name="method" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="manual" {{ old('method') === 'manual' ? 'selected' : '' }}>Manual</option>
                        <option value="cash" {{ old('method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bkash" {{ old('method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="rocket" {{ old('method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="nagad" {{ old('method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="dgepay" {{ old('method') === 'dgepay' ? 'selected' : '' }}>DGE Pay</option>
                        <option value="eps" {{ old('method') === 'eps' ? 'selected' : '' }}>EPS</option>
                        <option value="paystation" {{ old('method') === 'paystation' ? 'selected' : '' }}>PayStation</option>
                        <option value="sslcommerz" {{ old('method') === 'sslcommerz' ? 'selected' : '' }}>SSLCommerz</option>
                        <option value="aamarpay" {{ old('method') === 'aamarpay' ? 'selected' : '' }}>aamarPay</option>
                        <option value="shurjopay" {{ old('method') === 'shurjopay' ? 'selected' : '' }}>ShurjoPay</option>
                        <option value="portwallet" {{ old('method') === 'portwallet' ? 'selected' : '' }}>PortWallet</option>
                        <option value="moneybag" {{ old('method') === 'moneybag' ? 'selected' : '' }}>Moneybag</option>
                        <option value="card" {{ old('method') === 'card' ? 'selected' : '' }}>Card</option>
                    </select>
                    @error('method') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="package_id" class="block text-sm font-medium text-gray-300 mb-1.5">Package (Optional)</label>
                    <select id="package_id" name="package_id" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="">No package assignment</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ old('package_id') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }} — ৳{{ number_format($pkg->price, 2) }}</option>
                        @endforeach
                    </select>
                    @error('package_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sender_number" class="block text-sm font-medium text-gray-300 mb-1.5">Sender Number</label>
                    <input type="text" id="sender_number" name="sender_number" value="{{ old('sender_number') }}" placeholder="e.g. 01712345678" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('sender_number') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-300 mb-1.5">Notes</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Optional notes about this recharge" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">{{ old('notes') }}</textarea>
                    @error('notes') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 mt-6">
            <a href="{{ route('admin.payments.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-400 hover:text-white bg-gray-700 hover:bg-gray-600 rounded-xl transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 transition-all duration-200">Process Recharge</button>
        </div>
    </form>
</div>
@endsection
