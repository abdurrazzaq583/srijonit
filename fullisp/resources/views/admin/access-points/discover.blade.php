@extends('layouts.admin')

@section('title', 'Discover Access Points - Hotspot Manager')

@section('content')
<div x-data="discoverPage()" class="space-y-6">
    <div>
        <a href="{{ route('admin.access-points.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Back to Access Points
        </a>
        <h1 class="text-2xl font-bold text-white mt-2">Discover Access Points</h1>
        <p class="text-gray-400 text-sm mt-1">Auto-detect access points from your MikroTik router or by scanning the network</p>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2 bg-gray-800/50 border border-gray-700/50 rounded-xl p-1.5 w-fit">
        <button type="button" @click="tab = 'capsman'" :class="tab === 'capsman' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white'" class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">
            CAPsMAN / Neighbor (From Router)
        </button>
        <button type="button" @click="tab = 'scan'" :class="tab === 'scan' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white'" class="rounded-lg px-4 py-2 text-sm font-medium transition-colors">
            Network Scan (SSH port)
        </button>
    </div>

    {{-- ============ CAPSMAN TAB ============ --}}
    <div x-show="tab === 'capsman'" class="space-y-6">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="capsman_router_id" class="block text-sm font-medium text-gray-300 mb-1.5">MikroTik Router (API mode)</label>
                    <select id="capsman_router_id" x-model="capsman.router_id"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="">— Select Router —</option>
                        @foreach ($routers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" @click="runCapsman()" :disabled="capsman.loading"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors disabled:opacity-50">
                        <svg class="h-4 w-4" :class="capsman.loading && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                        {{ 'Discover on Router' }}
                    </button>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">Scans CAPsMAN remote-cap, wireless registration table and the router's IP neighbor list. CAPsMAN-only routers need RouterOS with caps-man package.</p>
        </div>

        <template x-if="capsman.error">
            <div class="rounded-r-xl border-l-4 border-red-500/50 bg-red-500/10 px-4 py-3 text-sm text-red-400" x-text="capsman.error"></div>
        </template>

        <template x-if="Object.keys(capsman.sources).length">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <template x-for="(count, name) in capsman.sources" :key="name">
                    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl px-4 py-3 flex items-center justify-between">
                        <span class="text-xs text-gray-400" x-text="name"></span>
                        <span class="text-sm font-semibold text-white" x-text="count"></span>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="capsman.devices.length">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
                    <h2 class="text-sm font-semibold text-white"><span x-text="capsman.devices.length"></span> device(s) found</h2>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" @change="toggleAll('capsman', $event.target.checked)" class="rounded bg-gray-900 border-gray-600 text-blue-600 focus:ring-blue-500">
                        Select all
                    </label>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-700/50">
                            <th class="text-left py-3 px-4 text-gray-400 font-medium w-10"></th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Name</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">IP</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">MAC</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Model</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Source</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/30">
                        <template x-for="(d, i) in capsman.devices" :key="i">
                            <tr class="hover:bg-gray-700/20 transition-colors">
                                <td class="py-3 px-4">
                                    <input type="checkbox" x-model="capsman.selected" :value="i" class="rounded bg-gray-900 border-gray-600 text-blue-600 focus:ring-blue-500">
                                </td>
                                <td class="py-3 px-4 text-white font-medium" x-text="d.name"></td>
                                <td class="py-3 px-4">
                                    <span class="text-white font-mono text-xs" x-text="d.ip"></span>
                                    <span class="ml-1 text-amber-400 text-[10px]" x-show="existing.includes(d.ip)">exists</span>
                                </td>
                                <td class="py-3 px-4 text-gray-300 font-mono text-xs" x-text="d.mac || '—'"></td>
                                <td class="py-3 px-4 text-gray-300" x-text="d.model || '—'"></td>
                                <td class="py-3 px-4 text-gray-400 text-xs" x-text="d.source"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Import options --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
                <h3 class="text-sm font-semibold text-white mb-4">Import Selected</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Assigned Router</label>
                        <select x-model="import.router_id" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                            <option value="">— None —</option>
                            @foreach ($routers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">SSH Username (all)</label>
                        <input type="text" x-model="import.username" placeholder="root" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">SSH Password (all)</label>
                        <input type="password" x-model="import.password" placeholder="••••••" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <button type="button" @click="importSelected()" :disabled="importing || capsman.selected.length === 0"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 transition-colors disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                        Import <span x-text="capsman.selected.length + ' item(s)'"></span>
                    </button>
                    <span class="text-sm text-gray-400" x-show="importing">Importing…</span>
                </div>
            </div>
        </template>
    </div>

    {{-- ============ SCAN TAB ============ --}}
    <div x-show="tab === 'scan'" class="space-y-6">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label for="scan_subnet" class="block text-sm font-medium text-gray-300 mb-1.5">Subnet / Range</label>
                    <input type="text" id="scan_subnet" x-model="scan.subnet" placeholder="192.168.1.0/24 or 192.168.1.1-254 or single IP"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">SSH Port</label>
                    <input type="number" x-model="scan.port" min="1" max="65535" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 font-mono">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Timeout (sec)</label>
                    <input type="number" x-model="scan.timeout" min="1" max="5" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 font-mono">
                </div>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <button type="button" @click="runScan()" :disabled="scan.loading"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors disabled:opacity-50">
                    <svg class="h-4 w-4" :class="scan.loading && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                    Scan Network
                </button>
                <span class="text-sm text-gray-400" x-show="scan.loading">Scanning… this may take a few seconds</span>
            </div>
            <p class="mt-3 text-xs text-gray-500">Detects hosts with an open SSH port. Smaller range = faster scan.</p>
        </div>

        <template x-if="scan.error">
            <div class="rounded-r-xl border-l-4 border-red-500/50 bg-red-500/10 px-4 py-3 text-sm text-red-400" x-text="scan.error"></div>
        </template>

        <template x-if="scan.devices.length">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
                    <h2 class="text-sm font-semibold text-white"><span x-text="scan.devices.length"></span> host(s) with SSH open</h2>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" @change="toggleAll('scan', $event.target.checked)" class="rounded bg-gray-900 border-gray-600 text-blue-600 focus:ring-blue-500">
                        Select all
                    </label>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-700/50">
                            <th class="text-left py-3 px-4 text-gray-400 font-medium w-10"></th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">IP</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Banner</th>
                            <th class="text-left py-3 px-4 text-gray-400 font-medium">Guess</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/30">
                        <template x-for="(d, i) in scan.devices" :key="i">
                            <tr class="hover:bg-gray-700/20 transition-colors">
                                <td class="py-3 px-4">
                                    <input type="checkbox" x-model="scan.selected" :value="i" class="rounded bg-gray-900 border-gray-600 text-blue-600 focus:ring-blue-500">
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-white font-mono text-xs" x-text="d.ip"></span>
                                    <span class="ml-1 text-amber-400 text-[10px]" x-show="existing.includes(d.ip)">exists</span>
                                </td>
                                <td class="py-3 px-4 text-gray-300 font-mono text-xs break-all" x-text="d.banner || 'no banner'"></td>
                                <td class="py-3 px-4 text-gray-400" x-text="d.model || d.name"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Import options --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
                <h3 class="text-sm font-semibold text-white mb-4">Import Selected</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Assigned Router</label>
                        <select x-model="import.router_id" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                            <option value="">— None —</option>
                            @foreach ($routers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">SSH Username (all)</label>
                        <input type="text" x-model="import.username" placeholder="root" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">SSH Password (all)</label>
                        <input type="password" x-model="import.password" placeholder="••••••" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <button type="button" @click="importSelected('scan')" :disabled="importing || scan.selected.length === 0"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 transition-colors disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                        Import <span x-text="scan.selected.length + ' item(s)'"></span>
                    </button>
                    <span class="text-sm text-gray-400" x-show="importing">Importing…</span>
                </div>
            </div>
        </template>
    </div>

    {{-- Result toast --}}
    <div x-show="toast.show" x-transition x-cloak
        class="fixed top-6 right-6 z-50 max-w-sm px-5 py-3 rounded-xl border backdrop-blur shadow-xl flex items-center gap-3 text-sm font-medium"
        :class="toast.type === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-red-500/10 border-red-500/30 text-red-400'">
        <svg x-show="toast.type === 'success'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <svg x-show="toast.type === 'error'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        <span x-text="toast.message"></span>
    </div>
</div>
@endsection

@push('scripts')
<script>
function discoverPage() {
    return {
        tab: 'capsman',
        existing: @json(array_values($existing)),
        capsman: {
            router_id: '',
            loading: false,
            error: '',
            devices: [],
            selected: [],
            sources: {},
        },
        scan: {
            subnet: '192.168.1.0/24',
            port: 22,
            timeout: 1,
            loading: false,
            error: '',
            devices: [],
            selected: [],
        },
        import: {
            router_id: '',
            username: '',
            password: '',
        },
        importing: false,
        toast: { show: false, type: 'success', message: '' },
        showToast(type, message) {
            this.toast = { show: true, type, message };
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast.show = false; }, 4000);
        },
        toggleAll(tab, checked) {
            const state = this[tab];
            state.selected = checked ? state.devices.map((_, i) => i) : [];
        },
        async runCapsman() {
            if (!this.capsman.router_id) {
                this.showToast('error', 'Select a router first');
                return;
            }
            this.capsman.loading = true;
            this.capsman.error = '';
            this.capsman.devices = [];
            this.capsman.selected = [];
            try {
                const res = await fetch('{{ route('admin.access-points.discover.capsman') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ router_id: this.capsman.router_id }),
                });
                const data = await res.json();
                if (data.success) {
                    this.capsman.devices = data.devices;
                    this.capsman.sources = data.sources || {};
                    if (!data.devices.length) this.showToast('info', 'No devices found on this router');
                } else {
                    this.capsman.error = data.message;
                }
            } catch (e) {
                this.capsman.error = 'Discovery request failed';
            }
            this.capsman.loading = false;
        },
        async runScan() {
            this.scan.loading = true;
            this.scan.error = '';
            this.scan.devices = [];
            this.scan.selected = [];
            try {
                const res = await fetch('{{ route('admin.access-points.discover.scan') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        subnet: this.scan.subnet,
                        port: parseInt(this.scan.port) || 22,
                        timeout: parseInt(this.scan.timeout) || 1,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    this.scan.devices = data.devices;
                    if (!data.devices.length) this.showToast('info', 'No hosts with open SSH found');
                } else {
                    this.scan.error = data.message;
                }
            } catch (e) {
                this.scan.error = 'Scan request failed';
            }
            this.scan.loading = false;
        },
        async importSelected(source = 'capsman') {
            const state = this[source];
            if (!state.selected.length) {
                this.showToast('error', 'No items selected');
                return;
            }
            const items = state.selected.map(i => state.devices[i]);
            this.importing = true;
            try {
                const res = await fetch('{{ route('admin.access-points.discover.import') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        items,
                        router_id: this.import.router_id || null,
                        username: this.import.username || null,
                        password: this.import.password || null,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast('success', data.message);
                    state.devices = [];
                    state.selected = [];
                    this.existing = this.existing.concat(items.map(d => d.ip));
                } else {
                    this.showToast('error', data.message);
                }
            } catch (e) {
                this.showToast('error', 'Import failed');
            }
            this.importing = false;
        },
    }
}
</script>
@endpush