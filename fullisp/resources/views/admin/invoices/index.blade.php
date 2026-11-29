@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Invoices</h1>
            <p class="text-gray-400 mt-1">Auto monthly invoices & reminders for Fix (recurring) clients</p>
        </div>
        <form action="{{ route('admin.invoices.run') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                Run Billing Now
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <p class="text-xs text-gray-400">Draft (pre-bill)</p>
            <p class="text-xl font-bold text-white mt-1">৳{{ number_format($totals['draft'], 2) }}</p>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <p class="text-xs text-gray-400">Unpaid (due)</p>
            <p class="text-xl font-bold text-amber-400 mt-1">৳{{ number_format($totals['unpaid'], 2) }}</p>
        </div>
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
            <p class="text-xs text-gray-400">Paid</p>
            <p class="text-xl font-bold text-green-400 mt-1">৳{{ number_format($totals['paid'], 2) }}</p>
        </div>
    </div>

    <div class="bg-gray-800 rounded-xl border border-gray-700 p-4">
        <form action="{{ route('admin.invoices.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice no, client, phone" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Package</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Period</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Due</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Paid</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Reminder</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700">
                    @forelse($invoices as $invoice)
                        <tr class="hover:bg-gray-750 transition-colors">
                            <td class="px-4 py-3"><code class="text-xs font-mono text-gray-300 bg-gray-700 px-2 py-0.5 rounded">{{ $invoice->invoice_no }}</code></td>
                            <td class="px-4 py-3">
                                <p class="text-sm text-white">{{ $invoice->client->full_name ?? $invoice->client->username ?? 'N/A' }}</p>
                                <p class="text-xs text-gray-400">{{ $invoice->client->phone ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $invoice->sellingPackage->name ?? $invoice->package->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-400">
                                {{ $invoice->period_start?->format('d M Y') }} &rarr; {{ $invoice->period_end?->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $invoice->due_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-white">৳{{ number_format($invoice->amount, 2) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-300">৳{{ number_format($invoice->paid_amount, 2) }}</td>
                            <td class="px-4 py-3">
                                @if($invoice->status === 'paid')
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-1 text-xs font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Paid</span>
                                @elseif($invoice->status === 'unpaid')
                                    <span class="inline-flex items-center rounded-md bg-amber-500/10 px-2 py-1 text-xs font-medium text-amber-400 ring-1 ring-inset ring-amber-500/20">Unpaid</span>
                                @elseif($invoice->status === 'draft')
                                    <span class="inline-flex items-center rounded-md bg-blue-500/10 px-2 py-1 text-xs font-medium text-blue-400 ring-1 ring-inset ring-blue-500/20">Draft</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-gray-500/10 px-2 py-1 text-xs font-medium text-gray-400 ring-1 ring-inset ring-gray-500/20">Cancelled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-400">
                                @if($invoice->reminders_sent > 0)
                                    Sent {{ $invoice->reminders_sent }}x<br>{{ $invoice->last_reminder_at?->format('d M H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center">
                                <h3 class="text-sm font-semibold text-white">No invoices yet</h3>
                                <p class="mt-1 text-sm text-gray-400">Invoices appear here once Fix clients enter their 3-day billing window. You can also click "Run Billing Now".</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($invoices, 'links'))
            <div class="border-t border-gray-700 px-4 py-3">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
