@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Payments</h1>
            <p class="text-gray-400 mt-1">Transaction history and manual recharges</p>
        </div>
        <button onclick="document.getElementById('rechargeModal').classList.remove('hidden')" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
            Manual Recharge
        </button>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-pink-500/10">
                    <svg class="h-5 w-5 text-pink-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">bKash</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['bkash'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-500/10">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Rocket</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['rocket'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-500/10">
                    <svg class="h-5 w-5 text-orange-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Nagad</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['nagad'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-cyan-500/10">
                    <svg class="h-5 w-5 text-cyan-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">DGE Pay</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['dgepay'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10">
                    <svg class="h-5 w-5 text-blue-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">EPS</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['eps'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-500/10">
                    <svg class="h-5 w-5 text-rose-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">PayStation</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['paystation'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-500/10">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">SSLCommerz</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['sslcommerz'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-cyan-500/10">
                    <svg class="h-5 w-5 text-cyan-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">aamarPay</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['aamarpay'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10">
                    <svg class="h-5 w-5 text-blue-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">ShurjoPay</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['shurjopay'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-500/10">
                    <svg class="h-5 w-5 text-purple-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">PortWallet</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['portwallet'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-yellow-500/10">
                    <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Moneybag</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['moneybag'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5 sm:col-span-2 lg:col-span-2">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10">
                    <svg class="h-5 w-5 text-blue-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-400">Manual</p>
                    <p class="text-lg font-bold text-white">৳{{ number_format($methodTotals['manual'] ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
        <form action="{{ route('admin.payments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Method</label>
                <select name="method" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">All Methods</option>
                    <option value="bkash" {{ request('method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                    <option value="rocket" {{ request('method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                    <option value="nagad" {{ request('method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                    <option value="dgepay" {{ request('method') === 'dgepay' ? 'selected' : '' }}>DGE Pay</option>
                    <option value="eps" {{ request('method') === 'eps' ? 'selected' : '' }}>EPS</option>
                    <option value="paystation" {{ request('method') === 'paystation' ? 'selected' : '' }}>PayStation</option>
                    <option value="sslcommerz" {{ request('method') === 'sslcommerz' ? 'selected' : '' }}>SSLCommerz</option>
                    <option value="aamarpay" {{ request('method') === 'aamarpay' ? 'selected' : '' }}>aamarPay</option>
                    <option value="shurjopay" {{ request('method') === 'shurjopay' ? 'selected' : '' }}>ShurjoPay</option>
                    <option value="portwallet" {{ request('method') === 'portwallet' ? 'selected' : '' }}>PortWallet</option>
                    <option value="moneybag" {{ request('method') === 'moneybag' ? 'selected' : '' }}>Moneybag</option>
                    <option value="manual" {{ request('method') === 'manual' ? 'selected' : '' }}>Manual</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors">Filter</button>
            </div>
        </form>
    </div>

    <div class="bg-gray-800 rounded-xl border border-gray-700">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700">
                <thead>
                    <tr class="bg-gray-800">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Transaction ID</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Method</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700">
                    @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-750 transition-colors">
                            <td class="px-4 py-3">
                                <code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $transaction->transaction_id }}</code>
                            </td>
                            <td class="px-4 py-3 text-sm text-white">{{ $transaction->client->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-md bg-blue-500/10 px-2 py-1 text-xs font-medium text-blue-400 ring-1 ring-inset ring-blue-500/20">{{ ucfirst($transaction->type) }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ ucfirst($transaction->method) }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-white">৳{{ number_format($transaction->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                @if($transaction->status === 'completed')
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-1 text-xs font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Completed</span>
                                @elseif($transaction->status === 'pending')
                                    <span class="inline-flex items-center rounded-md bg-yellow-500/10 px-2 py-1 text-xs font-medium text-yellow-400 ring-1 ring-inset ring-yellow-500/20">Pending</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">Failed</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $transaction->created_at->format('d M Y, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>
                                <h3 class="mt-2 text-sm font-semibold text-white">No transactions</h3>
                                <p class="mt-1 text-sm text-gray-400">No transactions found matching your filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($transactions, 'links'))
            <div class="border-t border-gray-700 px-4 py-3">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<div id="rechargeModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        <div class="fixed inset-0 bg-gray-900/80 backdrop-blur-sm transition-opacity" onclick="document.getElementById('rechargeModal').classList.add('hidden')"></div>
        <div class="relative transform overflow-hidden rounded-xl bg-gray-800 border border-gray-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <form action="{{ route('admin.payments.recharge') }}" method="POST">
                @csrf
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-white mb-4">Manual Recharge</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Client</label>
                            <input type="text" name="client_search" id="clientSearch" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="Search by name, email, or phone..." autocomplete="off">
                            <input type="hidden" name="client_id" id="clientId">
                            <div id="clientResults" class="hidden mt-1 rounded-lg border border-gray-600 bg-gray-700 max-h-40 overflow-y-auto"></div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Amount (৳)</label>
                                <input type="number" name="amount" step="0.01" min="0" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Method</label>
                                <select name="method" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                                    <option value="manual">Manual</option>
                                    <option value="bkash">bKash</option>
                                    <option value="rocket">Rocket</option>
                                    <option value="nagad">Nagad</option>
                                    <option value="dgepay">DGE Pay</option>
                                    <option value="eps">EPS</option>
                                    <option value="paystation">PayStation</option>
                                    <option value="sslcommerz">SSLCommerz</option>
                                    <option value="aamarpay">aamarPay</option>
                                    <option value="shurjopay">ShurjoPay</option>
                                    <option value="portwallet">PortWallet</option>
                                    <option value="moneybag">Moneybag</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Reference</label>
                            <input type="text" name="reference" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="Optional reference or transaction ID">
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-700">
                    <button type="button" onclick="document.getElementById('rechargeModal').classList.add('hidden')" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors">Cancel</button>
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500 transition-colors">Recharge</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('clientSearch');
    const resultsDiv = document.getElementById('clientResults');
    const clientIdInput = document.getElementById('clientId');
    let searchTimeout;

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        if (q.length < 2) {
            resultsDiv.classList.add('hidden');
            return;
        }
        searchTimeout = setTimeout(() => {
            fetch('{{ url("admin/clients") }}?search=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    if (data.data && data.data.length) {
                        resultsDiv.innerHTML = data.data.map(c =>
                            '<div class="px-3 py-2 cursor-pointer hover:bg-gray-600 text-sm text-white" onclick="selectClient(' + c.id + ', \'' + c.name.replace(/'/g, "\\'") + '\')">' + c.name + ' &mdash; ' + (c.email || c.phone || '') + '</div>'
                        ).join('');
                        resultsDiv.classList.remove('hidden');
                    } else {
                        resultsDiv.innerHTML = '<div class="px-3 py-2 text-sm text-gray-400">No clients found</div>';
                        resultsDiv.classList.remove('hidden');
                    }
                })
                .catch(() => resultsDiv.classList.add('hidden'));
        }, 300);
    });

    function selectClient(id, name) {
        clientIdInput.value = id;
        searchInput.value = name;
        resultsDiv.classList.add('hidden');
    }

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.classList.add('hidden');
        }
    });
</script>
@endsection
