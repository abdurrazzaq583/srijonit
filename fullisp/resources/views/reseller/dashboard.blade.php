@extends('layouts.reseller')
@section('title', 'Dashboard - Reseller Panel')

@section('content')
@php
    $profit = $salesTotal - $costTotal;
    $margin = $salesTotal > 0 ? ($profit / $salesTotal) * 100 : 0;
    $apPercent = $apTotal > 0 ? round(($apOnline / $apTotal) * 100) : 0;
    $branchCount = count($rows);
@endphp

<x-page-header title="Dashboard" subtitle="{{ $reseller->full_name }} · {{ $reseller->tierLabel() }}">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.hotspot-users.create') }}" size="sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            New Hotspot User
        </x-btn>
        <x-btn href="{{ route('reseller.recharges.index') }}" variant="neutral" outline size="sm">Recharge</x-btn>
    </x-slot:actions>
</x-page-header>

@if($pendingToApprove > 0 || $pendingMyRequests > 0)
<div class="mb-5 grid grid-cols-1 gap-3 md:grid-cols-2">
    @if($pendingToApprove > 0)
    <div class="alert alert-warning alert-soft flex items-center gap-3">
        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
        <span class="text-sm">{{ $pendingToApprove }} recharge request waiting for your approval.</span>
        <a href="{{ route('reseller.recharges.index', ['status' => 'pending']) }}" class="btn btn-xs btn-warning ml-auto">Review</a>
    </div>
    @endif
    @if($pendingMyRequests > 0)
    <div class="alert alert-info alert-soft flex items-center gap-3">
        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 2"/></svg>
        <span class="text-sm">{{ $pendingMyRequests }} of your recharge requests are still pending.</span>
        <a href="{{ route('reseller.recharges.index') }}" class="btn btn-xs btn-info ml-auto">Track</a>
    </div>
    @endif
</div>
@endif

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
    <x-stat title="Balance" :value="'৳'.number_format($totalBalance, 2)" variant="success">
        <x-slot:desc>Credit limit ৳{{ number_format((float) $reseller->credit_limit, 2) }}</x-slot:desc>
    </x-stat>
    <x-stat title="Total Sales" :value="'৳'.number_format($salesTotal, 2)">
        <x-slot:desc>{{ $usersSold }} hotspot users sold</x-slot:desc>
    </x-stat>
    <x-stat title="Buy Cost" :value="'৳'.number_format($costTotal, 2)" variant="error">
        <x-slot:desc>Paid to upline / admin</x-slot:desc>
    </x-stat>
    <x-stat title="Net Profit" :value="'৳'.number_format($profit, 2)" variant="success">
        <x-slot:desc>{{ number_format($margin, 1) }}% margin</x-slot:desc>
    </x-stat>
    <x-stat title="Clients" :value="$totalClients" variant="info">
        <x-slot:desc>{{ $activeClients }} active now</x-slot:desc>
    </x-stat>
    <x-stat title="Access Points" :value="$apOnline.' / '.$apTotal" :variant="$apTotal > 0 && $apOnline === $apTotal ? 'success' : 'warning'">
        <x-slot:desc>{{ $apPercent }}% up · {{ $branchCount }} account(s)</x-slot:desc>
    </x-stat>
</div>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <x-card title="My Branch Performance" subtitle="Sales, cost and profit per account (you + sub-resellers)" class="xl:col-span-2" flush>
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
                    @forelse($rows as $row)
                    <tr class="{{ (int) $row->id === (int) $reseller->id ? 'bg-base-200/60' : '' }}">
                        <td>
                            <div class="font-medium">{{ $row->full_name }}</div>
                            <div class="text-xs text-base-content/60">{{ $row->username }}</div>
                        </td>
                        <td><x-badge :variant="$row->isSubReseller() ? 'neutral' : 'primary'" soft size="sm">{{ $row->tier_label }}</x-badge></td>
                        <td class="text-right">{{ $row->users_sold }}</td>
                        <td class="text-right">৳{{ number_format($row->sales_bill, 2) }}</td>
                        <td class="text-right text-base-content/60">৳{{ number_format($row->buy_cost, 2) }}</td>
                        <td class="text-right font-medium {{ $row->net_profit >= 0 ? 'text-success' : 'text-error' }}">৳{{ number_format($row->net_profit, 2) }}</td>
                        <td class="text-right">৳{{ number_format((float) $row->balance, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7"><x-empty title="No accounts in your branch yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <x-card title="Recent Sales" subtitle="Latest hotspot user invoices" flush>
        <div class="divide-y divide-base-300">
            @forelse($recentInvoices as $invoice)
            <div class="flex items-start justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ $invoice->client?->username ?? '—' }}</p>
                    <p class="truncate text-xs text-base-content/60">
                        {{ $invoice->sellingPackage?->name ?? 'Package removed' }}
                        @if($invoice->client?->zone) · {{ $invoice->client->zone }} @endif
                    </p>
                    <p class="text-[11px] text-base-content/40">{{ $invoice->created_at?->format('d M Y, H:i') }}</p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="text-sm font-semibold">৳{{ number_format((float) $invoice->amount, 2) }}</p>
                    <x-badge :variant="$invoice->status === 'paid' ? 'success' : 'warning'" soft size="sm">{{ ucfirst($invoice->status) }}</x-badge>
                </div>
            </div>
            @empty
            <div class="px-5 py-8"><x-empty title="No sales yet" hint="Create your first hotspot user to get started." /></div>
            @endforelse
        </div>
        <div class="border-t border-base-300 px-5 py-3 text-center">
            <a href="{{ route('reseller.invoices.report') }}" class="link link-hover text-xs">View full invoice report →</a>
        </div>
    </x-card>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <x-card title="Recent Clients" flush>
        <div class="divide-y divide-base-300">
            @forelse($recentClients as $client)
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ $client->username }}</p>
                    <p class="truncate text-xs text-base-content/60">{{ $client->package?->name ?? $client->sellingPackage?->name ?? 'No package' }}</p>
                </div>
                <x-badge :variant="$client->isActive() ? 'success' : 'neutral'" soft size="sm">{{ $client->isActive() ? 'Active' : 'Inactive' }}</x-badge>
            </div>
            @empty
            <div class="px-5 py-8"><x-empty title="No clients yet" /></div>
            @endforelse
        </div>
    </x-card>

    <x-card title="Recent Balance Transactions" flush>
        <div class="divide-y divide-base-300">
            @forelse($recentTransactions as $t)
            <div class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm">{{ $t->notes ?? $t->reference }}</p>
                    <p class="text-[11px] text-base-content/40">{{ $t->created_at?->format('d M Y, H:i') }} · {{ $t->method ?? $t->type }}</p>
                </div>
                <span class="shrink-0 text-sm font-semibold {{ $t->type === 'credit' ? 'text-success' : 'text-error' }}">
                    {{ $t->type === 'credit' ? '+' : '−' }}৳{{ number_format((float) $t->amount, 2) }}
                </span>
            </div>
            @empty
            <div class="px-5 py-8"><x-empty title="No transactions yet" /></div>
            @endforelse
        </div>
    </x-card>
</div>
@endsection
