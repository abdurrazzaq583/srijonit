@extends('layouts.reseller')
@section('title', 'Manage Users - Reseller Panel')

@section('content')
@php
    $totalUsers = $accounts->sum('users_sold');
    $totalBill = $accounts->sum('sales_bill');
    $totalCost = $accounts->sum('buy_cost');
    $totalProfit = $totalBill - $totalCost;
@endphp

<x-page-header title="Manage Users" subtitle="Your 3-tier hierarchy — reseller, sub-resellers and their package pricing">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.hierarchy.export') }}" variant="neutral" outline size="sm">Export CSV</x-btn>
        <x-btn href="{{ route('reseller.recharges.index') }}" variant="neutral" outline size="sm">
            Approvals
            @if($pendingApprovals > 0)
                <span class="badge badge-warning badge-xs">{{ $pendingApprovals }}</span>
            @endif
        </x-btn>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat title="Accounts" :value="$subResellerCount + 1">
        <x-slot:desc>{{ $subResellerCount }} direct sub-reseller(s)</x-slot:desc>
    </x-stat>
    <x-stat title="Users Sold" :value="$totalUsers" variant="info">
        <x-slot:desc>Across your whole branch</x-slot:desc>
    </x-stat>
    <x-stat title="Total Bill" :value="'৳'.number_format($totalBill, 2)">
        <x-slot:desc>Customer collection</x-slot:desc>
    </x-stat>
    <x-stat title="Net Profit" :value="'৳'.number_format($totalProfit, 2)" variant="success">
        <x-slot:desc>Bill − buy cost</x-slot:desc>
    </x-stat>
</div>

<details class="mb-5 card border border-base-300 bg-base-100 shadow-sm">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4">
        <div>
            <h3 class="text-sm font-semibold">Create Sub-Reseller</h3>
            <p class="text-xs text-base-content/60">New account is created directly under you with its own package pricing.</p>
        </div>
        <span class="btn btn-sm btn-primary">Add Sub-Reseller</span>
    </summary>
    <form method="POST" action="{{ route('reseller.hierarchy.store') }}" class="space-y-4 border-t border-base-300 p-5">
        @csrf
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <x-field label="Full Name" required>
                <x-input name="full_name" value="{{ old('full_name') }}" required placeholder="e.g. Rahim Uddin" />
            </x-field>
            <x-field label="Username" required hint="Used for login (letters, numbers, - or _)">
                <x-input name="username" value="{{ old('username') }}" required placeholder="e.g. rahim_net" />
            </x-field>
            <x-field label="Password" required>
                <x-input type="text" name="password" value="{{ old('password') }}" required minlength="6" placeholder="Minimum 6 characters" />
            </x-field>
            <x-field label="Phone">
                <x-input name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" />
            </x-field>
            <x-field label="Email" hint="Optional — auto-generated if left empty">
                <x-input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" />
            </x-field>
            <x-field label="Opening Balance (৳)" hint="Credited from your own balance">
                <x-input type="number" step="0.01" min="0" name="balance" value="{{ old('balance', 0) }}" />
            </x-field>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="status" value="1" class="checkbox checkbox-sm checkbox-primary" checked>
            Active account (can log in and sell)
        </label>

        @if($packages->isEmpty())
            <div class="alert alert-warning alert-soft text-sm">No selling packages are assigned to your account yet. Ask your upline to assign packages first.</div>
        @else
            <div class="overflow-x-auto rounded-box border border-base-300">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Package</th>
                            <th class="text-right">Your Cost</th>
                            <th class="text-center">Assign</th>
                            <th class="text-right">Regular Price (৳)</th>
                            <th class="text-right">Buy Price (৳)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($packages as $pkg)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $pkg['name'] }}</div>
                                <div class="text-xs text-base-content/60">{{ $pkg['duration'] }}</div>
                                <input type="hidden" name="packages[{{ $pkg['id'] }}][id]" value="{{ $pkg['id'] }}">
                            </td>
                            <td class="text-right text-base-content/60">৳{{ number_format($pkg['buy_price'], 2) }}</td>
                            <td class="text-center">
                                <input type="checkbox" name="packages[{{ $pkg['id'] }}][active]" value="1" class="checkbox checkbox-sm checkbox-primary" checked>
                            </td>
                            <td><x-input type="number" step="0.01" min="0" size="sm" name="packages[{{ $pkg['id'] }}][regular_price]" value="{{ $pkg['price'] }}" /></td>
                            <td><x-input type="number" step="0.01" min="0" size="sm" name="packages[{{ $pkg['id'] }}][buy_price]" value="{{ $pkg['buy_price'] }}" /></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-base-content/60">Buy price cannot be lower than your own cost. Regular price cannot be lower than the buy price.</p>
        @endif

        <div class="flex justify-end gap-2">
            <x-btn type="submit">Create Sub-Reseller</x-btn>
        </div>
    </form>
