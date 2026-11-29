@extends('layouts.reseller')
@section('title', 'Hotspot Users - Reseller Panel')

@section('content')
@php
    $profit = $totals['bill'] - $totals['cost'];
@endphp

<x-page-header title="Hotspot Users" subtitle="Every user sold from your branch with bill, buy cost and profit.">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.hotspot-users.export', request()->query()) }}" variant="neutral" outline size="sm">Export CSV</x-btn>
        <x-btn href="{{ route('reseller.hotspot-users.create') }}" size="sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Create User
        </x-btn>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat title="Total Users" :value="$totals['count']" variant="info">
        <x-slot:desc>All time, whole branch</x-slot:desc>
    </x-stat>
    <x-stat title="Total Bill" :value="'৳'.number_format($totals['bill'], 2)">
        <x-slot:desc>Collected from customers</x-slot:desc>
    </x-stat>
    <x-stat title="Buy Cost" :value="'৳'.number_format($totals['cost'], 2)" variant="error">
        <x-slot:desc>Deducted from your balance</x-slot:desc>
    </x-stat>
    <x-stat title="Profit" :value="'৳'.number_format($profit, 2)" variant="success">
        <x-slot:desc>Bill − buy cost</x-slot:desc>
    </x-stat>
</div>

<form method="GET" class="mb-4 space-y-2">
    <div class="flex flex-col gap-2 sm:flex-row">
        <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Search username, name, phone, client ID..." class="sm:flex-1" />
        <x-select name="zone" class="sm:w-40">
            <option value="">All zones</option>
            @foreach($zones as $zone)
                <option value="{{ $zone }}" @selected(request('zone') === $zone)>{{ $zone }}</option>
            @endforeach
        </x-select>
        <x-select name="package" class="sm:w-52">
            <option value="">All packages</option>
            @foreach($packages as $pkg)
                <option value="{{ $pkg['id'] }}" @selected((string) request('package') === (string) $pkg['id'])>{{ $pkg['name'] }}</option>
            @endforeach
        </x-select>
        <x-select name="status" class="sm:w-36">
            <option value="">All status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="expired" @selected(request('status') === 'expired')>Expired</option>
        </x-select>
    </div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
        <label class="text-xs text-base-content/60">From</label>
        <x-input type="date" name="date_from" value="{{ request('date_from') }}" class="sm:w-44" size="sm" />
        <label class="text-xs text-base-content/60">To</label>
        <x-input type="date" name="date_to" value="{{ request('date_to') }}" class="sm:w-44" size="sm" />
        <x-btn type="submit" variant="neutral" outline size="sm">Filter</x-btn>
        @if(request()->hasAny(['search', 'zone', 'package', 'status', 'date_from', 'date_to']))
            <a href="{{ route('reseller.hotspot-users.index') }}" class="btn btn-ghost btn-sm">Reset</a>
        @endif
    </div>
</form>

<x-table>
    <thead>
        <tr>
            <th>Invoice</th>
            <th>Hotspot User</th>
            <th>Zone</th>
            <th>Mobile</th>
            <th>Package</th>
            <th>Expiry</th>
            <th class="text-right">Bill</th>
            <th class="text-right">Cost</th>
            <th class="text-right">Profit</th>
            <th class="text-center">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($clients as $client)
        @php $invoice = $invoices[$client->id] ?? null; @endphp
        <tr>
            <td class="text-xs">
                <div class="font-mono">{{ $invoice?->invoice_no ?? '—' }}</div>
                <div class="text-base-content/50">{{ $client->created_at?->format('d M Y') }}</div>
            </td>
            <td>
                <div class="font-medium">{{ $client->username }}</div>
                <div class="text-xs text-base-content/60">{{ $client->full_name }}</div>
                @if($client->reseller && (int) $client->reseller_id !== (int) $reseller->id)
                    <div class="text-[11px] text-base-content/40">by {{ $client->reseller->full_name }}</div>
                @endif
            </td>
            <td class="text-xs">{{ $client->zone ?? '—' }}</td>
            <td class="text-xs">{{ $client->phone ?? '—' }}</td>
            <td class="text-xs">{{ $client->sellingPackage?->name ?? $client->package?->name ?? '—' }}</td>
            <td class="text-xs">
                {{ $client->expire_at?->format('d M Y') ?? '—' }}
                @if($client->expire_at)
                    <div class="text-[11px] {{ $client->expire_at->isPast() ? 'text-error' : 'text-base-content/50' }}">
                        {{ $client->expire_at->isPast() ? 'expired' : $client->expire_at->diffForHumans() }}
                    </div>
                @endif
            </td>
            <td class="text-right font-medium">৳{{ number_format((float) ($invoice?->amount ?? 0), 2) }}</td>
            <td class="text-right text-base-content/60">৳{{ number_format((float) ($invoice?->cost_amount ?? 0), 2) }}</td>
            <td class="text-right font-medium text-success">৳{{ number_format((float) ($invoice?->profit ?? 0), 2) }}</td>
            <td class="text-center">
                <x-badge :variant="$client->isActive() ? 'success' : 'neutral'" soft size="sm">
                    {{ $client->isActive() ? 'Active' : 'Inactive' }}
                </x-badge>
            </td>
        </tr>
        @empty
        <tr><td colspan="10"><x-empty title="No hotspot users found" hint="Create your first user to see it here." /></td></tr>
        @endforelse
    </tbody>
</x-table>

<div class="mt-4">{{ $clients->links() }}</div>
@endsection
