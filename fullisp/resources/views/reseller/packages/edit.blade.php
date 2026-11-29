@extends('layouts.reseller')
@section('title', 'Edit Package Price - Reseller Panel')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('reseller.packages.index') }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
        <h1 class="text-2xl font-bold text-white">Edit Price: {{ $package->name }}</h1>
    </div>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        @if(session('error'))
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ session('error') }}</p></div>
        @endif

        <div class="mb-4 p-4 bg-gray-900/50 border border-gray-600/50 rounded-xl">
            <p class="text-sm text-gray-400">Admin Cost: <span class="text-amber-400 font-bold">৳{{ number_format($package->reseller_cost ?? 0, 2) }}</span></p>
            <p class="text-sm text-gray-400 mt-1">Duration: <span class="text-white">{{ $package->getDurationText() }}</span></p>
        </div>

        <form method="POST" action="{{ route('reseller.packages.update', $package->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Your Selling Price *</label>
                <input type="number" name="price" value="{{ old('price', $package->price) }}" step="0.01" min="0" required class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-lg">
                <p class="text-xs text-gray-500 mt-1">Must be ≥ ৳{{ number_format($package->reseller_cost ?? 0, 2) }} (admin cost)</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('reseller.packages.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Update Price</button>
            </div>
        </form>
    </div>
</div>
@endsection
