@extends('layouts.reseller')
@section('title', 'Create Hotspot User - Reseller Panel')

@section('content')
@php
    $packageJson = $packages->mapWithKeys(fn ($p) => [(string) $p['id'] => $p])->toJson();
@endphp

<x-page-header title="Create Hotspot User" subtitle="Sell a package, generate the invoice and print the customer receipt.">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.hotspot-users.index') }}" variant="neutral" outline size="sm">All Users</x-btn>
    </x-slot:actions>
</x-page-header>

@if($latestReceipt)
<div class="mb-5 card border border-success/40 bg-success/5">
    <div class="card-body gap-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="card-title text-base text-success">User created successfully</h3>
                <p class="text-xs text-base-content/60">Give the printed receipt to the customer.</p>
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-success">Print Receipt</button>
                <a href="{{ route('reseller.hotspot-users.create') }}" class="btn btn-sm btn-ghost">New User</a>
            </div>
        </div>

        <div id="hotspot-receipt" class="mx-auto w-full max-w-sm rounded-box border border-base-300 bg-base-100 p-4 text-sm">
            <div class="border-b border-dashed border-base-300 pb-2 text-center">
                <p class="text-base font-bold">{{ $reseller->full_name }}</p>
                <p class="text-[11px] text-base-content/60">{{ $reseller->tierLabel() }} · Hotspot Internet</p>
                @if($reseller->phone)<p class="text-[11px] text-base-content/60">{{ $reseller->phone }}</p>@endif
            </div>
            <dl class="space-y-1 py-2 text-[12px]">
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Invoice</dt><dd class="font-mono">{{ $latestReceipt['invoice_no'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Date</dt><dd>{{ $latestReceipt['invoice_date'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">User</dt><dd class="font-semibold">{{ $latestReceipt['username'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Password</dt><dd class="font-semibold">{{ $latestReceipt['password'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Mobile</dt><dd>{{ $latestReceipt['phone'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Zone</dt><dd>{{ $latestReceipt['zone'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Package</dt><dd class="text-right">{{ $latestReceipt['package'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-base-content/60">Expiry</dt><dd>{{ $latestReceipt['expiry_date'] }}</dd></div>
                <div class="flex justify-between gap-2 border-t border-dashed border-base-300 pt-1 text-sm">
                    <dt class="font-semibold">Amount</dt><dd class="font-bold">৳{{ number_format($latestReceipt['bill'], 2) }}</dd>
                </div>
                <div class="flex justify-between gap-2 text-[11px] text-base-content/50">
                    <dt>Your cost</dt><dd>৳{{ number_format($latestReceipt['cost'], 2) }} · profit ৳{{ number_format($latestReceipt['profit'], 2) }}</dd>
                </div>
            </dl>
            <p class="border-t border-dashed border-base-300 pt-2 text-center text-[10px] text-base-content/50">
                Sold by {{ $latestReceipt['created_by'] }} · Thank you!
            </p>
        </div>
    </div>
</div>
@endif

<form method="POST" action="{{ route('reseller.hotspot-users.store') }}" class="grid grid-cols-1 gap-4 xl:grid-cols-3"
      x-data="{
          packages: {{ $packageJson }},
          packageId: '{{ old('selling_package_id', $packages->first()['id'] ?? '') }}',
          payment: '{{ old('payment_method', 'cash') }}',
          get current() { return this.packages[String(this.packageId)] || null; },
          get bill() { return this.current ? Number(this.current.regular_price) : 0; },
          get cost() { return this.current ? Number(this.current.buy_price) : 0; },
          get profit() { return this.bill - this.cost; },
          money(v) { return '৳' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
      }">
    @csrf

    <div class="space-y-4 xl:col-span-2">
        <x-card title="Package" subtitle="Tap a package to select it">
            @if($packages->isEmpty())
                <div class="alert alert-warning alert-soft text-sm">No packages assigned to your account. Ask your upline.</div>
            @else
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach($packages as $pkg)
                <label class="cursor-pointer">
                    <input type="radio" name="selling_package_id" value="{{ $pkg['id'] }}" class="peer sr-only"
                           x-model="packageId" @checked(old('selling_package_id', $packages->first()['id'] ?? null) == $pkg['id'])>
                    <div class="rounded-box border-2 border-base-300 p-3 transition peer-checked:border-primary peer-checked:bg-primary/5">
                        <p class="text-sm font-semibold">{{ $pkg['name'] }}</p>
                        <p class="text-[11px] text-base-content/60">{{ $pkg['duration'] }}</p>
                        <p class="mt-1 text-base font-bold">৳{{ number_format($pkg['regular_price'], 2) }}</p>
                        <p class="text-[11px] text-success">profit ৳{{ number_format($pkg['profit'], 2) }}</p>
                    </div>
                </label>
                @endforeach
            </div>
            @endif
            @error('selling_package_id')<p class="mt-2 text-xs text-error">{{ $message }}</p>@enderror
        </x-card>

        <x-card title="Account Details">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field label="Username" required hint="Auto-numbered as huserN — you can change it">
                    <x-input name="username" value="{{ old('username', $nextUsername) }}" required />
                </x-field>
                <x-field label="Password" required>
                    <x-input name="password" value="{{ old('password', \Illuminate\Support\Str::random(6)) }}" required minlength="4" />
                </x-field>
                <x-field label="Mobile Number" required>
                    <x-input name="phone" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX" />
                </x-field>
                <x-field label="Customer Name">
                    <x-input name="full_name" value="{{ old('full_name') }}" placeholder="Optional" />
                </x-field>
                <x-field label="Zone" required hint="From your Access Points">
                    <x-input name="zone" value="{{ old('zone', $zones->first()) }}" required list="zone-options" />
                    <datalist id="zone-options">
                        @foreach($zones as $zone)<option value="{{ $zone }}"></option>@endforeach
                    </datalist>
                </x-field>
                <x-field label="Router" hint="Optional — binds the user to MikroTik">
                    <x-select name="router_id">
                        <option value="">No router (manual)</option>
                        @foreach($routers as $router)
                            <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="Hotspot Server" hint="Leave empty to use the router default">
                    <x-input name="hotspot_server" value="{{ old('hotspot_server') }}" placeholder="e.g. hotspot1" />
                </x-field>
                <x-field label="Payment Method" required>
                    <x-select name="payment_method" x-model="payment">
                        <option value="cash" @selected(old('payment_method') === 'cash')>Cash (collected now)</option>
                        <option value="balance" @selected(old('payment_method') === 'balance')>Due (collect later)</option>
                    </x-select>
                </x-field>
            </div>
        </x-card>
    </div>

    <div class="space-y-4">
        <x-card title="Billing Summary">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-base-content/60">Package</dt><dd x-text="current ? current.name : '—'"></dd></div>
                <div class="flex justify-between"><dt class="text-base-content/60">Duration</dt><dd x-text="current ? current.duration : '—'"></dd></div>
                <div class="flex justify-between"><dt class="text-base-content/60">Customer pays</dt><dd class="font-semibold" x-text="money(bill)"></dd></div>
                <div class="flex justify-between"><dt class="text-base-content/60">Your cost</dt><dd class="text-error" x-text="money(cost)"></dd></div>
                <div class="flex justify-between border-t border-base-300 pt-2"><dt class="font-semibold">Your profit</dt><dd class="font-bold text-success" x-text="money(profit)"></dd></div>
            </dl>

            <div class="mt-3 rounded-box bg-base-200 p-3 text-xs">
                <div class="flex justify-between"><span class="text-base-content/60">Current balance</span><span class="font-semibold">৳{{ number_format((float) $reseller->balance, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-base-content/60">After this sale</span><span class="font-semibold">৳{{ number_format((float) $reseller->balance, 2) }} <template x-if="cost > 0"><span x-text="'− ' + money(cost)"></span></template></span></div>
            </div>

            <x-slot:actions>
                <x-badge variant="primary" soft size="sm">{{ $reseller->tierLabel() }}</x-badge>
            </x-slot:actions>

            <div class="mt-4">
                <x-btn type="submit" block :disabled="$packages->isEmpty()">Create User &amp; Print Receipt</x-btn>
            </div>
            <p class="mt-2 text-[11px] text-base-content/50">
                The buy cost is deducted from your balance immediately and the invoice is saved against this hotspot user.
            </p>
        </x-card>
    </div>
</form>
@endsection

@push('styles')
<style>
    @media print {
        body * { visibility: hidden; }
        #hotspot-receipt, #hotspot-receipt * { visibility: visible; }
        #hotspot-receipt { position: absolute; left: 0; top: 0; width: 80mm; border: 0; }
    }
</style>
@endpush
