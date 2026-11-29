@extends('layouts.admin')

@section('title', $client ? 'Edit Static Client' : 'Add Static Client')

@section('content')
@php $editing = (bool) $client; @endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ $editing ? 'Edit Static Client' : 'Add Static Client' }}</h1>
            <p class="text-gray-400 text-sm mt-1">Static IP / CGNAT subscriber details</p>
        </div>
        <div>
            <a href="{{ route('admin.static.index') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600 transition-colors">Back to list</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-red-500/10 border border-red-500/30 rounded-xl">
            <ul class="list-disc list-inside text-sm text-red-400 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.static.update', $client->id) : route('admin.static.store') }}"
        class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-4">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Name <span class="text-red-400">*</span></label>
                <input type="text" name="name" value="{{ old('name', $client->name ?? '') }}" required
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $client->phone ?? '') }}"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('phone')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Status <span class="text-red-400">*</span></label>
                <select name="status" required class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                    @foreach (\App\Models\StaticClient::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $client->status ?? 'active') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Static IP <span class="text-red-400">*</span></label>
                <input type="text" name="ip_address" value="{{ old('ip_address', $client->ip_address ?? '') }}" required placeholder="e.g. 103.10.10.5"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('ip_address')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address', $client->mac_address ?? '') }}" placeholder="AA:BB:CC:DD:EE:FF"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('mac_address')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Rate Limit</label>
                <input type="text" name="rate_limit" value="{{ old('rate_limit', $client->rate_limit ?? '') }}" placeholder="e.g. 10M/10M"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('rate_limit')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Gateway</label>
                <input type="text" name="gateway" value="{{ old('gateway', $client->gateway ?? '') }}" placeholder="e.g. 103.10.10.1"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('gateway')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Subnet Mask</label>
                <input type="text" name="subnet_mask" value="{{ old('subnet_mask', $client->subnet_mask ?? '') }}" placeholder="e.g. 255.255.255.0"
                    class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
                @error('subnet_mask')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">Address</label>
            <input type="text" name="address" value="{{ old('address', $client->address ?? '') }}"
                class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
            @error('address')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">Notes</label>
            <textarea name="notes" rows="3" class="w-full rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">{{ old('notes', $client->notes ?? '') }}</textarea>
            @error('notes')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.static.index') }}" class="rounded-lg bg-gray-700 px-5 py-2.5 text-sm font-medium text-gray-200 hover:bg-gray-600 transition-colors">Cancel</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition-colors">
                {{ $editing ? 'Update Client' : 'Create Client' }}
            </button>
        </div>
    </form>
</div>
@endsection
