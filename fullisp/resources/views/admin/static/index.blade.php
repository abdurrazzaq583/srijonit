@extends('layouts.admin')

@section('title', 'Static IP Clients')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Static IP Clients</h1>
            <p class="text-gray-400 text-sm mt-1">Manage static IP / CGNAT subscribers manually</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.static.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500 transition-colors">Add Static Client</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Total Clients</p>
            <p class="text-2xl font-bold text-white">{{ number_format($counts['total']) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Active</p>
            <p class="text-2xl font-bold text-emerald-400">{{ number_format($counts['active']) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Suspended</p>
            <p class="text-2xl font-bold text-red-400">{{ number_format($counts['suspended']) }}</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2 bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl px-3 py-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, phone, IP or MAC"
            class="min-w-[12rem] flex-1 rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white placeholder-gray-500">
        <select name="status" class="w-40 rounded-lg border border-gray-600 bg-gray-900/50 px-3 py-2 text-sm text-white">
            <option value="">All Status</option>
            @foreach (\App\Models\StaticClient::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600 transition-colors">Filter</button>
        <a href="{{ route('admin.static.index') }}" class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-700 transition-colors">Reset</a>
    </form>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-700/50"><h2 class="text-sm font-semibold text-white">Static Client List ({{ $staticClients->total() }})</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead><tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">ID</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Phone</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Static IP</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">MAC</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Rate Limit</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Action</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($staticClients as $client)
                        <tr class="hover:bg-gray-700/20">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $client->id }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-white">{{ $client->name }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $client->phone ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-blue-300">{{ $client->ip_address }}</td>
                            <td class="px-4 py-3 text-sm font-mono text-gray-300">{{ $client->mac_address ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $client->rate_limit ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($client->status === 'active')
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-1 text-xs font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">Suspended</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.static.edit', $client->id) }}" class="rounded-lg bg-gray-700 px-3 py-1.5 text-xs font-medium text-gray-200 hover:bg-gray-600 transition-colors">Edit</a>
                                    <form method="POST" action="{{ route('admin.static.destroy', $client->id) }}" onsubmit="return confirm('Delete this static client?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-600/80 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-600 transition-colors">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-gray-500">No static clients found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">{{ $staticClients->links() }}</div>
    </div>
</div>
@endsection