</details>

<form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row">
    <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, username, phone..." class="sm:flex-1" />
    <x-select name="tier" class="sm:w-44">
        <option value="all">All tiers</option>
        <option value="self" @selected(request('tier') === 'self')>Only me</option>
        <option value="sub" @selected(request('tier') === 'sub')>Sub-resellers</option>
    </x-select>
    <x-select name="status" class="sm:w-40">
        <option value="all">All status</option>
        <option value="active" @selected(request('status') === 'active')>Active</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Locked</option>
    </x-select>
    <x-btn type="submit" variant="neutral" outline>Filter</x-btn>
</form>

<x-table>
    <thead>
        <tr>
            <th>Account</th>
            <th>Tier</th>
            <th>Contact</th>
            <th class="text-right">Balance</th>
            <th class="text-right">Users</th>
            <th class="text-right">Bill</th>
            <th class="text-right">Cost</th>
            <th class="text-right">Profit</th>
            <th class="text-center">Status</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($accounts as $account)
        <tr>
            <td>
                <div class="font-medium">{{ $account->full_name }}</div>
                <div class="text-xs text-base-content/60">{{ $account->username }} · #{{ $account->id }}</div>
            </td>
            <td>
                <x-badge :variant="$account->isSubReseller() ? 'neutral' : 'primary'" soft size="sm">{{ $account->tierLabel() }}</x-badge>
            </td>
            <td class="text-xs">
                <div>{{ $account->phone ?? '—' }}</div>
                <div class="text-base-content/50">{{ $account->email }}</div>
            </td>
            <td class="text-right font-medium">৳{{ number_format((float) $account->balance, 2) }}</td>
            <td class="text-right">{{ $account->users_sold }}</td>
            <td class="text-right">৳{{ number_format($account->sales_bill, 2) }}</td>
            <td class="text-right text-base-content/60">৳{{ number_format($account->buy_cost, 2) }}</td>
            <td class="text-right font-medium {{ $account->net_profit >= 0 ? 'text-success' : 'text-error' }}">৳{{ number_format($account->net_profit, 2) }}</td>
            <td class="text-center">
                <x-badge :variant="$account->status ? 'success' : 'error'" soft size="sm">{{ $account->status ? 'Active' : 'Locked' }}</x-badge>
            </td>
            <td class="text-center">
                @if($account->can_control)
                    <div class="flex items-center justify-center gap-1">
                        <a href="#account-{{ $account->id }}" class="btn btn-ghost btn-xs" title="Manage pricing">Manage</a>
                        <form method="POST" action="{{ route('reseller.hierarchy.toggle', $account->id) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-xs" title="Toggle status">{{ $account->status ? 'Lock' : 'Unlock' }}</button>
                        </form>
                    </div>
                @elseif((int) $account->id === (int) $reseller->id)
                    <x-badge variant="primary" soft size="sm">You</x-badge>
                @else
                    <span class="text-xs text-base-content/40">View only</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="10"><x-empty title="No accounts found" hint="Create a sub-reseller to start building your hierarchy." /></td></tr>
        @endforelse
    </tbody>
