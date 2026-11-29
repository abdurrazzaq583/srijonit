@extends('layouts.superadmin')

@section('title', 'Invoices')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <span>Invoices</span>
@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white">Invoices</h1>
        <p class="text-sm text-gray-400 mt-1">All tenant billing invoices across the platform</p>
    </div>

    {{-- Totals --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Pending</p>
            <p class="text-2xl font-bold text-amber-400 mt-1">{{ number_format($totals['pending'], 2) }}</p>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Collected</p>
            <p class="text-2xl font-bold text-emerald-400 mt-1">{{ number_format($totals['paid'], 2) }}</p>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Billed</p>
            <p class="text-2xl font-bold text-white mt-1">{{ number_format($totals['total'], 2) }}</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('sa.invoices.index') }}" class="flex flex-col sm:flex-row gap-3 mb-6">
        <div class="flex-1">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search invoice number..."
                class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
        </div>
        <select name="status" class="px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
            <option value="">All statuses</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="paid" @selected(request('status') === 'paid')>Paid</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
        </select>
        <button type="submit" class="px-4 py-2.5 bg-gray-800 hover:bg-gray-700 text-white text-sm font-medium rounded-xl transition-colors">Filter</button>
    </form>

    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">Invoice No</th>
                        <th class="px-5 py-3 font-semibold">ISP</th>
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
                                <p class="text-white">#{{ $invoice->admin->isp_id ?? '?' }}</p>
                                <p class="text-xs text-gray-500">{{ $invoice->admin->full_name ?? 'Unknown' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-gray-300">{{ \Carbon\Carbon::parse($invoice->period_start)->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-500">to {{ \Carbon\Carbon::parse($invoice->period_end)->format('M d, Y') }}</p>
                            </td>
                            <td class="px-5 py-4 text-gray-300 font-medium">{{ number_format($invoice->amount, 2) }}</td>
                            <td class="px-5 py-4"><span class="text-gray-400">{{ $invoice->method ? strtoupper($invoice->method) : '—' }}</span></td>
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
                                @endif
                                @if ($invoice->admin)
                                    <a href="{{ route('sa.admins.invoices', $invoice->admin->id) }}" class="text-indigo-400 hover:text-indigo-300 text-xs font-medium">View</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">No invoices found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-gray-800">
            {{ $invoices->links() }}
        </div>
    </div>
@endsection
