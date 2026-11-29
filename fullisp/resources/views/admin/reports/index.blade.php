@extends('layouts.admin')

@section('title', 'Report - Hotspot Manager')

@section('content')
<div class="space-y-6" x-data="reports()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Report</h1>
            <p class="text-gray-400 text-sm mt-1">Detailed bills, recharges and sells</p>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.reports.index') }}" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500 transition-colors">Apply</button>
            </div>
            <div class="flex items-end">
                @if (request('date_from') || request('date_to'))
                    <a href="{{ route('admin.reports.index') }}" class="w-full rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors text-center">Reset</a>
                @endif
            </div>
        </div>
    </form>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Bills</p>
            <p class="text-2xl font-bold text-red-400">৳{{ number_format($billsTotal, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ number_format($bills->total()) }} entries</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Recharges</p>
            <p class="text-2xl font-bold text-emerald-400">৳{{ number_format($rechargesTotal, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ number_format($recharges->total()) }} entries</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Sells</p>
            <p class="text-2xl font-bold text-blue-400">৳{{ number_format($sellsTotal, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ number_format($sells->total()) }} entries</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Net (Income − Bills)</p>
            @php
                $net = $sellsTotal + $rechargesTotal - $billsTotal;
            @endphp
            <p class="text-2xl font-bold {{ $net >= 0 ? 'text-emerald-400' : 'text-red-400' }}">৳{{ number_format($net, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">Sells + Recharges − Bills</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="tab = 'bills'"
            :class="tab === 'bills' ? 'bg-blue-600 text-white border-blue-500' : 'text-gray-400 hover:text-white hover:bg-gray-700/50 border-gray-700'"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 17H7A5 5 0 0 1 7 7h2"/><path d="M15 7h2a5 5 0 0 1 0 10h-2"/><line x1="8" x2="16" y1="12" y2="12"/></svg>
            Bills
            <span class="text-xs" x-text="'(' + {{ $bills->total() }} + ')'"></span>
        </button>
        <button type="button" @click="tab = 'recharges'"
            :class="tab === 'recharges' ? 'bg-blue-600 text-white border-blue-500' : 'text-gray-400 hover:text-white hover:bg-gray-700/50 border-gray-700'"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            Recharges
            <span class="text-xs" x-text="'(' + {{ $recharges->total() }} + ')'"></span>
        </button>
        <button type="button" @click="tab = 'sells'"
            :class="tab === 'sells' ? 'bg-blue-600 text-white border-blue-500' : 'text-gray-400 hover:text-white hover:bg-gray-700/50 border-gray-700'"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
            Sells
            <span class="text-xs" x-text="'(' + {{ $sells->total() }} + ')'"></span>
        </button>
    </div>

    {{-- Bills Table --}}
    <div x-show="tab === 'bills'" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Bills</h2>
            <span class="text-xs text-gray-500">Total: ৳{{ number_format($billsTotal, 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Remark</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Added By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($bills as $bill)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $bill->expense_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">{{ $bill->category->name ?? 'Uncategorized' }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $bill->remark ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-red-400 text-right">৳{{ number_format($bill->amount, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $bill->creator->full_name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">No bills found{{ request('date_from') || request('date_to') ? ' in the selected period' : ' yet' }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">
            {{ $bills->links() }}
        </div>
    </div>

    {{-- Recharges Table --}}
    <div x-show="tab === 'recharges'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Recharges</h2>
            <span class="text-xs text-gray-500">Total: ৳{{ number_format($rechargesTotal, 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Transaction</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Method</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($recharges as $t)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $t->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3">
                                <code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $t->transaction_id }}</code>
                            </td>
                            <td class="px-4 py-3 text-sm text-white">{{ $t->client ? ($t->client->full_name ?: $t->client->username) : 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $t->method ? ucfirst($t->method) : '—' }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-emerald-400 text-right">৳{{ number_format($t->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                @if ($t->status === 'completed')
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-1 text-xs font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Completed</span>
                                @elseif ($t->status === 'pending')
                                    <span class="inline-flex items-center rounded-md bg-yellow-500/10 px-2 py-1 text-xs font-medium text-yellow-400 ring-1 ring-inset ring-yellow-500/20">Pending</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">{{ ucfirst($t->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No recharges found{{ request('date_from') || request('date_to') ? ' in the selected period' : ' yet' }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">
            {{ $recharges->links() }}
        </div>
    </div>

    {{-- Sells Table --}}
    <div x-show="tab === 'sells'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Sells</h2>
            <span class="text-xs text-gray-500">Total: ৳{{ number_format($sellsTotal, 2) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Transaction</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Package</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($sells as $t)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $t->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3">
                                <code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $t->transaction_id }}</code>
                            </td>
                            <td class="px-4 py-3 text-sm text-white">{{ $t->client ? ($t->client->full_name ?: $t->client->username) : 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $t->package->name ?? ($t->sellingPackage->name ?? '—') }}</td>
                            <td class="px-4 py-3">
                                @if ($t->type === 'package_purchase')
                                    <span class="inline-flex items-center rounded-md bg-blue-500/10 px-2 py-1 text-xs font-medium text-blue-400 ring-1 ring-inset ring-blue-500/20">Package</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-1 text-xs font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Self-Reg</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-blue-400 text-right">৳{{ number_format($t->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No sells found{{ request('date_from') || request('date_to') ? ' in the selected period' : ' yet' }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">
            {{ $sells->links() }}
        </div>
    </div>
</div>

<script>
function reports() {
    return {
        tab: 'bills',
    }
}
</script>
@endsection
