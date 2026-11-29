@extends('layouts.admin')

@section('title', 'Subscription - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Subscription &amp; Billing</h1>
        <p class="text-gray-400 mt-1">Pay your monthly subscription or recharge your advance balance</p>
    </div>

    {{-- Locked notice --}}
    @if ($state['locked'])
        <div class="p-5 bg-red-500/10 border border-red-500/30 rounded-xl">
            <div class="flex items-center gap-3 mb-2">
                <svg class="w-6 h-6 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <h2 class="text-lg font-semibold text-red-400">Your panel is locked</h2>
            </div>
            <p class="text-sm text-red-300">Your subscription period has expired. Pay the current invoice to regain access to the panel.</p>
        </div>
    @elseif ($state['notice'])
        <div class="p-5 bg-amber-500/10 border border-amber-500/30 rounded-xl">
            <div class="flex items-center gap-3 mb-2">
                <svg class="w-6 h-6 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <h2 class="text-lg font-semibold text-amber-400">Subscription expiring soon</h2>
            </div>
            <p class="text-sm text-amber-300">Your current period ends on <span class="font-semibold">{{ \Carbon\Carbon::parse($state['next_period_end'])->format('M d, Y') }}</span>. Please pay before then to avoid losing access.</p>
        </div>
    @endif

    {{-- Billing state cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Current Invoice</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $state['invoice'] ? number_format($state['invoice']->amount, 2) : '—' }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $state['invoice'] ? $state['invoice']->invoice_no : 'No invoice yet' }}</p>
        </div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Period Ends</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $state['next_period_end'] ? \Carbon\Carbon::parse($state['next_period_end'])->format('M d, Y') : '—' }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $state['days_to_expiry'] !== null ? $state['days_to_expiry'] . ' days remaining' : '' }}</p>
        </div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Advance Balance</p>
            <p class="text-2xl font-bold text-emerald-400 mt-1">{{ number_format($admin->advance_balance, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">Auto-settles invoices</p>
        </div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Client Limit</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $admin->clientsCount() }} / {{ $admin->user_limit }}</p>
            <p class="text-xs text-gray-500 mt-1">Registered clients</p>
        </div>
    </div>

    {{-- Payment actions --}}
    @if ($state['invoice'] && $state['invoice']->status !== 'paid')
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-6">
            <h2 class="text-lg font-semibold text-white mb-1">Pay Current Invoice</h2>
            <p class="text-sm text-gray-400 mb-4">Invoice <span class="font-mono text-gray-300">{{ $state['invoice']->invoice_no }}</span> &middot; {{ number_format($state['invoice']->amount, 2) }}</p>

            @if ($gateways->isEmpty())
                <p class="text-sm text-amber-400">No payment gateway is configured yet. Please contact your provider to arrange payment.</p>
            @else
                <form method="POST" action="{{ route('admin.subscription.pay') }}" class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                    @csrf
                    <div class="flex flex-wrap gap-2 flex-1">
                        @foreach ($gateways as $gw)
                            <label class="flex items-center gap-2 px-4 py-2.5 bg-gray-900/60 border border-gray-700 rounded-xl cursor-pointer hover:border-gray-500 transition-colors has-[:checked]:border-emerald-500">
                                <input type="radio" name="gateway" value="{{ $gw }}" class="accent-emerald-500" {{ $loop->first ? 'checked' : '' }}>
                                <span class="text-sm font-medium text-white uppercase">{{ $gw }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-sm font-semibold rounded-xl transition-all">
                        Pay Now
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- Recharge --}}
    <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-6">
        <h2 class="text-lg font-semibold text-white mb-1">Recharge Advance Balance</h2>
        <p class="text-sm text-gray-400 mb-4">Recharge your balance and future invoices will be settled automatically.</p>

        @if ($gateways->isEmpty())
            <p class="text-sm text-amber-400">No payment gateway is configured yet. Please contact your provider.</p>
        @else
            <form method="POST" action="{{ route('admin.subscription.recharge') }}" class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                @csrf
                <input type="number" name="amount" min="1" step="0.01" placeholder="Amount" required
                    class="w-full sm:w-48 px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">
                <div class="flex flex-wrap gap-2 flex-1">
                    @foreach ($gateways as $gw)
                        <label class="flex items-center gap-2 px-4 py-2.5 bg-gray-900/60 border border-gray-700 rounded-xl cursor-pointer hover:border-gray-500 transition-colors has-[:checked]:border-emerald-500">
                            <input type="radio" name="gateway" value="{{ $gw }}" class="accent-emerald-500" {{ $loop->first ? 'checked' : '' }}>
                            <span class="text-sm font-medium text-white uppercase">{{ $gw }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-500 hover:to-blue-500 text-white text-sm font-semibold rounded-xl transition-all">
                    Recharge
                </button>
            </form>
        @endif
    </div>

    {{-- Invoice history --}}
    <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl">
        <div class="px-6 py-4 border-b border-gray-700/50">
            <h2 class="text-lg font-semibold text-white">Invoice History</h2>
        </div>
        <div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-700/50">
                        <th class="px-6 py-3 font-semibold">Invoice No</th>
                        <th class="px-6 py-3 font-semibold">Period</th>
                        <th class="px-6 py-3 font-semibold">Amount</th>
                        <th class="px-6 py-3 font-semibold">Method</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="px-6 py-4 font-mono text-xs text-gray-300">{{ $invoice->invoice_no }}</td>
                            <td class="px-6 py-4 text-gray-300">{{ \Carbon\Carbon::parse($invoice->period_start)->format('M d, Y') }} &rarr; {{ \Carbon\Carbon::parse($invoice->period_end)->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-gray-300 font-medium">{{ number_format($invoice->amount, 2) }}</td>
                            <td class="px-6 py-4 text-gray-400">{{ $invoice->method ? strtoupper($invoice->method) : '—' }}</td>
                            <td class="px-6 py-4">
                                @if ($invoice->status === 'paid')
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">Paid</span>
                                @elseif ($invoice->status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-500/10 text-gray-400 border border-gray-500/30">Cancelled</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/30">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500">No invoices yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Balance history --}}
    <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl">
        <div class="px-6 py-4 border-b border-gray-700/50">
            <h2 class="text-lg font-semibold text-white">Balance History</h2>
        </div>
        <div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-700/50">
                        <th class="px-6 py-3 font-semibold">Date</th>
                        <th class="px-6 py-3 font-semibold">Type</th>
                        <th class="px-6 py-3 font-semibold">Amount</th>
                        <th class="px-6 py-3 font-semibold">Balance</th>
                        <th class="px-6 py-3 font-semibold">Reference</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($balances as $balance)
                        <tr>
                            <td class="px-6 py-4 text-gray-300">{{ $balance->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4"><span class="{{ $balance->type === 'credit' ? 'text-emerald-400' : 'text-red-400' }} font-medium">{{ ucfirst($balance->type) }}</span></td>
                            <td class="px-6 py-4 text-gray-300">{{ $balance->type === 'credit' ? '+' : '-' }}{{ number_format($balance->amount, 2) }}</td>
                            <td class="px-6 py-4 text-gray-300">{{ number_format($balance->balance_after, 2) }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-400">{{ $balance->reference }}</td>
                            <td class="px-6 py-4"><span class="text-xs {{ $balance->status === 'completed' ? 'text-emerald-400' : ($balance->status === 'failed' ? 'text-red-400' : 'text-amber-400') }}">{{ ucfirst($balance->status) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">No balance transactions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
