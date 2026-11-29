@extends('layouts.reseller')
@section('title', 'Clients - Reseller Panel')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-white">Clients</h1>
    <a href="{{ route('reseller.clients.create') }}" class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium transition-all">Create Client</a>
</div>

<form method="GET" class="flex gap-3 mb-6">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="flex-1 px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">
    <select name="status" class="px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
        <option value="">All Status</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
    </select>
    <button type="submit" class="px-4 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Filter</button>
</form>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-700/50">
                <th class="px-4 py-3 text-left text-gray-400">Username</th>
                <th class="px-4 py-3 text-left text-gray-400">Name</th>
                <th class="px-4 py-3 text-left text-gray-400">Phone</th>
                <th class="px-4 py-3 text-left text-gray-400">Package</th>
                <th class="px-4 py-3 text-center text-gray-400">Status</th>
                <th class="px-4 py-3 text-left text-gray-400">Expire</th>
                <th class="px-4 py-3 text-center text-gray-400">Actions</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($clients as $client)
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-white">{{ $client->username }}</td>
                    <td class="px-4 py-3 text-gray-300">{{ $client->full_name }}</td>
                    <td class="px-4 py-3 text-gray-300">{{ $client->phone ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-300">{{ $client->sellingPackage->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="text-xs px-2 py-1 rounded-full {{ $client->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-gray-600/30 text-gray-400' }}">{{ $client->status }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-300 text-sm">{{ $client->expire_at ? $client->expire_at->format('d M Y') : '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-1">
                            <a href="{{ route('reseller.clients.show', $client->id) }}" class="p-1.5 text-gray-400 hover:text-blue-400 rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></a>
                            @if($client->status !== 'active')
                            <form method="POST" action="{{ route('reseller.clients.enable', $client->id) }}" class="inline">@csrf<button type="submit" class="p-1.5 text-gray-400 hover:text-emerald-400 rounded-lg" title="Enable"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg></button></form>
                            @else
                            <form method="POST" action="{{ route('reseller.clients.disable', $client->id) }}" class="inline">@csrf<button type="submit" class="p-1.5 text-gray-400 hover:text-amber-400 rounded-lg" title="Disable"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="4.93" x2="19.07" y1="4.93" y2="19.07"/></svg></button></form>
                            <form method="POST" action="{{ route('reseller.clients.kick', $client->id) }}" class="inline" x-data x-on:submit="return confirm('Kick this client?')">@csrf<button type="submit" class="p-1.5 text-gray-400 hover:text-red-400 rounded-lg" title="Kick"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m13 13 8 8"/><path d="m3 3 8 8"/><path d="m18 3-8 8"/></svg></button></form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No clients found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $clients->withQueryString()->links() }}</div>
@endsection
