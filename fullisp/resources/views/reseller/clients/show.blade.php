@extends('layouts.reseller')
@section('title', 'Client Details - Reseller Panel')

@section('content')
<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('reseller.clients.index') }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
    <h1 class="text-2xl font-bold text-white">Client: {{ $client->username }}</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white text-2xl font-bold mb-4">{{ strtoupper(substr($client->username, 0, 1)) }}</div>
            <h3 class="text-lg font-semibold text-white">{{ $client->full_name }}</h3>
            <p class="text-gray-400 text-sm mb-4">{{ $client->username }}</p>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-400">Status</span><span class="{{ $client->status === 'active' ? 'text-emerald-400' : 'text-gray-400' }}">{{ ucfirst($client->status) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Phone</span><span class="text-white">{{ $client->phone ?? '-' }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Package</span><span class="text-white">{{ $client->sellingPackage->name ?? '-' }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Expire</span><span class="text-white">{{ $client->expire_at ? $client->expire_at->format('d M Y H:i') : '-' }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Router</span><span class="text-white">{{ $client->router->name ?? '-' }}</span></div>
            </div>
            <div class="mt-4 flex gap-2">
                @if($client->status !== 'active')
                <form method="POST" action="{{ route('reseller.clients.enable', $client->id) }}" class="flex-1">@csrf<button class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm">Enable</button></form>
                @else
                <form method="POST" action="{{ route('reseller.clients.disable', $client->id) }}" class="flex-1">@csrf<button class="w-full px-3 py-2 bg-amber-600/80 hover:bg-amber-500 text-white rounded-xl text-sm">Disable</button></form>
                <form method="POST" action="{{ route('reseller.clients.kick', $client->id) }}" class="flex-1" x-data x-on:submit="return confirm('Kick?')">@csrf<button class="w-full px-3 py-2 bg-red-600/80 hover:bg-red-500 text-white rounded-xl text-sm">Kick</button></form>
                @endif
            </div>
            <div class="mt-2 flex gap-2">
                <a href="{{ route('reseller.clients.edit', $client->id) }}" class="flex-1 text-center px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Edit</a>
                <form method="POST" action="{{ route('reseller.clients.destroy', $client->id) }}" class="flex-1" onsubmit="return confirm('Delete this client permanently?')">@csrf @method('DELETE')<button class="w-full px-3 py-2 bg-red-700/70 hover:bg-red-600 text-white rounded-xl text-sm">Delete</button></form>
            </div>
        </div>
    </div>
    <div class="lg:col-span-2">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Transactions</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-gray-700/50"><th class="px-3 py-2 text-left text-gray-400">Date</th><th class="px-3 py-2 text-left text-gray-400">Type</th><th class="px-3 py-2 text-right text-gray-400">Amount</th></tr></thead>
                    <tbody class="divide-y divide-gray-700/30">
                    @forelse($transactions as $t)
                    <tr><td class="px-3 py-2 text-gray-300">{{ $t->created_at->format('d M H:i') }}</td><td class="px-3 py-2 text-gray-400">{{ ucfirst($t->type) }}</td><td class="px-3 py-2 text-right text-white">৳{{ number_format($t->amount, 2) }}</td></tr>
                    @empty
                    <tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">No transactions</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
