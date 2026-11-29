@extends('layouts.reseller')
@section('title', 'Payments - Reseller Panel')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Transaction History</h1>

<form method="GET" class="flex gap-3 mb-6">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search client..." class="flex-1 px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">
    <select name="type" class="px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
        <option value="">All Types</option>
        <option value="package_purchase" {{ request('type') === 'package_purchase' ? 'selected' : '' }}>Package Purchase</option>
        <option value="recharge" {{ request('type') === 'recharge' ? 'selected' : '' }}>Recharge</option>
    </select>
    <button type="submit" class="px-4 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Filter</button>
</form>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-700/50">
                <th class="px-4 py-3 text-left text-gray-400">Date</th>
                <th class="px-4 py-3 text-left text-gray-400">Client</th>
                <th class="px-4 py-3 text-left text-gray-400">Type</th>
                <th class="px-4 py-3 text-right text-gray-400">Amount</th>
                <th class="px-4 py-3 text-right text-gray-400">Commission</th>
                <th class="px-4 py-3 text-left text-gray-400">Notes</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($transactions as $t)
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-gray-300 text-sm">{{ $t->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3 text-white">{{ $t->client->username ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-400">{{ ucfirst(str_replace('_', ' ', $t->type)) }}</td>
                    <td class="px-4 py-3 text-right text-white">৳{{ number_format($t->amount, 2) }}</td>
                    <td class="px-4 py-3 text-right text-amber-400">৳{{ number_format($t->commission_amount, 2) }}</td>
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $t->notes ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No transactions found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $transactions->withQueryString()->links() }}</div>
@endsection
