@extends('layouts.admin')

@php use App\Models\Setting; @endphp

@section('title', 'Settings - Hotspot Manager')

@section('content')
<div class="space-y-6" x-data="{ activeGateway: '{{ old('active_gateway', Setting::get('active_gateway', 'bkash')) }}' }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Settings</h1>
            <p class="text-gray-400 mt-1">Configure your system preferences</p>
        </div>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf

        <div class="space-y-6">
            {{-- Self Registration --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-white">Self Registration</h2>
                        <p class="text-sm text-gray-400 mt-0.5">Configure the public signup page, OTP verification, support number, and page availability.</p>
                    </div>
                    <a href="{{ route('admin.settings.landing') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-500">
                        Configure
                    </a>
                </div>
            </div>

            {{-- Login Page --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-white">Login Page</h2>
                        <p class="text-sm text-gray-400 mt-0.5">Customize the hotspot captive portal login page &mdash; title, logo, colors &mdash; and download the hotspot files.</p>
                    </div>
                    <a href="{{ route('admin.settings.loginPage') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-500">
                        Configure
                    </a>
                </div>
            </div>

            {{-- Hotspot API (Login by HTTP) --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-white">Hotspot API</h2>
                        <p class="text-sm text-gray-400 mt-0.5">Login by HTTP &mdash; enable the router key, choose how access is granted, and download a MikroTik-ready login.html.</p>
                    </div>
                    <a href="{{ route('admin.settings.hotspotApi') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-500">
                        Configure
                    </a>
                </div>
            </div>

            {{-- AI Intelligence --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-white">AI Intelligence</h2>
                        <p class="text-sm text-gray-400 mt-0.5">Tune the detection limits behind hotspot and PPPoE alerts, churn scoring and router health.</p>
                    </div>
                    <a href="{{ route('admin.settings.ai') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-500">
                        Configure
                    </a>
                </div>
            </div>

            {{-- System Settings (managed by Super Admin) --}}
            @php $systemKeys = config('saas.system_settings', []); @endphp
            @if ($systemKeys)
                <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-700/50">
                        <h2 class="text-lg font-semibold text-white">System Settings</h2>
                        <p class="text-sm text-gray-400 mt-0.5">Managed by the platform administrator &mdash; read only</p>
                    </div>
                    <div class="p-6 space-y-5">
                        @foreach ($systemKeys as $key)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                                <div class="sm:col-span-1">
                                    <label class="block text-sm font-medium text-gray-300">{{ ucwords(str_replace('_', ' ', $key)) }}</label>
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="text" value="{{ \App\Models\SuperSetting::get($key) ?: Setting::get($key) }}" readonly
                                        class="w-full rounded-xl border border-gray-700/50 bg-gray-900/30 px-4 py-2.5 text-gray-500 text-sm cursor-not-allowed">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- General --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">General</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Basic application settings</p>
                </div>
                <div class="p-6 space-y-5">
                    @foreach($settings->where('group', 'general') as $setting)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            <div class="sm:col-span-1">
                                <label class="block text-sm font-medium text-gray-300">{{ $setting->label }}</label>
                                @if($setting->description)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $setting->description }}</p>
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                @if($setting->type === 'boolean')
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                                        <input type="checkbox" name="settings[{{ $setting->key }}]" value="1" {{ old("settings.{$setting->key}", $setting->value) ? 'checked' : '' }} class="sr-only peer">
                                        <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                    </label>
                                @elseif($setting->type === 'textarea')
                                    <textarea name="settings[{{ $setting->key }}]" rows="3" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">{{ old("settings.{$setting->key}", $setting->value) }}</textarea>
                                @else
                                    <input type="{{ $setting->type === 'number' ? 'number' : 'text' }}" name="settings[{{ $setting->key }}]" value="{{ old("settings.{$setting->key}", $setting->value) }}" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Connection Mode (granted by the Super Admin) --}}
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-800">Connection Mode</h2>
                    <p class="text-sm text-gray-500 mt-0.5">How this panel talks to MikroTik. Set by the Super Admin &mdash; it cannot be changed from here.</p>
                </div>
                <div class="p-6 flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-5 py-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span class="text-sm text-gray-500">Hotspot</span>
                        <span class="text-sm font-semibold text-gray-800">{{ strtoupper(\App\Support\ConnectionMode::hotspot()) }}</span>
                    </div>
                    <div class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-5 py-2.5">
                        <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/></svg>
                        <span class="text-sm text-gray-500">PPPoE</span>
                        <span class="text-sm font-semibold text-gray-800">{{ strtoupper(\App\Support\ConnectionMode::pppoe()) }}</span>
                    </div>
                </div>
            </div>

            {{-- Theme Color --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Theme Color</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Navbar, sidebar, buttons — এর রঙ পছন্দমতো করুন</p>
                </div>
                <div class="p-6" x-data="{ color: '{{ old('theme_color', Setting::get('theme_color', '#4338ca')) }}' }">
                    @php
                        $presets = [
                            '#4338ca' => 'Indigo',
                            '#2563eb' => 'Blue',
                            '#7c3aed' => 'Violet',
                            '#0891b2' => 'Cyan',
                            '#059669' => 'Emerald',
                            '#16a34a' => 'Green',
                            '#d97706' => 'Amber',
                            '#ea580c' => 'Orange',
                            '#e11d48' => 'Rose',
                            '#9333ea' => 'Purple',
                            '#0d9488' => 'Teal',
                            '#4a8b82' => 'Sea Green',
                            '#475569' => 'Slate',
                        ];
                    @endphp
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-3">Preset Colors</label>
                            <div class="flex flex-wrap gap-3">
                                @foreach ($presets as $hex => $label)
                                    <button type="button"
                                        @click="color = '{{ $hex }}'"
                                        :class="color === '{{ $hex }}' ? 'ring-2 ring-white ring-offset-2 ring-offset-gray-800 scale-110' : 'hover:scale-105'"
                                        class="w-9 h-9 rounded-full transition-all duration-150 border border-white/10"
                                        style="background-color: {{ $hex }};"
                                        title="{{ $label }}"
                                    ></button>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Custom Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="color"
                                        class="w-10 h-10 rounded-lg border border-gray-600 bg-transparent cursor-pointer p-0.5">
                                    <input type="text" x-model="color" maxlength="7"
                                        class="w-28 rounded-xl border border-gray-600/50 bg-gray-900/50 px-3 py-2 text-white font-mono text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                        placeholder="#4338ca">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Preview</label>
                                <div class="flex items-center gap-2">
                                    <div class="w-10 h-10 rounded-xl border border-white/10" :style="`background-color: ${color}`"></div>
                                    <div class="px-3 py-1.5 rounded-lg text-white text-xs font-semibold" :style="`background-color: ${color}`">Button</div>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="theme_color" :value="color">
                    </div>
                </div>
            </div>

            {{-- Payment Gateway --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Payment Gateway</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Configure online payment integration</p>
                </div>
                <div class="p-6">

                    {{-- Gateway Tabs --}}
                    <div class="flex flex-wrap gap-2 mb-6 p-1 bg-gray-900/50 rounded-xl">
                        <button type="button" @click="activeGateway = 'bkash'" :class="activeGateway === 'bkash' ? 'bg-pink-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-pink-500/20 flex items-center justify-center text-[10px] font-bold text-pink-400">bK</span>
                            bKash
                        </button>
                        <button type="button" @click="activeGateway = 'rocket'" :class="activeGateway === 'rocket' ? 'bg-purple-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-purple-500/20 flex items-center justify-center text-[10px] font-bold text-purple-400">RC</span>
                            Rocket
                        </button>
                        <button type="button" @click="activeGateway = 'nagad'" :class="activeGateway === 'nagad' ? 'bg-orange-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-orange-500/20 flex items-center justify-center text-[10px] font-bold text-orange-400">NG</span>
                            Nagad
                        </button>
                        <button type="button" @click="activeGateway = 'sslcommerz'" :class="activeGateway === 'sslcommerz' ? 'bg-emerald-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-emerald-500/20 flex items-center justify-center text-[10px] font-bold text-emerald-400">SS</span>
                            SSLCommerz
                        </button>
                        <button type="button" @click="activeGateway = 'aamarpay'" :class="activeGateway === 'aamarpay' ? 'bg-sky-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-sky-500/20 flex items-center justify-center text-[10px] font-bold text-sky-400">AM</span>
                            aamarPay
                        </button>
                        <button type="button" @click="activeGateway = 'shurjopay'" :class="activeGateway === 'shurjopay' ? 'bg-teal-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-teal-500/20 flex items-center justify-center text-[10px] font-bold text-teal-400">SP</span>
                            ShurjoPay
                        </button>
                        <button type="button" @click="activeGateway = 'portwallet'" :class="activeGateway === 'portwallet' ? 'bg-indigo-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-indigo-500/20 flex items-center justify-center text-[10px] font-bold text-indigo-400">PW</span>
                            PortWallet
                        </button>
                        <button type="button" @click="activeGateway = 'moneybag'" :class="activeGateway === 'moneybag' ? 'bg-yellow-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-yellow-500/20 flex items-center justify-center text-[10px] font-bold text-yellow-400">MB</span>
                            Moneybag
                        </button>
                        <button type="button" @click="activeGateway = 'dgepay'" :class="activeGateway === 'dgepay' ? 'bg-cyan-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-cyan-500/20 flex items-center justify-center text-[10px] font-bold text-cyan-400">DG</span>
                            DGE Pay
                        </button>
                        <button type="button" @click="activeGateway = 'eps'" :class="activeGateway === 'eps' ? 'bg-blue-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-blue-500/20 flex items-center justify-center text-[10px] font-bold text-blue-400">EP</span>
                            EPS
                        </button>
                        <button type="button" @click="activeGateway = 'paystation'" :class="activeGateway === 'paystation' ? 'bg-rose-600 text-white shadow-lg' : 'text-gray-400 hover:text-white'" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all">
                            <span class="w-5 h-5 rounded bg-rose-500/20 flex items-center justify-center text-[10px] font-bold text-rose-400">PS</span>
                            PayStation
                        </button>
                    </div>

                    <input type="hidden" name="settings[active_gateway]" :value="activeGateway">

                    {{-- bKash --}}
                    <div x-show="activeGateway === 'bkash'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-pink-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-pink-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">bKash Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via bKash</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[bkash_enabled]" value="0">
                                    <input type="checkbox" name="settings[bkash_enabled]" value="1" {{ Setting::get('bkash_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-pink-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">App Key</label>
                                    <input type="text" name="settings[bkash_app_key]" value="{{ Setting::get('bkash_app_key') }}" placeholder="Enter bKash App Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-pink-500/50 focus:border-pink-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">App Secret</label>
                                    <input type="password" name="settings[bkash_app_secret]" value="{{ Setting::get('bkash_app_secret') }}" placeholder="Enter bKash App Secret" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-pink-500/50 focus:border-pink-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                                    <input type="text" name="settings[bkash_username]" value="{{ Setting::get('bkash_username') }}" placeholder="Enter bKash Username" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-pink-500/50 focus:border-pink-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                                    <input type="password" name="settings[bkash_password]" value="{{ Setting::get('bkash_password') }}" placeholder="Enter bKash Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-pink-500/50 focus:border-pink-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/bkash/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- Rocket --}}
                    <div x-show="activeGateway === 'rocket'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Rocket Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via Rocket</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[rocket_enabled]" value="0">
                                    <input type="checkbox" name="settings[rocket_enabled]" value="1" {{ Setting::get('rocket_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">User ID</label>
                                    <input type="text" name="settings[rocket_user_id]" value="{{ Setting::get('rocket_user_id') }}" placeholder="Enter Rocket User ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                                    <input type="password" name="settings[rocket_password]" value="{{ Setting::get('rocket_password') }}" placeholder="Enter Rocket Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API Key</label>
                                    <input type="password" name="settings[rocket_api_key]" value="{{ Setting::get('rocket_api_key') }}" placeholder="Enter Rocket API Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Secret Key</label>
                                    <input type="password" name="settings[rocket_secret_key]" value="{{ Setting::get('rocket_secret_key') }}" placeholder="Enter Rocket Secret Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/rocket/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- Nagad --}}
                    <div x-show="activeGateway === 'nagad'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-orange-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-orange-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Nagad Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via Nagad</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[nagad_enabled]" value="0">
                                    <input type="checkbox" name="settings[nagad_enabled]" value="1" {{ Setting::get('nagad_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-orange-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="settings[nagad_merchant_id]" value="{{ Setting::get('nagad_merchant_id') }}" placeholder="Enter Nagad Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Public Key</label>
                                    <input type="password" name="settings[nagad_public_key]" value="{{ Setting::get('nagad_public_key') }}" placeholder="Enter Nagad Public Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Private Key</label>
                                    <input type="password" name="settings[nagad_private_key]" value="{{ Setting::get('nagad_private_key') }}" placeholder="Enter Nagad Private Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API Endpoint</label>
                                    <input type="text" name="settings[nagad_api_url]" value="{{ Setting::get('nagad_api_url', 'https://sandbox.nagad.com.bd/api/df') }}" placeholder="https://sandbox.nagad.com.bd/api/df" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/nagad/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- SSLCommerz --}}
                    <div x-show="activeGateway === 'sslcommerz'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">SSLCommerz Payment</p>
                                        <p class="text-xs text-gray-400">Accept cards, mobile banking & wallet</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[sslcommerz_enabled]" value="0">
                                    <input type="checkbox" name="settings[sslcommerz_enabled]" value="1" {{ Setting::get('sslcommerz_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store ID</label>
                                    <input type="text" name="settings[sslcommerz_store_id]" value="{{ Setting::get('sslcommerz_store_id') }}" placeholder="Enter SSLCommerz Store ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store Password</label>
                                    <input type="password" name="settings[sslcommerz_store_password]" value="{{ Setting::get('sslcommerz_store_password') }}" placeholder="Enter Store Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Sandbox Mode</label>
                                <div class="flex items-center gap-3">
                                    <input type="hidden" name="settings[sslcommerz_sandbox]" value="0">
                                    <input type="checkbox" name="settings[sslcommerz_sandbox]" value="1" {{ Setting::get('sslcommerz_sandbox', '1') ? 'checked' : '' }} class="sr-only peer" id="ssl_sandbox">
                                    <label for="ssl_sandbox" class="relative inline-flex items-center cursor-pointer">
                                        <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                                    </label>
                                    <span class="text-sm text-gray-400">Enable sandbox for testing</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/sslcommerz/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- aamarPay --}}
                    <div x-show="activeGateway === 'aamarpay'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-sky-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">aamarPay Payment</p>
                                        <p class="text-xs text-gray-400">Cards, wallets, internet banking</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[aamarpay_enabled]" value="0">
                                    <input type="checkbox" name="settings[aamarpay_enabled]" value="1" {{ Setting::get('aamarpay_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-sky-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="settings[aamarpay_merchant_id]" value="{{ Setting::get('aamarpay_merchant_id') }}" placeholder="Enter aamarPay Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/50 focus:border-sky-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Secret Key</label>
                                    <input type="password" name="settings[aamarpay_secret_key]" value="{{ Setting::get('aamarpay_secret_key') }}" placeholder="Enter aamarPay Secret Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/50 focus:border-sky-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Sandbox Mode</label>
                                <div class="flex items-center gap-3">
                                    <input type="hidden" name="settings[aamarpay_sandbox]" value="0">
                                    <input type="checkbox" name="settings[aamarpay_sandbox]" value="1" {{ Setting::get('aamarpay_sandbox', '1') ? 'checked' : '' }} class="sr-only peer" id="am_sandbox">
                                    <label for="am_sandbox" class="relative inline-flex items-center cursor-pointer">
                                        <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-sky-600"></div>
                                    </label>
                                    <span class="text-sm text-gray-400">Enable sandbox for testing</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/aamarpay/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- ShurjoPay --}}
                    <div x-show="activeGateway === 'shurjopay'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-teal-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-teal-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">ShurjoPay Payment</p>
                                        <p class="text-xs text-gray-400">Cards, wallets, internet banking</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[shurjopay_enabled]" value="0">
                                    <input type="checkbox" name="settings[shurjopay_enabled]" value="1" {{ Setting::get('shurjopay_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-teal-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store Username</label>
                                    <input type="text" name="settings[shurjopay_username]" value="{{ Setting::get('shurjopay_username') }}" placeholder="Enter ShurjoPay Username" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/50 focus:border-teal-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store Password</label>
                                    <input type="password" name="settings[shurjopay_password]" value="{{ Setting::get('shurjopay_password') }}" placeholder="Enter ShurjoPay Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/50 focus:border-teal-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API Endpoint</label>
                                    <input type="text" name="settings[shurjopay_api_url]" value="{{ Setting::get('shurjopay_api_url', 'https://sandbox.shurjopay.com.bd/api/') }}" placeholder="https://sandbox.shurjopay.com.bd/api/" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/50 focus:border-teal-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/shurjopay/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- PortWallet --}}
                    <div x-show="activeGateway === 'portwallet'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">PortWallet Payment</p>
                                        <p class="text-xs text-gray-400">Cards, mobile wallets</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[portwallet_enabled]" value="0">
                                    <input type="checkbox" name="settings[portwallet_enabled]" value="1" {{ Setting::get('portwallet_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="settings[portwallet_merchant_id]" value="{{ Setting::get('portwallet_merchant_id') }}" placeholder="Enter PortWallet Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Secret Key</label>
                                    <input type="password" name="settings[portwallet_secret_key]" value="{{ Setting::get('portwallet_secret_key') }}" placeholder="Enter PortWallet Secret Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/portwallet/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- Moneybag --}}
                    <div x-show="activeGateway === 'moneybag'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-yellow-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Moneybag Payment</p>
                                        <p class="text-xs text-gray-400">Cards, wallets, bank transfers</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[moneybag_enabled]" value="0">
                                    <input type="checkbox" name="settings[moneybag_enabled]" value="1" {{ Setting::get('moneybag_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-yellow-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store ID</label>
                                    <input type="text" name="settings[moneybag_store_id]" value="{{ Setting::get('moneybag_store_id') }}" placeholder="Enter Moneybag Store ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500/50 focus:border-yellow-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store Password</label>
                                    <input type="password" name="settings[moneybag_store_password]" value="{{ Setting::get('moneybag_store_password') }}" placeholder="Enter Moneybag Store Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-500/50 focus:border-yellow-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/moneybag/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- DGE Pay --}}
                    <div x-show="activeGateway === 'dgepay'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">DGE Pay Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via DGE Pay</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[dgepay_enabled]" value="0">
                                    <input type="checkbox" name="settings[dgepay_enabled]" value="1" {{ Setting::get('dgepay_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-cyan-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client ID</label>
                                    <input type="text" name="settings[dgepay_client_id]" value="{{ Setting::get('dgepay_client_id') }}" placeholder="Enter DGE Pay Client ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client Secret</label>
                                    <input type="password" name="settings[dgepay_client_secret]" value="{{ Setting::get('dgepay_client_secret') }}" placeholder="Enter DGE Pay Client Secret" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client API Key</label>
                                    <input type="text" name="settings[dgepay_client_api_key]" value="{{ Setting::get('dgepay_client_api_key') }}" placeholder="Enter DGE Pay Client API Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="settings[dgepay_api_url]" value="{{ Setting::get('dgepay_api_url', 'https://apiv2.dgepay.net/dipon/v3') }}" placeholder="https://apiv2.dgepay.net/dipon/v3" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/dgepay/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- EPS --}}
                    <div x-show="activeGateway === 'eps'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">EPS Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via EPS</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[eps_enabled]" value="0">
                                    <input type="checkbox" name="settings[eps_enabled]" value="1" {{ Setting::get('eps_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                                    <input type="text" name="settings[eps_username]" value="{{ Setting::get('eps_username') }}" placeholder="Enter EPS Username" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                                    <input type="password" name="settings[eps_password]" value="{{ Setting::get('eps_password') }}" placeholder="Enter EPS Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Hash Key</label>
                                    <input type="password" name="settings[eps_hash_key]" value="{{ Setting::get('eps_hash_key') }}" placeholder="Enter EPS Hash Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="settings[eps_merchant_id]" value="{{ Setting::get('eps_merchant_id') }}" placeholder="Enter EPS Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store ID</label>
                                    <input type="text" name="settings[eps_store_id]" value="{{ Setting::get('eps_store_id') }}" placeholder="Enter EPS Store ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="settings[eps_api_url]" value="{{ Setting::get('eps_api_url', 'https://sandboxpgapi.eps.com.bd/v1') }}" placeholder="https://sandboxpgapi.eps.com.bd/v1" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/eps/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    {{-- PayStation --}}
                    <div x-show="activeGateway === 'paystation'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">PayStation Payment</p>
                                        <p class="text-xs text-gray-400">Accept payments via PayStation</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="settings[paystation_enabled]" value="0">
                                    <input type="checkbox" name="settings[paystation_enabled]" value="1" {{ Setting::get('paystation_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="settings[paystation_merchant_id]" value="{{ Setting::get('paystation_merchant_id') }}" placeholder="Enter PayStation Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                                    <input type="password" name="settings[paystation_password]" value="{{ Setting::get('paystation_password') }}" placeholder="Enter PayStation Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="settings[paystation_api_url]" value="{{ Setting::get('paystation_api_url', 'https://sandbox.paystation.com.bd') }}" placeholder="https://sandbox.paystation.com.bd" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/payment/paystation/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Automation --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Automation</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Automatic actions and scheduling</p>
                </div>
                <div class="p-6 space-y-5">
                    @foreach($settings->where('group', 'automation') as $setting)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            <div class="sm:col-span-1">
                                <label class="block text-sm font-medium text-gray-300">{{ $setting->label }}</label>
                                @if($setting->description)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $setting->description }}</p>
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                @if($setting->type === 'boolean')
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                                        <input type="checkbox" name="settings[{{ $setting->key }}]" value="1" {{ old("settings.{$setting->key}", $setting->value) ? 'checked' : '' }} class="sr-only peer">
                                        <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                    </label>
                                @else
                                    <input type="{{ $setting->type === 'number' ? 'number' : 'text' }}" name="settings[{{ $setting->key }}]" value="{{ old("settings.{$setting->key}", $setting->value) }}" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Security --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Security</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Security and access control settings</p>
                </div>
                <div class="p-6 space-y-5">
                    @foreach($settings->where('group', 'security') as $setting)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            <div class="sm:col-span-1">
                                <label class="block text-sm font-medium text-gray-300">{{ $setting->label }}</label>
                                @if($setting->description)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $setting->description }}</p>
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                @if($setting->type === 'boolean')
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                                        <input type="checkbox" name="settings[{{ $setting->key }}]" value="1" {{ old("settings.{$setting->key}", $setting->value) ? 'checked' : '' }} class="sr-only peer">
                                        <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after-border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                    </label>
                                @elseif($setting->type === 'textarea')
                                    <textarea name="settings[{{ $setting->key }}]" rows="3" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">{{ old("settings.{$setting->key}", $setting->value) }}</textarea>
                                @else
                                    <input type="{{ $setting->type === 'number' ? 'number' : 'text' }}" name="settings[{{ $setting->key }}]" value="{{ old("settings.{$setting->key}", $setting->value) }}" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end mt-6">
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 text-white font-medium rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 transition-all text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4.5 12.75l6 6 9-13.5"/></svg>
                Save Settings
            </button>
        </div>
    </form>
</div>
@endsection
