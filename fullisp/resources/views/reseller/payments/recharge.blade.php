@extends('layouts.reseller')
@section('title', 'Recharge Client - Reseller Panel')

@section('content')
<div class="max-w-lg mx-auto">
    <h1 class="text-2xl font-bold text-white mb-6">Recharge Client</h1>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <div class="mb-4 p-4 bg-gray-900/50 border border-gray-600/50 rounded-xl">
            <p class="text-sm text-gray-400">Your Balance: <span class="text-emerald-400 font-bold">৳{{ number_format($reseller->balance, 2) }}</span></p>
        </div>

        @if(session('error'))
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ session('error') }}</p></div>
        @endif

        <form method="POST" action="{{ route('reseller.payments.recharge.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Client *</label>
                <select name="client_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                    <option value="">Select Client</option>
                    @foreach($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->username }} ({{ $c->full_name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Package *</label>
                <select name="selling_package_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                    <option value="">Select Package</option>
                    @foreach($packages as $pkg)
                    <option value="{{ $pkg->id }}">{{ $pkg->name }} — ৳{{ number_format($pkg->price, 2) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('reseller.payments.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Recharge</button>
            </div>
        </form>
    </div>
</div>
@endsection
