@extends('layouts.reseller')
@section('title', 'Access Points - Reseller Panel')

@section('content')
@php
    $total = $counts['up'] + $counts['down'];
    $uptime = $total > 0 ? round(($counts['up'] / $total) * 100) : 0;
@endphp

<x-page-header title="Access Points" subtitle="Device watcher — live status for every router / ONU / AP in your branch.">
    <x-slot:actions>
        <form method="POST" action="{{ route('reseller.access-points.ping-all') }}">
            @csrf
            <x-btn type="submit" variant="neutral" outline size="sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                Ping All
            </x-btn>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat title="Devices" :value="$total">
        <x-slot:desc>In your branch</x-slot:desc>
    </x-stat>
    <x-stat title="Up" :value="$counts['up']" variant="success">
        <x-slot:desc>Reachable now</x-slot:desc>
    </x-stat>
    <x-stat title="Down" :value="$counts['down']" :variant="$counts['down'] > 0 ? 'error' : null">
        <x-slot:desc>Needs attention</x-slot:desc>
    </x-stat>
    <x-stat title="Uptime" :value="$uptime.'%'" :variant="$uptime >= 90 ? 'success' : 'warning'">
        <x-slot:desc>Last known status</x-slot:desc>
    </x-stat>
</div>

<details class="mb-5 card border border-base-300 bg-base-100 shadow-sm">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4">
        <div>
            <h3 class="text-sm font-semibold">Add Access Point</h3>
            <p class="text-xs text-base-content/60">Watch a device by IP, with ONU and port-forward details.</p>
        </div>
        <span class="btn btn-sm btn-primary">Add Device</span>
    </summary>
    <form method="POST" action="{{ route('reseller.access-points.store') }}" class="space-y-3 border-t border-base-300 p-5">
        @csrf
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <x-field label="Device Name" required>
                <x-input name="name" value="{{ old('name') }}" required placeholder="e.g. Zone1-AP-01" />
            </x-field>
            <x-field label="IP Address" required>
                <x-input name="ip_address" value="{{ old('ip_address') }}" required placeholder="10.10.10.2" />
            </x-field>
            <x-field label="Owner" required>
                <x-select name="reseller_id" required>
                    @foreach($owners as $owner)
                        <option value="{{ $owner['id'] }}" @selected(old('reseller_id') == $owner['id'])>{{ $owner['name'] }} ({{ $owner['tier'] }})</option>
                    @endforeach
                </x-select>
            </x-field>
            <x-field label="Zone">
                <x-input name="zone" value="{{ old('zone') }}" placeholder="zone1" list="ap-zones" />
                <datalist id="ap-zones">
                    @foreach($accessPoints->pluck('zone')->filter()->unique() as $zone)<option value="{{ $zone }}"></option>@endforeach
                </datalist>
            </x-field>
            <x-field label="Server Name">
                <x-input name="server_name" value="{{ old('server_name') }}" placeholder="server1.tnrsoft.com" />
            </x-field>
            <x-field label="Router" hint="Optional — link to a managed router">
                <x-select name="router_id">
                    <option value="">None</option>
                    @foreach($routers as $router)
                        <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>
                    @endforeach
                </x-select>
            </x-field>
            <x-field label="MAC Address">
                <x-input name="mac_address" value="{{ old('mac_address') }}" placeholder="AA:BB:CC:DD:EE:FF" />
            </x-field>
            <x-field label="ONU MAC">
                <x-input name="onu_mac" value="{{ old('onu_mac') }}" placeholder="AA:BB:CC:DD:EE:FF" />
            </x-field>
            <x-field label="ONU Power (dBm)">
                <x-input name="onu_power" value="{{ old('onu_power') }}" placeholder="-21.5" />
            </x-field>
            <x-field label="Remote Host" hint="Default server1.tnrsoft.com">
                <x-input name="remote_host" value="{{ old('remote_host') }}" placeholder="server1.tnrsoft.com" />
            </x-field>
            <x-field label="Remote Port">
                <x-input name="remote_port" value="{{ old('remote_port', '80') }}" placeholder="80" />
            </x-field>
            <x-field label="Check Interval (min)">
                <x-input type="number" min="1" max="1440" name="check_interval_min" value="{{ old('check_interval_min', 10) }}" />
            </x-field>
            <x-field label="Notes" class="md:col-span-2">
                <x-input name="notes" value="{{ old('notes') }}" placeholder="Optional location / installer note" />
            </x-field>
            <div class="flex flex-col justify-end gap-2 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="port_forward" value="1" class="checkbox checkbox-sm checkbox-primary"> Port forwarding enabled
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="status" value="online" class="checkbox checkbox-sm checkbox-primary" checked> Mark as online
                </label>
            </div>
        </div>
        <div class="flex justify-end"><x-btn type="submit" size="sm">Save Device</x-btn></div>
    </form>
