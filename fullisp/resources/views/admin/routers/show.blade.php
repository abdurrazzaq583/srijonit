@extends('layouts.admin')

@section('title', $router->name . ' - Hotspot Manager')

@section('content')
<div x-data="routerShow()" x-init="init()" class="space-y-6">

    {{-- Toast --}}
    <div x-show="toast.show" x-transition x-cloak
        class="fixed top-6 right-6 z-50 flex max-w-sm items-center gap-3 rounded-box border bg-base-100 px-5 py-3 text-sm font-medium shadow-xl"
        :class="toast.type === 'success' ? 'border-success/40 text-success' : 'border-error/40 text-error'">
        <svg x-show="toast.type === 'success'" class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <svg x-show="toast.type === 'error'" class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        <span x-text="toast.message"></span>
    </div>

    <x-page-header :title="$router->name" :subtitle="$router->ip_address . ' · ' . strtoupper($router->auth_mode) . ' Mode'">
        <x-slot:actions>
            <x-btn href="{{ route('admin.routers.edit', $router->id) }}" variant="neutral">Edit</x-btn>
            @if ($router->auth_mode === 'api')
                <x-btn type="button" variant="success" @click="syncPackages()" :disabled="syncing">Sync Packages</x-btn>
                <x-btn type="button" variant="info" @click="syncUsers()" :disabled="syncing">Sync Users</x-btn>
            @endif
            @if ($router->auth_mode === 'api')
                <x-btn type="button" variant="warning" outline @click="checkConnection()">Check Connection</x-btn>
            @endif
            <form method="POST" action="{{ route('admin.routers.destroy', $router->id) }}" class="inline" onsubmit="return confirm('Are you sure? {{ $router->clients()->count() > 0 ? 'This router has users - remove them first.' : ($router->packages()->count() > 0 ? 'This router has packages - remove them first.' : '') }}')">
                @csrf
                @method('DELETE')
                <x-btn type="submit" variant="error">Delete</x-btn>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <x-stat title="Auth Mode" :value="strtoupper($router->auth_mode)" :variant="$router->auth_mode === 'api' ? 'info' : 'secondary'">
            <x-slot:figure>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/></svg>
            </x-slot:figure>
        </x-stat>
        <x-stat title="Active Users" :value="$state['active_count'] ?? $router->total_active_users ?? 0">
            <x-slot:figure>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </x-slot:figure>
        </x-stat>
        <x-stat title="Total Users" :value="$state['total_users'] ?? 0">
            <x-slot:figure>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </x-slot:figure>
        </x-stat>
        <x-stat title="Last Sync" :value="$router->last_sync ? $router->last_sync->diffForHumans() : 'Never'">
            <x-slot:figure>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </x-slot:figure>
        </x-stat>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            <x-card>
                <div class="mb-4 flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-base-200">
                        <svg class="h-7 w-7 text-base-content/50" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold">{{ $router->name }}</h2>
                        <p class="font-mono text-sm text-base-content/60">{{ $router->ip_address }}</p>
                    </div>
                </div>

                @php
                    $statusVariant = match ($router->status) {
                        'online' => 'success',
                        'offline' => 'error',
                        default => 'warning',
                    };
                @endphp
                <x-badge :variant="$statusVariant" soft>{{ ucfirst($router->status ?? 'unknown') }}</x-badge>
            </x-card>

            <x-card title="Details">
                <dl class="space-y-3">
                    @php
                        $details = array_filter([
                            'Location' => $router->auth_mode === 'api' ? $router->location : null,
                            'API Port' => $router->auth_mode === 'api' ? ($router->api_port ?? '8728') : null,
                            'Hotspot Interface' => $router->hotspot_interface,
                            'Gateway' => $router->gateway,
                            'DNS Server' => $router->dns_server,
                            'DNS Name' => $router->dns_name,
                            'Network' => $router->network,
                            'Address Pool' => $router->address_pool,
                            'Login URL' => $router->login_url,
                        ], fn ($v) => ! empty($v));
                    @endphp
                    @foreach ($details as $label => $value)
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-sm text-base-content/60">{{ $label }}</dt>
                            <dd class="font-mono text-sm text-right">{{ $value }}</dd>
                        </div>
                        @if (! $loop->last)
                            <div class="border-t border-base-300"></div>
                        @endif
                    @endforeach

                    <div class="border-t border-base-300"></div>
                    <div class="flex items-center justify-between">
                        <dt class="text-sm text-base-content/60">MAC Auth</dt>
                        <dd class="text-sm {{ $router->mac_auth ? 'text-success' : 'text-base-content/50' }}">{{ $router->mac_auth ? 'Enabled' : 'Disabled' }}</dd>
                    </div>
                    <div class="border-t border-base-300"></div>
                    <div class="flex items-center justify-between">
                        <dt class="text-sm text-base-content/60">Trial</dt>
                        <dd class="text-sm {{ $router->trial_enabled ? 'text-success' : 'text-base-content/50' }}">{{ $router->trial_enabled ? $router->trial_time . ' min' : 'Disabled' }}</dd>
                    </div>

                    @if ($router->auth_mode === 'radius' && $router->radius_server)
                        <div class="border-t border-base-300"></div>
                        <div class="flex items-center justify-between">
                            <dt class="text-sm text-base-content/60">RADIUS Server</dt>
                            <dd class="font-mono text-sm text-right">{{ $router->radius_server ?? 'not set' }}:{{ $router->radius_port ?? 1812 }}/{{ $router->accounting_port ?? 1813 }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @if ($router->clients()->count() > 0 || $router->packages()->count() > 0)
                <x-alert type="warning" soft>
                    <svg class="h-6 w-6 flex-shrink-0 text-warning" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                    <div>
                        <h3 class="text-sm font-semibold text-warning">Cannot Delete Router</h3>
                        <p class="text-xs text-warning/80">
                            @if ($router->clients()->count() > 0)
                                Remove all <strong>{{ $router->clients()->count() }}</strong> users first.
                            @endif
                            @if ($router->packages()->count() > 0)
                                Remove all <strong>{{ $router->packages()->count() }}</strong> packages first.
                            @endif
                        </p>
                    </div>
                </x-alert>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-2">
            @if ($state && $state['connected'])
                <x-card title="System Resources">
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">CPU Load</p>
                            <p class="text-sm font-semibold">{{ $state['resource']['cpu-load'] ?? $state['resource']['cpu_load'] ?? 'N/A' }}%</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Memory</p>
                            <p class="text-sm font-semibold">{{ $state['resource']['total-memory'] ?? 'N/A' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Uptime</p>
                            <p class="text-sm font-semibold">{{ $state['resource']['uptime'] ?? 'N/A' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Version</p>
                            <p class="text-sm font-semibold">{{ $state['resource']['version'] ?? 'N/A' }}</p>
                        </div>
                    </div>
                </x-card>

                @if (count($state['active_sessions'] ?? []) > 0)
                    <x-card title="Active Sessions" :pad="false">
                        <x-slot:actions>
                            <x-badge variant="success" soft>{{ count($state['active_sessions']) }}</x-badge>
                        </x-slot:actions>
                        <x-table :wrap="false">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>IP</th>
                                    <th>MAC</th>
                                    <th>Uptime</th>
                                    <th>Up</th>
                                    <th>Down</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($state['active_sessions'] as $session)
                                    <tr>
                                        <td><span class="font-medium">{{ $session['user'] ?? $session['username'] ?? '-' }}</span></td>
                                        <td><span class="font-mono text-xs text-base-content/70">{{ $session['ip-address'] ?? $session['ip_address'] ?? '-' }}</span></td>
                                        <td><span class="font-mono text-xs text-base-content/60">{{ $session['mac-address'] ?? $session['mac_address'] ?? '-' }}</span></td>
                                        <td><span class="text-xs">{{ $session['uptime'] ?? '-' }}</span></td>
                                        <td><span class="text-xs">{{ $session['bytes-in'] ?? '0 B' }}</span></td>
                                        <td><span class="text-xs">{{ $session['bytes-out'] ?? '0 B' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    </x-card>
                @else
                    <x-card title="Active Sessions">
                        <div class="flex flex-col items-center py-8 text-center">
                            <svg class="h-10 w-10 text-base-content/30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            <p class="text-sm text-base-content/50">No active sessions</p>
                        </div>
                    </x-card>
                @endif
            @else
                <x-card>
                    <div class="flex flex-col items-center py-8 text-center">
                        <svg class="h-12 w-12 text-base-content/30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                        <h3 class="mb-1 text-sm font-semibold">No State Data</h3>
                        <p class="mb-4 text-sm text-base-content/60">This router has not been synced or the connection failed.</p>
                        @if ($router->auth_mode === 'api')
                            <x-btn type="button" @click="checkConnection()" :disabled="checking">Test Connection</x-btn>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card title="Execute MikroTik Command" subtitle="Run a raw command on the router via the API.">
                <form method="POST" action="{{ route('admin.routers.command', $router->id) }}">
                    @csrf
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <x-input type="text" name="command" required placeholder="e.g. /interface print" />
                        <x-btn type="submit" variant="primary" class="shrink-0">Execute</x-btn>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
</div>

@push('scripts')
<script>
function routerShow() {
    return {
        toast: { show: false, type: 'success', message: '' },
        checking: false,
        syncing: false,
        init() {
            @if (session('success'))
                this.showToast('success', @json(session('success')));
            @endif
            @if (session('error'))
                this.showToast('error', @json(session('error')));
            @endif
            if (sessionStorage.getItem('router_toast')) {
                const t = JSON.parse(sessionStorage.getItem('router_toast'));
                this.showToast(t.type, t.message);
                sessionStorage.removeItem('router_toast');
            }
        },
        showToast(type, message) {
            this.toast = { show: true, type, message };
            setTimeout(() => { this.toast.show = false; }, 4000);
        },
        async checkConnection() {
            this.checking = true;
            try {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route("admin.routers.state", $router->id) }}';
                form.innerHTML = '<input type="hidden" name="_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
                document.body.appendChild(form);
                form.submit();
            } catch (e) {
                this.showToast('error', 'Connection check failed');
            }
            this.checking = false;
        },
        async syncPackages() {
            this.syncing = true;
            try {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route("admin.routers.syncPackages", $router->id) }}';
                form.innerHTML = '<input type="hidden" name="_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
                document.body.appendChild(form);
                form.submit();
            } catch (e) {
                this.showToast('error', 'Sync failed');
            }
        },
        async syncUsers() {
            this.syncing = true;
            try {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route("admin.routers.syncUsers", $router->id) }}';
                form.innerHTML = '<input type="hidden" name="_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">';
                document.body.appendChild(form);
                form.submit();
            } catch (e) {
                this.showToast('error', 'Sync failed');
            }
        },
    }
}
</script>
@endpush
@endsection