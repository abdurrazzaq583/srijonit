@extends('layouts.admin')

@section('title', 'Sync from MikroTik - Hotspot Manager')

@section('content')
<div x-data="syncPage()" x-init="init()" class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.packages.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Sync from MikroTik</h1>
            <p class="text-gray-400 text-sm mt-0.5">Select a router, then sync servers, packages, or clients.</p>
        </div>
    </div>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
        <label class="block text-xs font-medium text-gray-400 mb-1.5">MikroTik Router</label>
        <select x-model="routerId" @change="fetchData()"
            class="w-full max-w-md px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
            <option value="">-- Select router --</option>
            @foreach($routers as $r)
                <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->ip_address }})</option>
            @endforeach
        </select>
    </div>

    <div x-show="loading" x-cloak class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-12 text-center">
        <svg class="mx-auto h-8 w-8 text-blue-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
        <p class="text-sm text-gray-400 mt-3">Connecting to router...</p>
    </div>

    <div x-show="!loading && error" x-cloak class="bg-red-500/10 border border-red-500/30 rounded-xl p-4 flex items-start gap-3">
        <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
        <div class="flex-1">
            <p class="text-sm font-semibold text-red-400">Cannot connect to router</p>
            <p class="text-xs text-red-300/70 mt-1" x-text="error"></p>
        </div>
        <button @click="fetchData()" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors">Retry</button>
    </div>

    <div x-show="!loading && !error && routerId" x-cloak class="space-y-6">
        <div class="flex flex-wrap items-center gap-2">
            <template x-for="t in ['servers','packages','clients']" :key="t">
                <button type="button" @click="tab = t"
                    class="px-5 py-2.5 text-sm font-medium rounded-xl transition-all capitalize"
                    :class="tab === t ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/25' : 'text-gray-400 hover:text-white bg-gray-800/50 border border-gray-700/50 hover:bg-gray-700/50'" x-text="t">
                </button>
            </template>
            <div class="flex-1"></div>
            <button @click="fetchData()" :disabled="refreshing" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-xl text-sm transition-colors disabled:opacity-50">
                <svg class="h-4 w-4" :class="refreshing && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                Refresh
            </button>
        </div>

        <div x-show="tab === 'servers'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
            <div class="p-6 border-b border-gray-700/50">
                <h3 class="text-lg font-semibold text-white">Hotspot Servers</h3>
                <p class="text-sm text-gray-400 mt-0.5">Select servers from the router to store.</p>
            </div>
            <form :action="'{{ url('admin/packages/sync/servers') }}'" method="POST">
                @csrf
                <input type="hidden" name="router_id" :value="routerId">
                <template x-if="servers.length === 0">
                    <div class="p-6 text-center text-sm text-gray-500">No hotspot servers found on this router.</div>
                </template>
                <template x-if="servers.length > 0">
                    <div>
                        <div class="divide-y divide-gray-700/30 max-h-96 overflow-y-auto">
                            <template x-for="(server, si) in servers" :key="si">
                                <label class="flex items-center gap-4 px-6 py-3 hover:bg-gray-700/20 transition-colors cursor-pointer">
                                    <input type="checkbox" name="servers[]" :value="server.name"
                                        class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50"
                                        :checked="existingServers.includes(server.name)">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white" x-text="server.name || '(unnamed)'"></p>
                                        <p class="text-xs text-gray-500 font-mono">
                                            <span x-text="server.address || 'n/a'"></span> &middot; <span x-text="server.interface || 'n/a'"></span>
                                            <template x-if="server.profile"><span> &middot; <span x-text="server.profile"></span></span></template>
                                        </p>
                                    </div>
                                    <template x-if="existingServers.includes(server.name)">
                                        <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-[10px] font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Synced</span>
                                    </template>
                                </label>
                            </template>
                        </div>
                        <div class="p-6 border-t border-gray-700/50">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-medium rounded-xl text-sm transition-colors">Sync Selected Servers</button>
                        </div>
                    </div>
                </template>
            </form>
        </div>

        <div x-show="tab === 'packages'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
            <div class="p-6 border-b border-gray-700/50">
                <h3 class="text-lg font-semibold text-white">User Profiles &rarr; Packages</h3>
                <p class="text-sm text-gray-400 mt-0.5">Select profiles to store as packages.</p>
            </div>
            <form :action="'{{ url('admin/packages/sync') }}'" method="POST">
                @csrf
                <input type="hidden" name="router_id" :value="routerId">
                <template x-if="filteredProfiles.length === 0">
                    <div class="p-6 text-center text-sm text-gray-500">No hotspot profiles found.</div>
                </template>
                <template x-if="filteredProfiles.length > 0">
                    <div>
                        <div class="px-6 py-3 border-b border-gray-700/50">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-300 cursor-pointer">
                                <input type="checkbox"
                                    :checked="allProfilesSelected"
                                    @change="selectedProfiles = $event.target.checked ? filteredProfiles.map(profile => profile.name) : []"
                                    class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50">
                                Select all packages (<span x-text="filteredProfiles.length"></span>)
                            </label>
                        </div>
                        <div class="divide-y divide-gray-700/30 max-h-96 overflow-y-auto">
                            <template x-for="(profile, pi) in filteredProfiles" :key="pi">
                                <label class="flex items-center gap-4 px-6 py-3 hover:bg-gray-700/20 transition-colors cursor-pointer">
                                    <input type="checkbox" name="profiles[]" :value="profile.name" x-model="selectedProfiles"
                                        class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50"
                                    >
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white" x-text="profile.name"></p>
                                        <p class="text-xs text-gray-500 font-mono">
                                            <span x-text="profile['rate-limit'] || 'rate: unlimited'"></span>
                                            <template x-if="profile['session-timeout']"><span> &middot; <span x-text="formatTimeout(profile['session-timeout'])"></span> session</span></template>
                                        </p>
                                    </div>
                                    <template x-if="existingPackages.includes(profile.name)">
                                        <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-[10px] font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Synced</span>
                                    </template>
                                </label>
                            </template>
                        </div>
                        <div class="p-6 border-t border-gray-700/50">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-medium rounded-xl text-sm transition-colors">Sync Selected Packages</button>
                        </div>
                    </div>
                </template>
            </form>
        </div>

        <div x-show="tab === 'clients'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
            <div class="p-6 border-b border-gray-700/50 space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-white">Hotspot Users &rarr; Clients</h3>
                    <p class="text-sm text-gray-400 mt-0.5">Select a server and one package, or choose All Packages to sync every user.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1.5">Server</label>
                        <select x-model="clientServer" @change="clearClientUsers()" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                            <option value="">-- Select server --</option>
                            <template x-for="(server, si) in servers" :key="si">
                                <option :value="server.name" x-text="server.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-400 mb-1.5">Package (User Profile)</label>
                        <select x-model="clientProfile" @change="clearClientUsers()" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                            <option value="">-- Select package --</option>
                            <option value="__all__">All Packages</option>
                            <template x-for="(profile, pi) in filteredProfiles" :key="pi">
                                <option :value="profile.name" x-text="profile.name"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <button type="button" @click="fetchClients()" :disabled="!clientServer || !clientProfile || loadingClients"
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-xl text-sm transition-colors disabled:opacity-50">
                    <svg x-show="loadingClients" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    Load Users
                </button>
            </div>

            <template x-if="clientUsers.length > 0">
                <div>
                    <form :action="'{{ url('admin/packages/sync/clients') }}'" method="POST">
                        @csrf
                        <input type="hidden" name="router_id" :value="routerId">
                        <input type="hidden" name="server" :value="clientServer">
                        <input type="hidden" name="profile" :value="clientProfile">
                        <div class="px-6 py-3 border-b border-gray-700/50 flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm text-gray-300 cursor-pointer">
                                <input type="checkbox" x-model="selectAllClients"
                                    @change="toggleAllClients()"
                                    class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50">
                                Select all (<span x-text="clientUsers.length"></span> users)
                            </label>
                        </div>
                        <div class="divide-y divide-gray-700/30 max-h-96 overflow-y-auto">
                            <template x-for="(user, ui) in clientUsers" :key="ui">
                                <label class="flex items-center gap-4 px-6 py-3 hover:bg-gray-700/20 transition-colors cursor-pointer">
                                    <input type="checkbox" name="users[]" :value="user.name"
                                        x-model="selectedClientUsers"
                                        @change="selectAllClients = selectedClientUsers.length === clientUsers.length"
                                        class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white" x-text="user.name"></p>
                                        <p class="text-xs text-gray-500 font-mono">
                                            <template x-if="user['mac-address']"><span x-text="user['mac-address']"></span> &middot; </template>
                                            <span x-text="user.profile || 'default'"></span>
                                        </p>
                                    </div>
                                    <template x-if="existingClients.includes(user.name)">
                                        <span class="inline-flex items-center rounded-md bg-amber-500/10 px-2 py-1 text-[10px] font-medium text-amber-400 ring-1 ring-inset ring-amber-500/20">Exists</span>
                                    </template>
                                </label>
                            </template>
                        </div>
                        <div class="p-6 border-t border-gray-700/50">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-medium rounded-xl text-sm transition-colors">Sync Selected Clients</button>
                        </div>
                    </form>
                </div>
            </template>

            <template x-if="!loadingClients && clientServer && clientProfile && clientUsers.length === 0">
                <div class="p-6 text-center text-sm text-gray-500">No users found for this server + package combination.</div>
            </template>

            <template x-if="!clientServer || !clientProfile">
                <div class="p-6 text-center text-sm text-gray-500">Select a server and package above to load users.</div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function syncPage() {
    return {
        routerId: '{{ $selectedRouterId }}',
        tab: 'servers',
        loading: false,
        refreshing: false,
        error: null,
        servers: [],
        profiles: [],
        existingServers: [],
        existingPackages: [],
        existingClients: [],
        selectedProfiles: [],
        clientServer: '',
        clientProfile: '',
        clientUsers: [],
        loadingClients: false,
        selectedClientUsers: [],
        selectAllClients: false,

        get filteredProfiles() {
            return this.profiles.filter(p => p.name && p.name !== 'default');
        },

        get allProfilesSelected() {
            return this.filteredProfiles.length > 0
                && this.filteredProfiles.every(profile => this.selectedProfiles.includes(profile.name));
        },

        formatTimeout(val) {
            const s = parseInt(val);
            if (!s) return '';
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            return h > 0 ? h + 'h ' + m + 'm' : m + 'm';
        },

        init() {
            if (this.routerId) {
                this.fetchData();
            }
        },

        async fetchData() {
            if (!this.routerId) return;
            this.refreshing = true;
            this.loading = !this.servers.length;
            this.error = null;

            try {
                const res = await fetch('{{ route("admin.packages.sync.fetch") }}?router_id=' + this.routerId, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                const data = await res.json();
                if (data.success) {
                    this.servers = data.servers;
                    this.profiles = data.profiles;
                    this.selectedProfiles = this.filteredProfiles.map(profile => profile.name);
                    this.existingServers = data.existingServers;
                    this.existingPackages = data.existingPackages;
                    this.existingClients = data.existingClients;
                    this.clientUsers = [];
                    this.selectedClientUsers = [];
                    this.selectAllClients = false;
                    if (!this.clientServer && this.servers.length > 0) {
                        this.clientServer = this.servers[0].name;
                    }
                    this.clientProfile = '__all__';
                } else {
                    this.error = data.message || 'Failed to connect';
                }
            } catch (e) {
                this.error = 'Connection failed';
            }
            this.loading = false;
            this.refreshing = false;
        },

        async fetchClients() {
            if (!this.clientServer || !this.clientProfile) return;
            this.loadingClients = true;
            this.clientUsers = [];
            this.selectedClientUsers = [];
            this.selectAllClients = false;

            try {
                const params = new URLSearchParams({
                    router_id: this.routerId,
                    server: this.clientServer,
                    profile: this.clientProfile,
                });
                const res = await fetch('{{ route("admin.packages.sync.fetchClients") }}?' + params, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                const data = await res.json();
                if (data.success) {
                    this.clientUsers = data.users;
                    this.selectedClientUsers = this.clientUsers.map(user => user.name);
                    this.selectAllClients = this.clientUsers.length > 0;
                } else {
                    this.error = data.message || 'Failed to load clients';
                }
            } catch (e) {
                this.error = 'Failed to load clients';
            }

            this.loadingClients = false;
        },

        toggleAllClients() {
            if (this.selectAllClients) {
                this.selectedClientUsers = this.clientUsers.map(u => u.name);
            } else {
                this.selectedClientUsers = [];
            }
        },

        clearClientUsers() {
            this.clientUsers = [];
            this.selectedClientUsers = [];
            this.selectAllClients = false;
        },

        toggleClientUser(name) {
            if (this.selectedClientUsers.includes(name)) {
                this.selectedClientUsers = this.selectedClientUsers.filter(n => n !== name);
            } else {
                this.selectedClientUsers.push(name);
            }
            this.selectAllClients = this.selectedClientUsers.length === this.clientUsers.length;
        },
    }
}
</script>
@endpush
