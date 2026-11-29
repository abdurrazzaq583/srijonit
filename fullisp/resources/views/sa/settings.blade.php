@extends('layouts.superadmin')

@php use App\Models\SuperSetting; @endphp

@section('title', 'Super Admin Settings')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <span>Settings</span>
@endsection

@section('content')
<div class="space-y-6" x-data="{ activeGateway: '{{ old('active_gateway', 'dgepay') }}' }">
    <div>
        <h1 class="text-2xl font-bold text-white">Platform Settings</h1>
        <p class="text-gray-400 mt-1">Payment gateways used by ISP admins, system settings, and SaaS defaults</p>
    </div>

    <form action="{{ route('sa.settings.update') }}" method="POST">
        @csrf

        <div class="space-y-6">

            {{-- Super Admin Payment Gateways --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Subscription Payment Gateways</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Used when ISP admins pay their invoices or recharge advance balance</p>
                </div>
                <div class="p-6">
                    <div class="flex flex-wrap gap-2 mb-6 p-1 bg-gray-900/50 rounded-xl">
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

                    {{-- DGE Pay --}}
                    <div x-show="activeGateway === 'dgepay'" x-transition>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between p-4 bg-gray-900/50 rounded-xl border border-gray-700/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-500/10 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">DGE Pay</p>
                                        <p class="text-xs text-gray-400">Collect subscription fees via DGE Pay</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="sa_dgepay_enabled" value="0">
                                    <input type="checkbox" name="sa_dgepay_enabled" value="1" {{ SuperSetting::get('sa_dgepay_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-cyan-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client ID</label>
                                    <input type="text" name="sa_dgepay_client_id" value="{{ SuperSetting::get('sa_dgepay_client_id') }}" placeholder="Enter DGE Pay Client ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client Secret</label>
                                    <input type="password" name="sa_dgepay_client_secret" value="{{ SuperSetting::get('sa_dgepay_client_secret') }}" placeholder="Enter Client Secret" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Client API Key</label>
                                    <input type="text" name="sa_dgepay_client_api_key" value="{{ SuperSetting::get('sa_dgepay_client_api_key') }}" placeholder="Enter Client API Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="sa_dgepay_api_url" value="{{ SuperSetting::get('sa_dgepay_api_url', 'https://apiv2.dgepay.net/dipon/v3') }}" placeholder="https://apiv2.dgepay.net/dipon/v3" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500/50 focus:border-cyan-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/sa-payment/dgepay/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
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
                                        <p class="text-sm font-semibold text-white">EPS</p>
                                        <p class="text-xs text-gray-400">Collect subscription fees via EPS</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="sa_eps_enabled" value="0">
                                    <input type="checkbox" name="sa_eps_enabled" value="1" {{ SuperSetting::get('sa_eps_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Hash Key</label>
                                    <input type="text" name="sa_eps_hash_key" value="{{ SuperSetting::get('sa_eps_hash_key') }}" placeholder="Enter Hash Key" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="sa_eps_merchant_id" value="{{ SuperSetting::get('sa_eps_merchant_id') }}" placeholder="Enter Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Store ID</label>
                                    <input type="text" name="sa_eps_store_id" value="{{ SuperSetting::get('sa_eps_store_id') }}" placeholder="Enter Store ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="sa_eps_api_url" value="{{ SuperSetting::get('sa_eps_api_url') }}" placeholder="EPS API endpoint" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/sa-payment/eps/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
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
                                        <p class="text-sm font-semibold text-white">PayStation</p>
                                        <p class="text-xs text-gray-400">Collect subscription fees via PayStation</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="sa_paystation_enabled" value="0">
                                    <input type="checkbox" name="sa_paystation_enabled" value="1" {{ SuperSetting::get('sa_paystation_enabled') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Merchant ID</label>
                                    <input type="text" name="sa_paystation_merchant_id" value="{{ SuperSetting::get('sa_paystation_merchant_id') }}" placeholder="Enter Merchant ID" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                                    <input type="password" name="sa_paystation_password" value="{{ SuperSetting::get('sa_paystation_password') }}" placeholder="Enter Password" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-1.5">API URL</label>
                                    <input type="text" name="sa_paystation_api_url" value="{{ SuperSetting::get('sa_paystation_api_url') }}" placeholder="PayStation API endpoint" class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">Callback URL</label>
                                <input type="text" value="{{ url('/api/sa-payment/paystation/callback') }}" readonly class="w-full rounded-xl border border-gray-600/50 bg-gray-900/30 px-4 py-2.5 text-gray-400 text-sm font-mono cursor-not-allowed">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- System Settings --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">System Settings</h2>
                    <p class="text-sm text-gray-400 mt-0.5">System-level configuration. ISP admins will see these as read-only.</p>
                </div>
                <div class="p-6 space-y-5">
                    @foreach ($systemSettings as $key)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            <div class="sm:col-span-1">
                                <label class="block text-sm font-medium text-gray-300">{{ ucwords(str_replace('_', ' ', $key)) }}</label>
                            </div>
                            <div class="sm:col-span-2">
                                <input type="text" name="{{ $key }}" value="{{ SuperSetting::get($key) }}" placeholder="{{ $key }}"
                                    class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500/50">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- SaaS Defaults --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">SaaS Defaults</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Applied to newly self-registered ISP admins</p>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Default Client Limit</label>
                        <input type="number" name="default_user_limit" min="1" value="{{ SuperSetting::get('default_user_limit', config('saas.default_user_limit')) }}"
                            class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500/50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Default Monthly Fee</label>
                        <input type="number" name="default_monthly_fee" min="0" step="0.01" value="{{ SuperSetting::get('default_monthly_fee', config('saas.default_monthly_fee')) }}"
                            class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500/50">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    class="px-8 py-3 bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white font-semibold rounded-xl shadow-lg shadow-indigo-500/20 transition-all">
                    Save Settings
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
