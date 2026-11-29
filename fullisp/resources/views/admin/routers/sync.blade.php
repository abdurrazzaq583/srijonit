@extends('layouts.admin')

@section('title', 'Sync ' . $router->name . ' - Hotspot Manager')

@section('content')
<div x-data="syncPage()" x-init="fetchData()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.routers.index') }}" class="p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white">Sync from MikroTik</h1>
                <p class="text-gray-400 text-sm mt-0.5">{{ $router->name }} &middot; {{ $router->ip_address }} &middot; API Mode</p>
            </div>
        </div>
        <a href="{{ route('admin.routers.show', $router->id) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-xl text-sm transition-colors">
            Back to Router
        </a>
    </div>

    <div x-show="loading" class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-12 text-center">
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

    <div x-show="!loading && !error" x-cloak class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex gap-1 bg-gray-800/50 border border-gray-700/50 rounded-xl p-1 w-fit">
                <template x-for="t in ['servers','packages','clients']" :key="t">
                    <button type="button" @click="tab = t"
                        class="px-5 py-2.5 text-sm font-medium rounded-lg transition-all capitalize"
                        :class="tab === t ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/25' : 'text-gray-400 hover:text-white hover:bg-gray-700/50'" x-text="t">
                    </button>
                </template>
            </div>
            <button @click="fetchData()" :disabled="refreshing" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-xl text-sm transition-colors disabled:opacity-50">
                <svg class="h-4 w-4" :class="refreshing && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                Refresh
            </button>
        </div>

        <div x-show="tab === 'servers'" x-cloak class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
            <div class="p-6 border-b border-gray-700/50">
                <h3 class="text-lg font-semibold text-white">Hotspot Servers</h3>
                <p class="text-sm text-gray-400 mt-0.5">Select servers from the router to store as hotspot servers.</p>
            </div>
            <form method="POST" action="{{ route('admin.routers.sync.servers', $router->id) }}">
                @csrf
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
                                        <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-[10px] font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Already synced</span>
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
                <h3 class="text-lg font-semibold text-white">Hotspot Profiles &rarr; Packages</h3>
                <p class="text-sm text-gray-400 mt-0.5">Select profiles to store as base packages (used by selling packages).</p>
            </div>
            <form method="POST" action="{{ route('admin.routers.sync.packages', $router->id) }}">
                @csrf
                <template x-if="filteredProfiles.length === 0">
                    <div class="p-6 text-center text-sm text-gray-500">No hotspot profiles found on this router.</div>
                </template>
                <template x-if="filteredProfiles.length > 0">
                    <div>
                        <div class="divide-y divide-gray-700/30 max-h-96 overflow-y-auto">
                            <template x-for="(profile, pi) in filteredProfiles" :key="pi">
                                <label class="flex items-center gap-4 px-6 py-3 hover:bg-gray-700/20 transition-colors cursor-pointer">
                                    <input type="checkbox" name="profiles[]" :value="profile.name"
                                        class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50"
                                        :checked="existingPackages.includes(profile.name)">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white" x-text="profile.name"></p>
                                        <p class="text-xs text-gray-500 font-mono">
                                            <span x-text="profile['rate-limit'] || 'rate: unlimited'"></span>
                                            <template x-if="profile['session-timeout']"><span> &middot; <span x-text="formatTimeout(profile['session-timeout'])"></span> session</span></template>
                                        </p>
                                    </div>
                                    <template x-if="existingPackages.includes(profile.name)">
                                        <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-[10px] font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Already synced</span>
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
                    <p class="text-sm text-gray-400 mt-0.5">Pick a profile, load its users, then select users to create as clients.</p>
                </div>
                <form method="GET" action="{{ route('admin.routers.sync', $router->id) }}" class="flex items-end gap-3">
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-gray-400 mb-1.5">Profile</label>
                        <select name="profile" onchange="this.form.submit()"
                            class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                            <option value="">-- Select profile --</option>
                            <option value="__all__" {{ $selectedProfile === '__all__' ? 'selected' : '' }}>All Packages</option>
                            <template x-for="(profile, pi) in filteredProfiles" :key="pi">
                                <option :value="profile.name" x-text="profile.name" :selected="profile.name === '{{ $selectedProfile }}'"></option>
                            </template>
                        </select>
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-xl text-sm transition-colors">Load Users</button>
                </form>
            </div>

            @if($selectedProfile)
                <form method="POST" action="{{ route('admin.routers.sync.clients', $router->id) }}">
                    @csrf
                    <input type="hidden" name="profile" value="{{ $selectedProfile }}">
                    <input type="hidden" name="server" value="{{ $selectedServer }}">
                    @if(empty($users))
                        <div class="p-6 text-center text-sm text-gray-500">No users found on profile "{{ $selectedProfile }}".</div>
                    @else
                        <div class="p-4 border-b border-gray-700/50 flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm text-gray-300 cursor-pointer">
                                <input type="checkbox" x-model="selectAll" @change="selected = selectAll ? @json(array_column($users, 'name')) : []"
                                    class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50">
                                Select all ({{ count($users) }} users)
                            </label>
                        </div>
                        <div class="divide-y divide-gray-700/30 max-h-96 overflow-y-auto">
                            @foreach($users as $user)
                                @php $name = $user['name'] ?? ''; @endphp
                                @if(!$name) @continue @endif
                                <label class="flex items-center gap-4 px-6 py-3 hover:bg-gray-700/20 transition-colors cursor-pointer">
                                    <input type="checkbox" name="users[]" value="{{ $name }}"
                                        x-model="selected"
                                        class="h-4 w-4 rounded border-gray-600 bg-gray-900 text-blue-600 focus:ring-blue-500/50">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white">{{ $name }}</p>
                                        <p class="text-xs text-gray-500 font-mono">
                                            @if($user['mac-address'] ?? null) {{ $user['mac-address'] }} &middot; @endif
                                            @if($user['profile'] ?? null) {{ $user['profile'] }} @endif
                                        </p>
                                    </div>
                                    @if(in_array($name, $existingClients))
                                        <span class="inline-flex items-center rounded-md bg-amber-500/10 px-2 py-1 text-[10px] font-medium text-amber-400 ring-1 ring-inset ring-amber-500/20">Already exists</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                        <div class="p-6 border-t border-gray-700/50">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-medium rounded-xl text-sm transition-colors">Sync Selected Clients</button>
                        </div>
                    @endif
                </form>
            @else
                <div class="p-6 text-center text-sm text-gray-500">Select a profile above to load its users.</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function syncPage() {
    return {
        tab: @json($selectedProfile ? 'clients' : 'servers'),
        loading: true,
        refreshing: false,
        error: null,
        servers: [],
        profiles: [],
        users: [],
        selectAll: false,
        selected: [],
        existingServers: @json($existingServers),
        existingPackages: @json($existingPackages),
        existingClients: @json($existingClients),
        get filteredProfiles() {
            return this.profiles.filter(p => p.name && p.name !== 'default');
        },
        formatTimeout(val) {
            const s = parseInt(val);
            if (!s) return '';
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            return h > 0 ? h + 'h ' + m + 'm' : m + 'm';
        },
        async fetchData() {
            this.refreshing = true;
            this.loading = !this.servers.length && !this.profiles.length;
            try {
                const url = '{{ route("admin.routers.sync.fetch", $router->id) }}';
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                const data = await res.json();
                if (data.success) {
                    this.servers = data.servers;
                    this.profiles = data.profiles;
                    this.users = data.users;
                    this.error = null;
                } else {
                    this.error = data.message || 'Failed to connect';
                }
            } catch (e) {
                this.error = 'Connection check failed';
            }
            this.loading = false;
            this.refreshing = false;
        },
    }
}
</script>
@endpush
