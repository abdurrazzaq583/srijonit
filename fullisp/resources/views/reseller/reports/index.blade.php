@extends('layouts.reseller')
@section('title', 'Reports - Reseller Panel')
@section('content')
<div class="space-y-6" x-data="{ tab: 'sells' }">
    <div><h1 class="text-2xl font-bold text-white">Reports</h1><p class="text-gray-400 text-sm mt-1">Your sales and transactions overview</p></div>

    <form method="GET" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div><label class="block text-sm font-medium text-gray-300 mb-1">From</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"></div>
            <div><label class="block text-sm font-medium text-gray-300 mb-1">To</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"></div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500 transition-colors">Apply</button>
                @if (request('date_from') || request('date_to'))
                    <a href="{{ route('reseller.reports.index') }}" class="flex-1 rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 text-center">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-4"><p class="text-gray-400 text-sm mb-1">Total Clients</p><p class="text-2xl font-bold text-white">{{ number_format($totalClients) }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-4"><p class="text-gray-400 text-sm mb-1">Active Clients</p><p class="text-2xl font-bold text-emerald-400">{{ number_format($activeClients) }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-4"><p class="text-gray-400 text-sm mb-1">Recharges</p><p class="text-2xl font-bold text-blue-400">৳{{ number_format($rechargesTotal, 2) }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-4"><p class="text-gray-400 text-sm mb-1">Sells</p><p class="text-2xl font-bold text-emerald-400">৳{{ number_format($sellsTotal, 2) }}</p></div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button @click="tab = 'sells'" :class="tab === 'sells' ? 'bg-blue-600 text-white border-blue-500' : 'text-gray-400 hover:text-white hover:bg-gray-700/50 border-gray-700'" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition-all">Sells ({{ $sells->total() }})</button>
        <button @click="tab = 'recharges'" :class="tab === 'recharges' ? 'bg-blue-600 text-white border-blue-500' : 'text-gray-400 hover:text-white hover:bg-gray-700/50 border-gray-700'" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition-all">Recharges ({{ $recharges->total() }})</button>
    </div>

    <div x-show="tab === 'sells'" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-700/50 flex items-center justify-between"><h2 class="text-sm font-semibold text-white">Sells</h2><span class="text-xs text-gray-500">Total: ৳{{ number_format($sellsTotal, 2) }}</span></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead><tr><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Date</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Transaction</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Client</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Package</th><th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase">Amount</th></tr></thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($sells as $t)
                        <tr class="hover:bg-gray-700/20"><td class="px-4 py-3 text-sm text-gray-400">{{ $t->created_at->format('d M Y, h:i A') }}</td><td class="px-4 py-3"><code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $t->transaction_id }}</code></td><td class="px-4 py-3 text-sm text-white">{{ $t->client?->full_name ?: $t->client?->username ?: 'N/A' }}</td><td class="px-4 py-3 text-sm text-gray-300">{{ $t->package->name ?? $t->sellingPackage->name ?? '—' }}</td><td class="px-4 py-3 text-sm font-semibold text-blue-400 text-right">৳{{ number_format($t->amount, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">No sells found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">{{ $sells->links() }}</div>
    </div>

    <div x-show="tab === 'recharges'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-700/50 flex items-center justify-between"><h2 class="text-sm font-semibold text-white">Recharges</h2><span class="text-xs text-gray-500">Total: ৳{{ number_format($rechargesTotal, 2) }}</span></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead><tr><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Date</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Transaction</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Client</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Method</th><th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase">Amount</th><th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase">Status</th></tr></thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($recharges as $t)
                        <tr class="hover:bg-gray-700/20"><td class="px-4 py-3 text-sm text-gray-400">{{ $t->created_at->format('d M Y, h:i A') }}</td><td class="px-4 py-3"><code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $t->transaction_id }}</code></td><td class="px-4 py-3 text-sm text-white">{{ $t->client?->full_name ?: $t->client?->username ?: 'N/A' }}</td><td class="px-4 py-3 text-sm text-gray-300">{{ ucfirst($t->method ?? '—') }}</td><td class="px-4 py-3 text-sm font-semibold text-emerald-400 text-right">৳{{ number_format($t->amount, 2) }}</td><td class="px-4 py-3"><span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $t->status === 'completed' ? 'bg-green-500/10 text-green-400 ring-green-500/20' : ($t->status === 'pending' ? 'bg-yellow-500/10 text-yellow-400 ring-yellow-500/20' : 'bg-red-500/10 text-red-400 ring-red-500/20') }}">{{ ucfirst($t->status) }}</span></td></tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No recharges found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">{{ $recharges->links() }}</div>
    </div>
</div>
@endsection
