@extends('layouts.reseller')
@section('title', 'Invoice Report - Reseller Panel')

@section('content')
<x-page-header title="Invoice & Income Report" subtitle="Filter invoices, compare bill vs buy cost and print or export the report.">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.invoices.export', request()->query()) }}" variant="neutral" outline size="sm">Export CSV</x-btn>
        <x-btn type="button" size="sm" onclick="window.print()">Print</x-btn>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat title="Invoices" :value="$totals['count']" variant="info">
        <x-slot:desc>Matching your filters</x-slot:desc>
    </x-stat>
    <x-stat title="Total Bill" :value="'৳'.number_format($totals['bill'], 2)">
        <x-slot:desc>Customer collection</x-slot:desc>
    </x-stat>
    <x-stat title="Buy Cost" :value="'৳'.number_format($totals['cost'], 2)" variant="error">
        <x-slot:desc>Your purchase cost</x-slot:desc>
    </x-stat>
    <x-stat title="Net Profit" :value="'৳'.number_format($totals['profit'], 2)" variant="success">
        <x-slot:desc>Bill − cost</x-slot:desc>
    </x-stat>
</div>

<form method="GET" class="mb-5 card border border-base-300 bg-base-100 p-4 shadow-sm">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-field label="Tier">
            <x-select name="tier">
                <option value="all" @selected($filters['tier'] === 'all')>My whole branch</option>
                <option value="self" @selected($filters['tier'] === 'self')>Only my sales</option>
                <option value="sub" @selected($filters['tier'] === 'sub')>Sub-resellers only</option>
            </x-select>
        </x-field>
        <x-field label="Account">
            <x-select name="account">
                <option value="">All accounts</option>
                @foreach($summary as $row)
                    <option value="{{ $row['id'] }}" @selected((string) $filters['account'] === (string) $row['id'])>{{ $row['name'] }} ({{ $row['tier'] }})</option>
                @endforeach
            </x-select>
        </x-field>
        <x-field label="Package">
            <x-select name="package">
                <option value="">All packages</option>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected((string) $filters['package'] === (string) $pkg->id)>{{ $pkg->name }}</option>
                @endforeach
            </x-select>
        </x-field>
        <x-field label="Payment Method">
            <x-select name="method">
                <option value="all" @selected($filters['method'] === 'all')>All methods</option>
                <option value="cash" @selected($filters['method'] === 'cash')>Cash</option>
                <option value="balance" @selected($filters['method'] === 'balance')>Due (unpaid)</option>
                <option value="bkash" @selected($filters['method'] === 'bkash')>bKash</option>
            </x-select>
        </x-field>
        <x-field label="Zone">
            <x-select name="zone">
                <option value="all" @selected($filters['zone'] === 'all')>All zones</option>
                @foreach($zones as $zone)
                    <option value="{{ $zone }}" @selected($filters['zone'] === $zone)>{{ $zone }}</option>
                @endforeach
            </x-select>
        </x-field>
        <x-field label="From">
            <x-input type="date" name="from" value="{{ $filters['from'] }}" />
        </x-field>
        <x-field label="To">
            <x-input type="date" name="to" value="{{ $filters['to'] }}" />
        </x-field>
        <x-field label="Keyword">
            <x-input type="text" name="keyword" value="{{ $filters['keyword'] }}" placeholder="Invoice no, username, phone" />
        </x-field>
    </div>
    <div class="mt-3 flex justify-end gap-2">
        <a href="{{ route('reseller.invoices.report') }}" class="btn btn-ghost btn-sm">Reset</a>
        <x-btn type="submit" size="sm">Apply Filters</x-btn>
    </div>
</form>

<x-card title="Profit By Account" subtitle="For the filtered date range" flush>
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Tier</th>
                    <th class="text-right">Users</th>
                    <th class="text-right">Bill</th>
                    <th class="text-right">Cost</th>
                    <th class="text-right">Profit</th>
                    <th class="text-right">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary as $row)
                <tr class="{{ (int) $row['id'] === (int) $reseller->id ? 'bg-base-200/60' : '' }}">
                    <td class="font-medium">{{ $row['name'] }}</td>
                    <td><x-badge :variant="$row['tier'] === 'Reseller' ? 'primary' : 'neutral'" soft size="sm">{{ $row['tier'] }}</x-badge></td>
                    <td class="text-right">{{ $row['users'] }}</td>
                    <td class="text-right">৳{{ number_format($row['bill'], 2) }}</td>
                    <td class="text-right text-base-content/60">৳{{ number_format($row['cost'], 2) }}</td>
                    <td class="text-right font-medium {{ $row['profit'] >= 0 ? 'text-success' : 'text-error' }}">৳{{ number_format($row['profit'], 2) }}</td>
                    <td class="text-right">৳{{ number_format($row['balance'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-semibold">
                    <td colspan="2">Total</td>
                    <td class="text-right">{{ $totals['count'] }}</td>
                    <td class="text-right">৳{{ number_format($totals['bill'], 2) }}</td>
                    <td class="text-right">৳{{ number_format($totals['cost'], 2) }}</td>
                    <td class="text-right text-success">৳{{ number_format($totals['profit'], 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</x-card>

<x-table class="mt-4" id="invoice-print-area">
    <thead>
        <tr>
            <th>Invoice</th>
            <th>Date</th>
            <th>Expiry</th>
            <th>Hotspot User</th>
            <th>Zone</th>
            <th>Package</th>
            <th>Sold By</th>
            <th class="text-right">Bill</th>
            <th class="text-right">Cost</th>
            <th class="text-right">Profit</th>
            <th class="text-center">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($invoices as $invoice)
        <tr>
            <td class="text-xs font-mono">{{ $invoice->invoice_no }}</td>
            <td class="text-xs">{{ $invoice->created_at?->format('d M Y') }}</td>
            <td class="text-xs">{{ $invoice->period_end?->format('d M Y') ?? '—' }}</td>
            <td>
                <div class="font-medium">{{ $invoice->client?->username ?? '—' }}</div>
                <div class="text-xs text-base-content/60">{{ $invoice->client?->phone }}</div>
            </td>
            <td class="text-xs">{{ $invoice->client?->zone ?? '—' }}</td>
            <td class="text-xs">{{ $invoice->sellingPackage?->name ?? '—' }}</td>
            <td class="text-xs">{{ $invoice->client?->reseller?->full_name ?? '—' }}</td>
            <td class="text-right font-medium">৳{{ number_format((float) $invoice->amount, 2) }}</td>
            <td class="text-right text-base-content/60">৳{{ number_format((float) $invoice->cost_amount, 2) }}</td>
            <td class="text-right font-medium text-success">৳{{ number_format($invoice->profit, 2) }}</td>
            <td class="text-center">
                <x-badge :variant="$invoice->status === 'paid' ? 'success' : ($invoice->status === 'cancelled' ? 'neutral' : 'warning')" soft size="sm">
                    {{ ucfirst($invoice->status) }}
                </x-badge>
            </td>
        </tr>
        @empty
        <tr><td colspan="11"><x-empty title="No invoices matched" hint="Try widening the date range or clearing filters." /></td></tr>
        @endforelse
    </tbody>
</x-table>
@endsection

@push('styles')
<style>
    @media print {
        .app-sidebar, .app-topbar, footer, form, .btn { display: none !important; }
        .app-content { padding: 0 !important; }
        body { background: #fff; }
    }
</style>
@endpush
