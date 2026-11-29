@extends('layouts.reseller')
@section('title', 'Create Client - Reseller Panel')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-white mb-6">Create Client</h1>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <div class="mb-4 p-4 bg-gray-900/50 border border-gray-600/50 rounded-xl">
            <p class="text-sm text-gray-400">Your Balance: <span class="text-emerald-400 font-bold">৳{{ number_format($reseller->balance, 2) }}</span></p>
        </div>

        @if ($errors->any())
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ $errors->first() }}</p></div>
        @endif
        @if(session('error'))
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ session('error') }}</p></div>
        @endif

        <form method="POST" action="{{ route('reseller.clients.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Username *</label>
                    <input type="text" name="username" value="{{ old('username') }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Password *</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Full Name *</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
            </div>
            <div x-data="{ packageId: '{{ old('selling_package_id') }}' }">
                <label class="block text-sm font-medium text-gray-300 mb-1">Package *</label>
                <select name="selling_package_id" x-model="packageId" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                    <option value="">Select Package</option>
                    @foreach($sellingPackages as $pkg)
                    <option value="{{ $pkg->id }}" data-cost="{{ $pkg->reseller_cost ?? 0 }}">{{ $pkg->name }} — ৳{{ number_format($pkg->price, 2) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Router</label>
                <select name="router_id" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                    <option value="">Select Router</option>
                    @foreach($routers as $router)
                    <option value="{{ $router->id }}" {{ old('router_id') == $router->id ? 'selected' : '' }}>{{ $router->name }} ({{ $router->ip_address }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-3 pt-2">
                <a href="{{ route('reseller.clients.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Create Client</button>
            </div>
        </form>
    </div>
</div>
@endsection