</details>

<form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row">
    <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, IP, MAC, ONU MAC, zone..." class="sm:flex-1" />
    <x-select name="status" class="sm:w-40">
        <option value="">All status</option>
        <option value="up" @selected(request('status') === 'up')>Up</option>
        <option value="down" @selected(request('status') === 'down')>Down</option>
    </x-select>
    <x-select name="limit" class="sm:w-32">
        @foreach([15, 25, 50, 100] as $option)
            <option value="{{ $option }}" @selected((int) request('limit', 25) === $option)>Show {{ $option }}</option>
        @endforeach
    </x-select>
    <x-btn type="submit" variant="neutral" outline>Filter</x-btn>
</form>

<x-table>
    <thead>
        <tr>
            <th>Device</th>
            <th>IP</th>
            <th>Owner / Zone</th>
            <th>ONU</th>
            <th>Forward</th>
            <th class="text-center">Status</th>
            <th>Last Check</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($accessPoints as $ap)
        <tr>
            <td>
                <div class="font-medium">{{ $ap->name }}</div>
                <div class="text-xs text-base-content/60">{{ $ap->server_name ?? $ap->router?->name ?? '—' }}</div>
            </td>
            <td class="text-xs font-mono">{{ $ap->ip_address }}</td>
            <td class="text-xs">
                <div>{{ $ap->reseller?->full_name ?? 'Unassigned' }}</div>
                <div class="text-base-content/50">{{ $ap->zone ?? $ap->location ?? '—' }}</div>
            </td>
            <td class="text-xs">
                <div class="font-mono">{{ $ap->onu_mac ?? '—' }}</div>
                @if($ap->onu_power)
                    <div class="{{ (float) $ap->onu_power < -27 ? 'text-error' : 'text-success' }}">{{ $ap->onu_power }} dBm</div>
                @endif
            </td>
            <td class="text-xs">
                @if($ap->port_forward)
                    <x-badge variant="info" soft size="sm">{{ $ap->remote_host }}:{{ $ap->remote_port }}</x-badge>
                @else
                    <span class="text-base-content/40">off</span>
                @endif
            </td>
            <td class="text-center">
                <x-badge :variant="$ap->isOnline() ? 'success' : 'error'" soft size="sm">{{ $ap->status_label }}</x-badge>
                @if($ap->last_status_change)
                    <div class="text-[11px] text-base-content/40">{{ $ap->last_status_change->diffForHumans() }}</div>
                @endif
            </td>
            <td class="text-xs text-base-content/60">
                {{ $ap->last_checked_at?->format('d M H:i') ?? 'never' }}
                <div class="text-[11px]">every {{ $ap->check_interval_min ?? 10 }} min</div>
            </td>
            <td class="text-center">
                <div class="flex items-center justify-center gap-1">
                    <form method="POST" action="{{ route('reseller.access-points.toggle', $ap->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-xs" title="Ping now">Ping</button>
                    </form>
                    <a href="#ap-{{ $ap->id }}" class="btn btn-ghost btn-xs">Edit</a>
                </div>
            </td>
        </tr>
        @empty
        <tr><td colspan="8"><x-empty title="No access points yet" hint="Add a device above to start watching it." /></td></tr>
        @endforelse
    </tbody>
