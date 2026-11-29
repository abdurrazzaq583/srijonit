@extends('layouts.admin')

@section('title', 'Routers - Hotspot Manager')

@section('content')
<div x-data="routerIndex()" class="space-y-6">

    <x-page-header title="Routers" subtitle="Manage your MikroTik routers">
        <x-slot:actions>
            <x-btn href="{{ route('admin.routers.create') }}">Add Router</x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-card :pad="false">
        <x-table :wrap="false">
            <thead>
                <tr>
                    <th>Name</th>
                    @if ($mode === 'api')
                        <th>Location</th>
                    @endif
                    <th>IP Address</th>
                    @if ($mode === 'api')
                        <th>MikroTik Username</th>
                        <th>MikroTik Password</th>
                    @endif
                    <th>RADIUS Config</th>
                    <th class="text-center">Hotspot Servers</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($routers as $router)
                    <tr class="hover">
                        <td>
                            <div class="flex items-center gap-2">
                                <div>
                                    <p class="font-medium">{{ $router->name }}</p>
                                    <p>
                                        <x-badge variant="success" size="xs" x-show="statuses[{{ $router->id }}] === 'online'">Online</x-badge>
                                        <x-badge variant="error" size="xs" x-show="statuses[{{ $router->id }}] === 'offline'">Offline</x-badge>
                                        <x-badge variant="warning" size="xs" x-show="statuses[{{ $router->id }}] !== 'online' && statuses[{{ $router->id }}] !== 'offline'">Unknown</x-badge>
                                    </p>
                                </div>
                            </div>
                        </td>
                        @if ($mode === 'api')
                            <td class="text-base-content/70">{{ $router->location ?? 'N/A' }}</td>
                        @endif
                        <td>
                            <span class="font-mono text-xs">{{ $router->ip_address }}</span>
                            @if ($router->auth_mode === 'api')
                                <span class="font-mono text-xs text-base-content/50">:{{ $router->api_port ?? '8728' }}</span>
                            @endif
                        </td>
                        @if ($mode === 'api')
                            <td class="font-mono text-xs text-base-content/70">{{ $router->username }}</td>
                            <td class="font-mono text-xs text-base-content/70">{{ str_repeat('•', min(mb_strlen((string) $router->password), 8)) }}</td>
                        @endif
                        <td>
                            @if ($router->auth_mode === 'radius')
                                <span class="font-mono text-xs">{{ $router->ip_address }}</span>
                                <span class="block font-mono text-[10px] text-base-content/50">{{ $router->radius_server ?? 'no RADIUS host' }}:{{ $router->radius_port ?? 1812 }}/{{ $router->accounting_port ?? 1813 }}</span>
                            @else
                                <x-badge variant="info" size="xs" outline>API MODE</x-badge>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-4 w-4 text-base-content/50" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                                {{ $router->hotspot_servers_count }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-0.5">
                                <button type="button" @click="checkConnection({{ $router->id }})" :disabled="checkingId === {{ $router->id }}" title="Check Connection"
                                    class="btn btn-ghost btn-xs btn-square text-info">
                                    <svg class="h-4 w-4" :class="checkingId === {{ $router->id }} && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                                </button>
                                @if ($router->auth_mode === 'api')
                                    <a href="{{ route('admin.routers.configure', $router->id) }}" title="Configure" class="btn btn-ghost btn-xs btn-square text-secondary">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75"/></svg>
                                    </a>
                                @endif
                                <a href="{{ route('admin.routers.edit', $router->id) }}" title="Edit" class="btn btn-ghost btn-xs btn-square text-primary">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                </a>
                                @if ($router->auth_mode === 'api')
                                    <a href="{{ route('admin.routers.sync', $router->id) }}" title="Sync" class="btn btn-ghost btn-xs btn-square text-success">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                                    </a>
                                @endif
                                <form action="{{ route('admin.routers.kickAll', $router->id) }}" method="POST" title="Kick All" onsubmit="return confirm('Clear all active sessions, cookies and hotspot hosts? Registered users will be kept.')">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-xs btn-square text-warning">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    </button>
                                </form>
                                <form action="{{ route('admin.routers.destroy', $router->id) }}" method="POST" title="Delete" onsubmit="return confirm('Delete this router?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-xs btn-square text-error">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $mode === 'api' ? 8 : 5 }}" class="py-14 text-center">
                            <x-empty title="No routers">
                                <x-btn href="{{ route('admin.routers.create') }}" size="sm">Add Router</x-btn>
                            </x-empty>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    {{-- Result toast --}}
    <div x-show="toast.show" x-transition x-cloak
        class="fixed top-6 right-6 z-50 flex max-w-sm items-center gap-3 rounded-box border bg-base-100 px-5 py-3 text-sm font-medium shadow-xl"
        :class="toast.type === 'success' ? 'border-success/40 text-success' : 'border-error/40 text-error'">
        <svg x-show="toast.type === 'success'" class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <svg x-show="toast.type === 'error'" class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        <span x-text="toast.message"></span>
    </div>
</div>
@endsection

@push('scripts')
<script>
function routerIndex() {
    return {
        statuses: @json($routers->mapWithKeys(fn ($r) => [$r->id => $r->status])->all()),
        checkingId: null,
        toast: { show: false, type: 'success', message: '' },
        showToast(type, message) {
            this.toast = { show: true, type, message };
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast.show = false; }, 4000);
        },
        async checkConnection(id) {
            this.checkingId = id;
            try {
                const url = '{{ route('admin.routers.checkConnectionById', '__ID__') }}'.replace('__ID__', id);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({}),
                });
                const data = await res.json();
                this.statuses[id] = data.success ? 'online' : 'offline';
                this.showToast(data.success ? 'success' : 'error', data.message);
            } catch (e) {
                this.showToast('error', 'Connection check failed');
            }
            this.checkingId = null;
        },
    }
}
</script>
@endpush