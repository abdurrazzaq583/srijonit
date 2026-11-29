@extends('layouts.superadmin')

@section('title', $admin ? 'Edit ISP Admin' : 'Add ISP Admin')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <a href="{{ route('sa.admins.index') }}" class="hover:text-white">ISP Admins</a>
    <span class="text-gray-600">/</span>
    <span>{{ $admin ? 'Edit #' . $admin->isp_id : 'Add' }}</span>
@endsection

@section('content')
    <div class="max-w-3xl">
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-6 mb-6">
            <h1 class="text-xl font-bold text-white mb-1">{{ $admin ? 'Edit ISP Admin #' . $admin->isp_id : 'Add ISP Admin' }}</h1>
            <p class="text-sm text-gray-400">{{ $admin ? 'Update account details and billing plan.' : 'A new ISP admin will be assigned the next available ISP ID.' }}</p>
            @if ($admin)
                <p class="text-sm text-gray-500 mt-2">Billing start: <span class="text-gray-300">{{ $admin->billing_start_date ?? '—' }}</span> &middot; Advance balance: <span class="text-emerald-400 font-medium">{{ number_format($admin->advance_balance, 2) }}</span></p>
            @endif
        </div>

        <form method="POST" action="{{ $admin ? route('sa.admins.update', $admin->id) : route('sa.admins.store') }}" class="bg-gray-900 border border-gray-800 rounded-xl p-6 space-y-6">
            @csrf
            @if ($admin)
                @method('PUT')
            @endif

            @if (!$admin)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">ISP ID</label>
                        <input type="text" value="#{{ $nextIspId }}" disabled
                            class="w-full px-4 py-2.5 bg-gray-800 border border-gray-700 rounded-xl text-sm text-gray-400">
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="full_name" class="block text-sm font-medium text-gray-300 mb-1.5">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $admin->full_name ?? '') }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-300 mb-1.5">Phone</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $admin->phone ?? '') }}"
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username', $admin->username ?? '') }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $admin->email ?? '') }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">Password {{ $admin ? '(leave blank to keep current)' : '' }}</label>
                <input type="password" id="password" name="password" {{ $admin ? '' : 'required' }}
                    class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-gray-300 mb-1.5">Address</label>
                <input type="text" id="address" name="address" value="{{ old('address', $admin->address ?? '') }}"
                    class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="user_limit" class="block text-sm font-medium text-gray-300 mb-1.5">Client Limit</label>
                    <input type="number" id="user_limit" name="user_limit" min="1" value="{{ old('user_limit', $admin->user_limit ?? 100) }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
                <div>
                    <label for="monthly_fee" class="block text-sm font-medium text-gray-300 mb-1.5">Monthly Fee</label>
                    <input type="number" id="monthly_fee" name="monthly_fee" min="0" step="0.01" value="{{ old('monthly_fee', $admin->monthly_fee ?? 0) }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
                <div>
                    <label for="billing_start_date" class="block text-sm font-medium text-gray-300 mb-1.5">Billing Start Date</label>
                    <input type="date" id="billing_start_date" name="billing_start_date" value="{{ old('billing_start_date', $admin->billing_start_date ?? now()->toDateString()) }}" required
                        class="w-full px-4 py-2.5 bg-gray-950 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-800">
                <a href="{{ route('sa.admins.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-400 hover:text-white transition-colors">Cancel</a>
                <button type="submit"
                    class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl transition-all">
                    {{ $admin ? 'Save Changes' : 'Create ISP Admin' }}
                </button>
            </div>
        </form>

        @if ($admin)
            {{-- Approval / status actions --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">
                @if (!$admin->approved)
                    <form method="POST" action="{{ route('sa.admins.approve', $admin->id) }}" class="bg-gray-900 border border-gray-800 rounded-xl p-5">
                        @csrf
                        <p class="text-sm text-gray-400 mb-3">This account has <span class="text-amber-400 font-medium">not been approved</span> yet. Approving will enable login and start the billing cycle.</p>
                        <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold rounded-xl transition-colors">Approve &amp; Start Billing</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('sa.admins.toggleStatus', $admin->id) }}" class="bg-gray-900 border border-gray-800 rounded-xl p-5">
                    @csrf
                    <p class="text-sm text-gray-400 mb-3">Current status: <span class="{{ $admin->status ? 'text-emerald-400' : 'text-red-400' }} font-medium">{{ $admin->status ? 'Enabled' : 'Suspended' }}</span>. Suspended admins cannot use the panel.</p>
                    <button type="submit" class="w-full px-4 py-2.5 bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold rounded-xl transition-colors">
                        {{ $admin->status ? 'Suspend Account' : 'Enable Account' }}
                    </button>
                </form>
            </div>

            {{-- Module permissions --}}
            <form method="POST" action="{{ route('sa.admins.permissions', $admin->id) }}" class="bg-gray-900 border border-gray-800 rounded-xl p-6 mt-6">
                @csrf
                <h2 class="text-lg font-semibold text-white mb-1">Module Permissions</h2>
                <p class="text-sm text-gray-400 mb-4">Choose which modules this ISP admin can access.</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach ($modules as $key => $label)
                        @php
                            $checked = $admin->canModule($key);
                        @endphp
                        <label class="flex items-center gap-3 px-4 py-3 bg-gray-950 border border-gray-800 rounded-xl cursor-pointer hover:border-gray-600 transition-colors">
                            <input type="checkbox" name="modules[]" value="{{ $key }}" @checked($checked)
                                class="w-4 h-4 rounded border-gray-600 bg-gray-900 text-indigo-500 focus:ring-indigo-500/50 focus:ring-offset-0">
                            <span class="text-sm text-gray-300">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                {{-- Services: which products this ISP offers --}}
                <div class="mt-8 pt-6 border-t border-gray-800">
                    <h3 class="text-lg font-semibold text-white mb-1">Services</h3>
                    <p class="text-sm text-gray-400 mb-4">Which services does this ISP offer? This gates the matching navigation sections.</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach (config('saas.services', []) as $key => $label)
                            <label class="flex items-center gap-3 px-4 py-3 bg-gray-950 border border-gray-800 rounded-xl cursor-pointer hover:border-gray-600 transition-colors">
                                <input type="checkbox" name="services[]" value="{{ $key }}" @checked($admin->hasService($key))
                                    class="w-4 h-4 rounded border-gray-600 bg-gray-900 text-indigo-500 focus:ring-indigo-500/50 focus:ring-offset-0">
                                <span class="text-sm text-gray-300">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                {{-- Connection mode: per service, decided here --}}
                <div class="mt-8 pt-6 border-t border-gray-800">
                    <h3 class="text-lg font-semibold text-white mb-1">Connection Mode</h3>
                    <p class="text-sm text-gray-400 mb-4">How this ISP's panel talks to MikroTik, per service. The ISP admin cannot change these.</p>
                    @php
                        $modeDefaults = ['hotspot_mode' => 'radius', 'pppoe_mode' => 'api', 'static_mode' => 'api'];
                        $modeLabels = ['hotspot_mode' => 'Hotspot', 'pppoe_mode' => 'PPPoE', 'static_mode' => 'Static IP'];
                    @endphp
                    <div class="space-y-4">
                        @foreach ($modeLabels as $field => $serviceLabel)
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">{{ $serviceLabel }} Connection</label>
                                <div class="grid grid-cols-2 gap-4">
                                    @foreach (config('saas.connection_modes', []) as $key => $label)
                                        <label class="flex items-center justify-center gap-2 px-4 py-2.5 bg-gray-950 border border-gray-800 rounded-xl cursor-pointer hover:border-gray-600 transition-colors">
                                            <input type="radio" name="{{ $field }}" value="{{ $key }}"
                                                @checked(($admin->permissions[$field] ?? $admin->grantedConnectionMode() ?? $modeDefaults[$field]) === $key)
                                                class="w-4 h-4 border-gray-600 bg-gray-900 text-indigo-500 focus:ring-indigo-500/50 focus:ring-offset-0">
                                            <span class="text-sm text-gray-300">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex items-center justify-between mt-4">
                    <button type="button" onclick="(function(){const f=document.currentScript.closest('form');f.querySelectorAll('input[name=\'modules[]\']').forEach(c=>c.checked=true);f.querySelectorAll('input[name=\'services[]\']').forEach(c=>c.checked=true);['hotspot_mode','pppoe_mode','static_mode'].forEach(n=>{const r=f.querySelector('input[name=\''+n+'\'][value=\'radius\']');if(r) r.checked=true;});})()" class="px-4 py-2.5 bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold rounded-xl transition-colors">Allow All</button>
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition-colors">Save Permissions</button>
                </div>
            </form>
        @endif
    </div>
@endsection
