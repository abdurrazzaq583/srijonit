@extends('layouts.reseller')
@section('title', 'Routers - Reseller Panel')
@section('content')
<div class="space-y-6">
    <div><h1 class="text-2xl font-bold text-white">Routers</h1><p class="text-gray-400 mt-1">Manage your routers</p></div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($routers as $router)
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-white font-semibold">{{ $router->name }}</h3>
                        <p class="text-xs text-gray-400">{{ $router->ip_address }}:{{ $router->api_port ?? '8728' }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset
                        {{ $router->status === 'online' ? 'bg-green-500/10 text-green-400 ring-green-500/20' : 'bg-red-500/10 text-red-400 ring-red-500/20' }}">
                        {{ ucfirst($router->status ?? 'offline') }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="bg-gray-900/50 rounded-lg p-3"><p class="text-gray-500 text-xs">Clients</p><p class="text-white font-bold">{{ $router->total_registered_users ?? 0 }}</p></div>
                    <div class="bg-gray-900/50 rounded-lg p-3"><p class="text-gray-500 text-xs">Active</p><p class="text-white font-bold">{{ $router->total_active_users ?? 0 }}</p></div>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('reseller.routers.show', $router->id) }}" class="flex-1 text-center px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white text-xs font-medium rounded-lg transition-colors">Details</a>
                    <button onclick="checkResellerRouter({{ $router->id }}, this)" class="flex-1 px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium rounded-lg transition-colors">Check</button>
                    <form action="{{ route('reseller.routers.kickAll', $router->id) }}" method="POST" onsubmit="return confirm('Clear all active sessions, cookies and hotspot hosts? Registered users will be kept.')">
                        @csrf
                        <button type="submit" class="px-3 py-2 bg-red-600/80 hover:bg-red-500 text-white text-xs font-medium rounded-lg transition-colors">Kick All</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full text-center py-12 text-gray-500">No routers assigned</div>
        @endforelse
    </div>
</div>
<script>
function checkResellerRouter(id, btn) {
    btn.disabled = true; btn.textContent = 'Checking...';
    fetch('/reseller/routers/' + id + '/check-connection', { headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }})
        .then(r => r.json()).then(d => { alert(d.message); btn.disabled = false; btn.textContent = 'Check'; location.reload(); })
        .catch(() => { alert('Connection failed'); btn.disabled = false; btn.textContent = 'Check'; });
}
</script>
@endsection
