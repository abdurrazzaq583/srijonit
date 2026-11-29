@extends('layouts.superadmin')

@section('title', 'ISP #' . $admin->isp_id . ' Invoices')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <a href="{{ route('sa.admins.index') }}" class="hover:text-white">ISP Admins</a>
    <span class="text-gray-600">/</span>
    <span>#{{ $admin->isp_id }} Invoices</span>
@endsection

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">ISP #{{ $admin->isp_id }} &mdash; {{ $admin->full_name }}</h1>
            <p class="text-sm text-gray-400 mt-1">
                {{ $admin->phone ?? '' }}{{ $admin->phone && $admin->address ? ' &middot; ' : '' }}{{ $admin->address ?? '' }}
                &middot; Advance balance: <span class="text-emerald-400 font-medium">{{ number_format($admin->advance_balance, 2) }}</span>
            </p>
        </div>
        <a href="{{ route('sa.admins.edit', $admin->id) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold rounded-xl transition-colors">
            Edit Account
        </a>
    </div>

    {{-- Invoices --}}
    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden mb-6">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-800">
            <h2 class="text-lg font-semibold text-white">Invoices</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">Invoice No</th>
                        <th class="px-5 py-3 font-semibold">Period</th>
                        <th class="px-5 py-3 font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Method</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-gray-800/40 transition-colors">
                            <td class="px-5 py-4 font-mono text-xs text-gray-300">{{ $invoice->invoice_no }}</td>
                            <td class="px-5 py-4">
                                <p class="text-gray-300">{{ \Carbon\Carbon::parse($invoice->period_start)->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-500">to {{ \Carbon\Carbon::parse($invoice->period_end)->format('M d, Y') }}</p>
                            </td>
                            <td class="px-5 py-4 text-gray-300 font-medium">{{ number_format($invoice->amount, 2) }}</td>
                            <td class="px-5 py-4">
                                <span class="text-gray-400">{{ $invoice->method ? strtoupper($invoice->method) : '—' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($invoice->status === 'paid')
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">Paid</span>
                                @elseif ($invoice->status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-500/10 text-gray-400 border border-gray-500/30">Cancelled</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/30">Pending</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-3">
                                @if ($invoice->status === 'pending')
                                    <form method="POST" action="{{ route('sa.invoices.markPaid', $invoice->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-emerald-400 hover:text-emerald-300 text-xs font-medium">Mark Paid</button>
                                    </form>
                                    <form method="POST" action="{{ route('sa.invoices.cancel', $invoice->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-xs font-medium">Cancel</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('sa.invoices.extend', $invoice->id) }}" class="inline">
                                    @csrf
                                    <input type="number" name="days" min="1" max="365" value="30" class="w-16 px-2 py-1 bg-gray-950 border border-gray-700 rounded-lg text-xs text-white" title="Extend by days">
                                    <button type="submit" class="text-indigo-400 hover:text-indigo-300 text-xs font-medium">Extend</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">No invoices yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Balance history --}}
    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-800">
            <h2 class="text-lg font-semibold text-white">Advance Balance History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">Date</th>
                        <th class="px-5 py-3 font-semibold">Type</th>
                        <th class="px-5 py-3 font-semibold">Amount</th>
                        <th class="px-5 py-3 font-semibold">Balance</th>
                        <th class="px-5 py-3 font-semibold">Reference</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    @forelse ($balances as $balance)
                        <tr class="hover:bg-gray-800/40 transition-colors">
                            <td class="px-5 py-3 text-gray-300">{{ $balance->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <span class="{{ $balance->type === 'credit' ? 'text-emerald-400' : 'text-red-400' }} font-medium">{{ ucfirst($balance->type) }}</span>
                            </td>
                            <td class="px-5 py-3 text-gray-300">{{ $balance->type === 'credit' ? '+' : '-' }}{{ number_format($balance->amount, 2) }}</td>
                            <td class="px-5 py-3 text-gray-300">{{ number_format($balance->balance_after, 2) }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-gray-400">{{ $balance->reference }}</td>
                            <td class="px-5 py-3">
                                <span class="text-xs {{ $balance->status === 'completed' ? 'text-emerald-400' : ($balance->status === 'failed' ? 'text-red-400' : 'text-amber-400') }}">{{ ucfirst($balance->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">No balance transactions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