</x-table>

@php $controllables = $accounts->where('can_control', true); @endphp

@if($controllables->isNotEmpty())
<div class="mt-6">
    <h2 class="mb-3 text-lg font-semibold">Manage Sub-Resellers</h2>
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @foreach($controllables as $account)
        <x-card id="account-{{ $account->id }}" :title="$account->full_name" :subtitle="'Balance ৳'.number_format((float) $account->balance, 2).' · '.$account->tierLabel()">
            <x-slot:actions>
                <x-badge :variant="$account->status ? 'success' : 'error'" soft size="sm">{{ $account->status ? 'Active' : 'Locked' }}</x-badge>
            </x-slot:actions>

            <form method="POST" action="{{ route('reseller.hierarchy.update', $account->id) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-field label="Full Name">
                        <x-input name="full_name" value="{{ $account->full_name }}" required />
                    </x-field>
                    <x-field label="Phone">
                        <x-input name="phone" value="{{ $account->phone }}" />
                    </x-field>
                    <x-field label="Email">
                        <x-input type="email" name="email" value="{{ $account->email }}" />
                    </x-field>
                    <x-field label="New Password" hint="Leave blank to keep current password">
                        <x-input type="text" name="password" placeholder="••••••" />
                    </x-field>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="status" value="1" class="checkbox checkbox-sm checkbox-primary" @checked($account->status)>
                    Account active
                </label>

                @if($packages->isNotEmpty())
                <div class="overflow-x-auto rounded-box border border-base-300">
                    <table class="table table-xs">
                        <thead>
                            <tr>
                                <th>Package</th>
                                <th class="text-center">On</th>
                                <th class="text-right">Regular</th>
                                <th class="text-right">Buy</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($packages as $pkg)
                            @php $current = $account->pricing[$pkg['id']] ?? null; @endphp
                            <tr>
                                <td>
                                    <span class="font-medium">{{ $pkg['name'] }}</span>
                                    <span class="block text-[11px] text-base-content/50">cost ৳{{ number_format($pkg['buy_price'], 2) }}</span>
                                    <input type="hidden" name="packages[{{ $pkg['id'] }}][id]" value="{{ $pkg['id'] }}">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" name="packages[{{ $pkg['id'] }}][active]" value="1" class="checkbox checkbox-xs checkbox-primary" @checked($current && $current['is_active'])>
                                </td>
                                <td><x-input type="number" step="0.01" min="0" size="xs" name="packages[{{ $pkg['id'] }}][regular_price]" value="{{ $current['regular_price'] ?? $pkg['price'] }}" /></td>
                                <td><x-input type="number" step="0.01" min="0" size="xs" name="packages[{{ $pkg['id'] }}][buy_price]" value="{{ $current['buy_price'] ?? $pkg['buy_price'] }}" /></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                <div class="flex justify-end">
                    <x-btn type="submit" size="sm">Save Account & Pricing</x-btn>
                </div>
            </form>

            <div class="mt-4 rounded-box border border-base-300 bg-base-200/40 p-3">
                <form method="POST" action="{{ route('reseller.hierarchy.transfer', $account->id) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    @csrf
                    <x-field label="Transfer Balance (৳)" class="sm:flex-1">
                        <x-input type="number" step="0.01" min="1" name="amount" placeholder="0.00" required />
                    </x-field>
                    <x-field label="Note" class="sm:flex-1">
                        <x-input name="note" placeholder="Optional note" />
                    </x-field>
                    <x-btn type="submit" variant="neutral" outline size="sm">Send</x-btn>
                </form>
            </div>
        </x-card>
        @endforeach
    </div>
</div>
@endif
@endsection
