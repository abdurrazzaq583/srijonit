@extends('layouts.admin')

@section('title', 'Edit Access Point - Hotspot Manager')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('admin.access-points.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Back to Access Points
        </a>
        <h1 class="text-2xl font-bold text-white mt-2">Edit Access Point</h1>
        <p class="text-gray-400 text-sm mt-1">{{ $accessPoint->name }}</p>
    </div>

    <form method="POST" action="{{ route('admin.access-points.update', $accessPoint->id) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-gray-800/50 backdrop-blur border border-purple-500/30 rounded-xl p-6 space-y-5">
            <h3 class="text-sm font-semibold text-white flex items-center gap-2 mb-1">
                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8.5 16.5a5 5 0 0 1 7 0M6 13a9 9 0 0 1 12 0M3 9.5a13.5 13.5 0 0 1 18 0m-12.5 10h3"/></svg>
                Access Point Information
            </h3>

            <div>
                <label for="name" class="block text-sm font-medium text-gray-300 mb-1.5">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $accessPoint->name) }}" required placeholder="e.g. Office AP - 1st Floor"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('name') border-red-500/50 @enderror" />
                @error('name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="model" class="block text-sm font-medium text-gray-300 mb-1.5">Model</label>
                    <input type="text" id="model" name="model" value="{{ old('model', $accessPoint->model) }}" placeholder="e.g. TP-Link EAP225"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('model') border-red-500/50 @enderror" />
                    @error('model') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="location" class="block text-sm font-medium text-gray-300 mb-1.5">Location</label>
                    <input type="text" id="location" name="location" value="{{ old('location', $accessPoint->location) }}" placeholder="e.g. Building A, Room 4"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('location') border-red-500/50 @enderror" />
                    @error('location') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="router_id" class="block text-sm font-medium text-gray-300 mb-1.5">Assigned Router</label>
                <select id="router_id" name="router_id"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('router_id') border-red-500/50 @enderror">
                    <option value="">— None —</option>
                    @foreach ($routers as $id => $name)
                        <option value="{{ $id }}" @selected(old('router_id', $accessPoint->router_id) == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('router_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="connection_type" class="block text-sm font-medium text-gray-300 mb-1.5">Connection Type</label>
                <select id="connection_type" name="connection_type" onchange="toggleCreds()"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('connection_type') border-red-500/50 @enderror">
                    <option value="ssh" @selected(old('connection_type', $accessPoint->connection_type) == 'ssh')>SSH</option>
                    <option value="mikrotik_api" @selected(old('connection_type', $accessPoint->connection_type) == 'mikrotik_api')>MikroTik API (8728)</option>
                    <option value="snmp" @selected(old('connection_type', $accessPoint->connection_type) == 'snmp')>SNMP (read-only)</option>
                    <option value="ping" @selected(old('connection_type', $accessPoint->connection_type) == 'ping')>ICMP Ping only</option>
                </select>
                <p class="text-gray-500 text-xs mt-1">SSH/API = full control (status, reboot, info). SNMP = status + system info. Ping = online/offline only.</p>
                @error('connection_type') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ip_address" class="block text-sm font-medium text-gray-300 mb-1.5">IP Address</label>
                    <input type="text" id="ip_address" name="ip_address" value="{{ old('ip_address', $accessPoint->ip_address) }}" required placeholder="192.168.1.10"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all font-mono @error('ip_address') border-red-500/50 @enderror" />
                    @error('ip_address') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div data-creds="ssh">
                    <label for="ssh_port" class="block text-sm font-medium text-gray-300 mb-1.5">SSH Port</label>
                    <input type="number" id="ssh_port" name="ssh_port" value="{{ old('ssh_port', $accessPoint->ssh_port) }}" min="1" max="65535"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all font-mono @error('ssh_port') border-red-500/50 @enderror" />
                    @error('ssh_port') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div data-creds="mikrotik_api" style="display:none">
                    <label for="api_port" class="block text-sm font-medium text-gray-300 mb-1.5">API Port</label>
                    <input type="number" id="api_port" name="api_port" value="{{ old('api_port', $accessPoint->api_port) }}" min="1" max="65535"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all font-mono @error('api_port') border-red-500/50 @enderror" />
                    @error('api_port') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div data-creds="snmp" style="display:none">
                    <label for="snmp_community" class="block text-sm font-medium text-gray-300 mb-1.5">SNMP Community</label>
                    <input type="text" id="snmp_community" name="snmp_community" value="{{ old('snmp_community', $accessPoint->snmp_community) }}"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all font-mono @error('snmp_community') border-red-500/50 @enderror" />
                    @error('snmp_community') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="mac_address" class="block text-sm font-medium text-gray-300 mb-1.5">MAC Address</label>
                <input type="text" id="mac_address" name="mac_address" value="{{ old('mac_address', $accessPoint->mac_address) }}" placeholder="F0:9F:C2:AA:BB:CC"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all font-mono @error('mac_address') border-red-500/50 @enderror" />
                @error('mac_address') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="bg-gray-800/50 backdrop-blur border border-blue-500/30 rounded-xl p-6 space-y-5" id="creds-card">
            <h3 class="text-sm font-semibold text-white flex items-center gap-2 mb-1">
                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 9h8m-8 4h5m1-8a1 1 0 0 1 1 1v1a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM5 5a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V5z"/></svg>
                <span id="creds-card-title">SSH Credentials</span>
            </h3>
            <p data-creds="ssh mikrotik_api" class="text-xs text-gray-500 -mt-2">Leave password blank to keep the current one.</p>
            <div data-creds="ssh mikrotik_api" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username', $accessPoint->username) }}" placeholder="admin"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all @error('username') border-red-500/50 @enderror" />
                    @error('username') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                    <input type="password" id="password" name="password" placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;"
                        class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all @error('password') border-red-500/50 @enderror" />
                    @error('password') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <p data-creds="snmp ping" style="display:none" class="text-sm text-gray-400">
                No credentials needed for this connection type.
            </p>
        </div>

        <script>
        function toggleCreds() {
            const type = document.getElementById('connection_type').value;
            document.querySelectorAll('[data-creds]').forEach(el => {
                const keys = el.dataset.creds.split(' ');
                el.style.display = keys.includes(type) ? '' : 'none';
            });
            document.getElementById('creds-card-title').textContent =
                (type === 'mikrotik_api') ? 'API Credentials' :
                (type === 'ssh') ? 'SSH Credentials' :
                'No Credentials Needed';
        }
        document.addEventListener('DOMContentLoaded', toggleCreds);
        </script>

        @include('admin.access-points._watcher-fields', ['resellers' => $resellers, 'accessPoint' => $accessPoint])

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-5">
            <h3 class="text-sm font-semibold text-white flex items-center gap-2 mb-1">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 3h5v5M4 20 20 4M21 3l-7 7M7 6H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                Notes
            </h3>
            <textarea id="notes" name="notes" rows="3" placeholder="Optional notes about this access point..."
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/50 focus:border-purple-500/50 transition-all @error('notes') border-red-500/50 @enderror">{{ old('notes', $accessPoint->notes) }}</textarea>
            @error('notes') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-purple-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-500/25 hover:from-blue-500 hover:to-purple-500 transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 12v-2a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2M4 12v6a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6M16 16h.01M8 16h.01"/></svg>
                Update Access Point
            </button>
            <a href="{{ route('admin.access-points.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-400 hover:text-white transition-colors">Cancel</a>
        </div>
    </form>
</div>
@endsection