</x-table>

@if($accessPoints->isNotEmpty())
<h2 class="mb-3 mt-6 text-lg font-semibold">Edit Devices</h2>
<div class="space-y-3">
    @foreach($accessPoints as $ap)
    <details id="ap-{{ $ap->id }}" class="card border border-base-300 bg-base-100 shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3">
            <span class="text-sm font-medium">{{ $ap->name }} <span class="text-xs font-normal text-base-content/50">· {{ $ap->ip_address }}</span></span>
            <x-badge :variant="$ap->isOnline() ? 'success' : 'error'" soft size="sm">{{ $ap->status_label }}</x-badge>
        </summary>
        <form method="POST" action="{{ route('reseller.access-points.update', $ap->id) }}" class="space-y-3 border-t border-base-300 p-5">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <x-field label="Device Name"><x-input name="name" value="{{ $ap->name }}" required /></x-field>
                <x-field label="IP Address"><x-input name="ip_address" value="{{ $ap->ip_address }}" required /></x-field>
                <x-field label="Owner">
                    <x-select name="reseller_id" required>
                        @foreach($owners as $owner)
                            <option value="{{ $owner['id'] }}" @selected((int) $ap->reseller_id === (int) $owner['id'])>{{ $owner['name'] }} ({{ $owner['tier'] }})</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="Zone"><x-input name="zone" value="{{ $ap->zone }}" /></x-field>
                <x-field label="Server Name"><x-input name="server_name" value="{{ $ap->server_name }}" /></x-field>
                <x-field label="Router">
                    <x-select name="router_id">
                        <option value="">None</option>
                        @foreach($routers as $router)
                            <option value="{{ $router->id }}" @selected((int) $ap->router_id === (int) $router->id)>{{ $router->name }}</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="MAC Address"><x-input name="mac_address" value="{{ $ap->mac_address }}" /></x-field>
                <x-field label="ONU MAC"><x-input name="onu_mac" value="{{ $ap->onu_mac }}" /></x-field>
                <x-field label="ONU Power (dBm)"><x-input name="onu_power" value="{{ $ap->onu_power }}" /></x-field>
                <x-field label="Remote Host"><x-input name="remote_host" value="{{ $ap->remote_host }}" /></x-field>
                <x-field label="Remote Port"><x-input name="remote_port" value="{{ $ap->remote_port }}" /></x-field>
                <x-field label="Check Interval (min)"><x-input type="number" min="1" max="1440" name="check_interval_min" value="{{ $ap->check_interval_min ?? 10 }}" /></x-field>
                <x-field label="Notes" class="md:col-span-2"><x-input name="notes" value="{{ $ap->notes }}" /></x-field>
                <div class="flex flex-col justify-end gap-2 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="port_forward" value="1" class="checkbox checkbox-sm checkbox-primary" @checked($ap->port_forward)> Port forwarding
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="status" value="online" class="checkbox checkbox-sm checkbox-primary" @checked($ap->isOnline())> Mark as online
                    </label>
                </div>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-[11px] text-base-content/50">Owner can be you or any sub-reseller in your branch.</span>
                <div class="flex gap-2">
                    <x-btn type="submit" size="sm">Update</x-btn>
                </div>
            </div>
        </form>
        <form method="POST" action="{{ route('reseller.access-points.destroy', $ap->id) }}" class="border-t border-base-300 px-5 py-3 text-right"
              onsubmit="return confirm('Delete {{ $ap->name }}? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-ghost btn-xs text-error">Delete device</button>
        </form>
    </details>
    @endforeach
</div>
@endif
@endsection
