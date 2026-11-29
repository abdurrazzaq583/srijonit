@extends('layouts.reseller')
@section('title', $router->name . ' - Router')
@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('reseller.routers.index') }}" class="p-2 text-gray-400 hover:text-white"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
        <div><h1 class="text-2xl font-bold text-white">{{ $router->name }}</h1><p class="text-gray-400">{{ $router->ip_address }}:{{ $router->api_port ?? '8728' }}</p></div>
        <span class="ml-auto inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $router->status === 'online' ? 'bg-green-500/10 text-green-400 ring-green-500/20' : 'bg-red-500/10 text-red-400 ring-red-500/20' }}">{{ ucfirst($router->status ?? 'offline') }}</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5"><p class="text-gray-400 text-sm">Registered</p><p class="text-2xl font-bold text-white mt-1">{{ $router->total_registered_users ?? 0 }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5"><p class="text-gray-400 text-sm">Active</p><p class="text-2xl font-bold text-white mt-1">{{ $router->total_active_users ?? 0 }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5"><p class="text-gray-400 text-sm">Auth Mode</p><p class="text-2xl font-bold text-white mt-1 uppercase">{{ $router->auth_mode }}</p></div>
        <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-5"><p class="text-gray-400 text-sm">Hotspot Servers</p><p class="text-2xl font-bold text-white mt-1">{{ $router->hotspotServers()->count() }}</p></div>
    </div>

    @if ($state = $router->getSystemState())
    <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-6">
        <h2 class="text-lg font-semibold text-white mb-4">System Info</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div><p class="text-gray-500">Board</p><p class="text-white font-medium">{{ $state['name'] }}</p></div>
            <div><p class="text-gray-500">Version</p><p class="text-white font-medium">{{ $state['version'] ?? '—' }}</p></div>
            <div><p class="text-gray-500">Uptime</p><p class="text-white font-medium">{{ $state['uptime'] ?? '—' }}</p></div>
            <div><p class="text-gray-500">CPU Load</p><p class="text-white font-medium">{{ $state['cpu_load'] ?? '—' }}%</p></div>
        </div>
    </div>
    @endif

    <div class="flex gap-3">
        <button onclick="checkResellerRouter({{ $router->id }})" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium rounded-lg transition-colors">Check Connection</button>
        <form action="{{ route('reseller.routers.kickAll', $router->id) }}" method="POST" onsubmit="return confirm('Clear all active sessions, cookies and hotspot hosts? Registered users will be kept.')">
            @csrf
            <button type="submit" class="px-4 py-2 bg-red-600/80 hover:bg-red-500 text-white text-sm font-medium rounded-lg transition-colors">Kick All Users</button>
        </form>
    </div>
</div>
<script>
function checkResellerRouter(id) {
    fetch('/reseller/routers/' + id + '/check-connection', { headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }})
        .then(r => r.json()).then(d => { alert(d.message); location.reload(); })
        .catch(() => alert('Connection failed'));
}
</script>
@endsection
