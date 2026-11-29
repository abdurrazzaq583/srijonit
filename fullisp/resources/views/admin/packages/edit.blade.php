@extends('layouts.admin')

@section('title', 'Edit Package - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.packages.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Edit Package</h1>
            <p class="text-gray-400 text-sm mt-0.5">Editing <span class="text-white font-medium">{{ $package->name }}</span></p>
        </div>
    </div>

    <form action="{{ route('admin.packages.update', $package->id) }}" method="POST" class="max-w-3xl">
        @csrf
        @method('PUT')

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-data="{ ptype: '{{ old('type', $package->type) }}' }">
                @if (($mode ?? 'radius') === 'radius')
                <div class="sm:col-span-2 rounded-xl border border-gray-700/50 bg-gray-900/30 px-4 py-3 text-xs text-gray-400">
                    RADIUS mode: package সব রাউটারে কাজ করবে (RADIUS group), তাই Router বাছাই লাগে না।
                </div>
                @else
                <div class="sm:col-span-2">
                    <label for="router_id" class="block text-sm font-medium text-gray-300 mb-1.5">Router <span class="text-red-400">*</span></label>
                    <select id="router_id" name="router_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="" disabled {{ old('router_id', $package->router_id) ? '' : 'selected' }}>Select Router</option>
                        @foreach ($routers as $router)
                            <option value="{{ $router->id }}" {{ old('router_id', $package->router_id) == $router->id ? 'selected' : '' }}>{{ $router->name }} ({{ $router->ip_address }})</option>
                        @endforeach
                    </select>
                    @error('router_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @endif
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-gray-300 mb-1.5">Package Name <span class="text-red-400">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $package->name) }}" required placeholder="e.g. Basic 30 Days" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-300 mb-1.5">Description</label>
                    <textarea id="description" name="description" rows="2" placeholder="Optional package description" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">{{ old('description', $package->description) }}</textarea>
                    @error('description') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-300 mb-1.5">Type <span class="text-red-400">*</span></label>
                    <select id="type" name="type" x-model="ptype" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="one_time">One Time</option>
                        <option value="fix">Fix (Monthly)</option>
                    </select>
                    @error('type') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    <p class="text-gray-500 text-xs mt-1">Fix = মাসিক same-date bill। One Time = voucher/self-register।</p>
                </div>
                <div>
                    <label for="price" class="block text-sm font-medium text-gray-300 mb-1.5">Price (৳) <span class="text-red-400">*</span></label>
                    <input type="number" id="price" name="price" step="0.01" value="{{ old('price', $package->price) }}" required placeholder="0.00" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('price') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div x-show="ptype === 'one_time'">
                    <label for="duration" class="block text-sm font-medium text-gray-300 mb-1.5">Duration <span class="text-red-400">*</span></label>
                    @php
                        $tm = (int) ($package->duration_value ?? 0);
                        if ($tm > 0 && $tm % 1440 === 0) {
                            $dVal = intdiv($tm, 1440);
                            $dType = 'days';
                        } elseif ($tm > 0 && $tm % 60 === 0) {
                            $dVal = intdiv($tm, 60);
                            $dType = 'hours';
                        } else {
                            $dVal = max(1, $tm);
                            $dType = 'days';
                        }
                    @endphp
                    <input type="number" id="duration" name="duration" min="1" value="{{ old('duration', $dVal) }}" :required="ptype === 'one_time'" placeholder="e.g. 30" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('duration') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div x-show="ptype === 'one_time'">
                    <label for="duration_type" class="block text-sm font-medium text-gray-300 mb-1.5">Duration Type <span class="text-red-400">*</span></label>
                    <select id="duration_type" name="duration_type" :required="ptype === 'one_time'" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="days" {{ old('duration_type', $dType) === 'days' ? 'selected' : '' }}>Days</option>
                        <option value="hours" {{ old('duration_type', $dType) === 'hours' ? 'selected' : '' }}>Hours</option>
                        <option value="months" {{ old('duration_type', $dType) === 'months' ? 'selected' : '' }}>Months</option>
                    </select>
                    @error('duration_type') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div x-show="ptype === 'fix'" class="sm:col-span-2">
                    <p class="rounded-xl border border-gray-700/50 bg-gray-900/30 px-4 py-3 text-xs text-gray-400">Fix package: প্রতি মাসে same date-এ bill হবে (active date → next month ওই date)। Duration লাগে না।</p>
                </div>
                <div>
                    <label for="speed_limit" class="block text-sm font-medium text-gray-300 mb-1.5">Speed Limit</label>
                    <input type="text" id="speed_limit" name="speed_limit" value="{{ old('speed_limit', $package->speed_limit) }}" placeholder="e.g. 10M/5M" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('speed_limit') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rate_limit_up" class="block text-sm font-medium text-gray-300 mb-1.5">Rate Limit Up</label>
                    <input type="text" id="rate_limit_up" name="rate_limit_up" value="{{ old('rate_limit_up', $package->rate_limit_up) }}" placeholder="e.g. 5M" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('rate_limit_up') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rate_limit_down" class="block text-sm font-medium text-gray-300 mb-1.5">Rate Limit Down</label>
                    <input type="text" id="rate_limit_down" name="rate_limit_down" value="{{ old('rate_limit_down', $package->rate_limit_down) }}" placeholder="e.g. 10M" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('rate_limit_down') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="data_cap" class="block text-sm font-medium text-gray-300 mb-1.5">Data Cap</label>
                    <input type="text" id="data_cap" name="data_cap" value="{{ old('data_cap', $package->data_cap) }}" placeholder="e.g. 50GB (empty = unlimited)" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('data_cap') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="device_limit" class="block text-sm font-medium text-gray-300 mb-1.5">Device Limit</label>
                    <input type="number" id="device_limit" name="device_limit" value="{{ old('device_limit', $package->device_limit) }}" placeholder="0 = unlimited" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('device_limit') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @if (($mode ?? 'radius') === 'radius')
                <div>
                    <label for="bulk_price" class="block text-sm font-medium text-gray-300 mb-1.5">Bulk Price (৳)</label>
                    <input type="number" step="0.01" id="bulk_price" name="bulk_price" value="{{ old('bulk_price', $sellingPackage->bulk_price ?? '') }}" placeholder="Optional" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('bulk_price') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reseller_cost" class="block text-sm font-medium text-gray-300 mb-1.5">Reseller Cost (৳)</label>
                    <input type="number" step="0.01" id="reseller_cost" name="reseller_cost" value="{{ old('reseller_cost', $sellingPackage->reseller_cost ?? '') }}" placeholder="Optional" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('reseller_cost') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @endif
                @if (($mode ?? 'radius') !== 'radius')
                <div>
                    <label for="user_profile" class="block text-sm font-medium text-gray-300 mb-1.5">User Profile</label>
                    <input type="text" id="user_profile" name="user_profile" value="{{ old('user_profile', $package->user_profile) }}" placeholder="MikroTik profile name" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('user_profile') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @endif
                <div>
                    <label for="burst_limit" class="block text-sm font-medium text-gray-300 mb-1.5">Burst Limit</label>
                    <input type="text" id="burst_limit" name="burst_limit" value="{{ old('burst_limit', $package->burst_limit) }}" placeholder="e.g. 20M" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('burst_limit') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="burst_threshold" class="block text-sm font-medium text-gray-300 mb-1.5">Burst Threshold</label>
                    <input type="text" id="burst_threshold" name="burst_threshold" value="{{ old('burst_threshold', $package->burst_threshold) }}" placeholder="e.g. 5M" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('burst_threshold') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="burst_time" class="block text-sm font-medium text-gray-300 mb-1.5">Burst Time</label>
                    <input type="text" id="burst_time" name="burst_time" value="{{ old('burst_time', $package->burst_time) }}" placeholder="e.g. 12" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('burst_time') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="priority" class="block text-sm font-medium text-gray-300 mb-1.5">Priority</label>
                    <input type="number" id="priority" name="priority" value="{{ old('priority', $package->priority) }}" placeholder="0" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    @error('priority') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 mt-6">
            <a href="{{ route('admin.packages.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-400 hover:text-white bg-gray-700 hover:bg-gray-600 rounded-xl transition-colors">Cancel</a>
            <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 transition-all duration-200">Update Package</button>
        </div>
    </form>
</div>
@endsection
