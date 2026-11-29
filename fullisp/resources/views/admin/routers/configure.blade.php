@extends('layouts.admin')

@section('title', 'Configure ' . $router->name . ' - Hotspot Manager')

@section('content')
<div class="space-y-6">

    <x-page-header title="Configure Router" :subtitle="$router->name . ' · ' . $router->ip_address . ' · ' . strtoupper($router->auth_mode) . ' Mode'">
        @if ($router->auth_mode === 'api')
            <x-slot:actions>
                <x-btn href="{{ route('admin.routers.sync', $router->id) }}" variant="neutral">Full Sync Hub</x-btn>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($router->auth_mode !== 'api')
        <x-alert type="warning">
            <svg class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
            <span class="font-semibold">This router uses RADIUS mode. Hotspot server syncing is only available for API mode routers.</span>
        </x-alert>
    @elseif ($error)
        <x-alert type="error">
            <svg class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            <div>
                <p class="text-sm font-semibold">Cannot connect to router</p>
                <p class="mt-1 text-xs text-error/80">{{ $error }}</p>
                <p class="mt-2 text-xs text-base-content/60">Live servers cannot be listed. Synced servers are still shown below.</p>
            </div>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card title="Synced Hotspot Servers" subtitle="Hotspot servers stored in this system for this router." :pad="false">
            @if ($syncedServers->isEmpty())
                <div class="p-6 text-center text-sm text-base-content/50">No hotspot servers synced yet.</div>
            @else
                <div class="divide-y divide-base-200">
                    @foreach ($syncedServers as $server)
                        <div class="flex items-center gap-4 px-6 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">{{ $server->name }}</p>
                                <p class="font-mono text-xs text-base-content/50">
                                    {{ $server->address ?? 'address: n/a' }} &middot; {{ $server->interface ?? 'interface: n/a' }}
                                    @if ($server->profile) &middot; {{ $server->profile }} @endif
                                </p>
                            </div>
                            @if ($server->status)
                                <x-badge variant="success" size="xs">Active</x-badge>
                            @else
                                <x-badge variant="error" size="xs">Disabled</x-badge>
                            @endif
                            <form method="POST" action="{{ route('admin.routers.servers.destroy', [$router->id, $server->id]) }}"
                                class="inline-flex items-center gap-2"
                                onsubmit="return confirm('Delete this synced server from the system?' + (this.querySelector('[name=delete_server_from_mikrotik]').checked ? '\\n\\nThis will ALSO remove the Hotspot server (and its profile) from MikroTik.' : ''));">
                                @csrf
                                @method('DELETE')
                                <label class="inline-flex cursor-pointer select-none items-center gap-1 text-[11px] text-base-content/60" title="Also remove from MikroTik">
                                    <input type="checkbox" name="delete_server_from_mikrotik" value="1" class="checkbox checkbox-xs">
                                    MikroTik
                                </label>
                                <button type="submit" class="btn btn-ghost btn-xs btn-square text-error" title="Delete">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card title="Servers on MikroTik" subtitle="Select servers from the router to sync into the system." :pad="false">
            @if ($router->auth_mode !== 'api')
                <div class="p-6 text-center text-sm text-base-content/50">Not available for RADIUS mode routers.</div>
            @elseif (! $connected)
                <div class="p-6 text-center text-sm text-base-content/50">Router is offline. Connect the router to list its hotspot servers.</div>
            @elseif (empty($liveServers))
                <div class="p-6 text-center text-sm text-base-content/50">No hotspot servers found on this router.</div>
            @else
                <form method="POST" action="{{ route('admin.routers.sync.servers', $router->id) }}">
                    @csrf
                    <div class="max-h-96 divide-y divide-base-200 overflow-y-auto">
                        @foreach ($liveServers as $server)
                            @php $name = $server['name'] ?? ''; @endphp
                            <label class="flex cursor-pointer items-center gap-4 px-6 py-3 hover:bg-base-200/50">
                                <input type="checkbox" name="servers[]" value="{{ $name }}" class="checkbox checkbox-sm"
                                    @if (in_array($name, $existingServers)) checked @endif>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ $name ?: '(unnamed)' }}</p>
                                    <p class="font-mono text-xs text-base-content/50">
                                        {{ $server['address'] ?? 'address: n/a' }} &middot; {{ $server['interface'] ?? 'interface: n/a' }}
                                        @if ($server['profile'] ?? null) &middot; {{ $server['profile'] }} @endif
                                    </p>
                                </div>
                                @if (in_array($name, $existingServers))
                                    <x-badge variant="success" size="xs">Synced</x-badge>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <div class="border-t border-base-300 p-6">
                        <x-btn type="submit" variant="primary">Sync Selected Servers</x-btn>
                    </div>
                </form>
            @endif
        </x-card>
    </div>
</div>
@endsection