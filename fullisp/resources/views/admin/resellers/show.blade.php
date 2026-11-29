@extends('layouts.admin')

@section('content')
<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.resellers.index') }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
    <h1 class="text-2xl font-bold text-white">Reseller: {{ $reseller->full_name }}</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Details</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="text-gray-400">Name</span><span class="text-white">{{ $reseller->full_name }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Username</span><span class="text-white">{{ $reseller->username }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Email</span><span class="text-white">{{ $reseller->email }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Phone</span><span class="text-white">{{ $reseller->phone ?? '-' }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Status</span>
                    @if($reseller->status)<span class="text-emerald-400">Active</span>@else<span class="text-red-400">Disabled</span>@endif
                </div>
                <div class="flex justify-between"><span class="text-gray-400">Clients</span><span class="text-white">{{ $clientCount }}</span></div>
                <div class="flex justify-between"><span class="text-gray-400">Created</span><span class="text-white">{{ $reseller->created_at->format('d M Y') }}</span></div>
            </div>
            <div class="mt-4 flex gap-2">
                <a href="{{ route('admin.resellers.edit', $reseller->id) }}" class="flex-1 text-center px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Edit</a>
                <form method="POST" action="{{ route('admin.resellers.toggleStatus', $reseller->id) }}" class="flex-1">@csrf
                    <button type="submit" class="w-full px-3 py-2 bg-amber-600/20 hover:bg-amber-600/30 text-amber-400 rounded-xl text-sm">{{ $reseller->status ? 'Disable' : 'Enable' }}</button>
                </form>
            </div>
            <a href="{{ route('admin.resellers.commissions', $reseller->id) }}" class="mt-3 block text-center px-3 py-2 bg-purple-600/20 hover:bg-purple-600/30 text-purple-400 rounded-xl text-sm">Commission Rules</a>
            <form method="POST" action="{{ route('admin.resellers.impersonate', $reseller->id) }}" class="mt-2">@csrf
                <button type="submit" class="w-full px-3 py-2 bg-cyan-600/20 hover:bg-cyan-600/30 text-cyan-400 rounded-xl text-sm">Login as Reseller</button>
            </form>

        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-1">Balance</h3>
            <p class="text-3xl font-bold text-emerald-400 mb-4">৳{{ number_format($reseller->balance, 2) }}</p>

            <form method="POST" action="{{ route('admin.resellers.addBalance', $reseller->id) }}" class="space-y-3 mb-4">
                @csrf
                <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount" class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
                <input type="text" name="notes" placeholder="Notes (optional)" class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
                <button type="submit" class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-medium">Add Balance</button>
            </form>

            <form method="POST" action="{{ route('admin.resellers.deductBalance', $reseller->id) }}" class="space-y-3">
                @csrf
                <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount" class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
                <input type="text" name="notes" placeholder="Notes (optional)" class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
                <button type="submit" class="w-full px-3 py-2 bg-red-600/80 hover:bg-red-500 text-white rounded-xl text-sm font-medium">Deduct Balance</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Assigned Routers &amp; Packages</h3>
            <div class="space-y-4">
                @forelse($reseller->routerMappings as $mapping)
                    <div class="border border-gray-700/50 rounded-xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <span class="text-white font-medium">{{ $mapping->router?->name }}</span>
                                <span class="text-gray-400 text-sm ml-2">{{ $mapping->hotspotServer?->name }}</span>
                            </div>
                        </div>
                        <ul class="space-y-1 ml-4">
                            @php
                                $routerPackages = $mapping->router?->sellingPackages ?? collect();
                                $assigned = $reseller->sellingPackages->filter(fn($p) => $routerPackages->contains('id', $p->id));
                            @endphp
                            @forelse($assigned as $pkg)
                                <li class="text-sm text-gray-300 list-disc"> {{ $pkg->name }} <span class="text-gray-500">– ৳{{ number_format($pkg->price, 2) }}</span></li>
                            @empty
                                <li class="text-sm text-gray-500">No packages assigned</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <p class="text-gray-500 text-sm">No routers assigned</p>
                @endforelse
            </div>
        </div>

        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Recent Clients</h3>
            @forelse($clients as $client)
            <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-700/30' : '' }}">
                <div>
                    <span class="text-white font-medium">{{ $client->username }}</span>
                    <span class="text-gray-400 text-sm ml-2">{{ $client->full_name }}</span>
                </div>
                <span class="text-xs px-2 py-1 rounded-full {{ $client->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-gray-600/30 text-gray-400' }}">{{ $client->status }}</span>
            </div>
            @empty
            <p class="text-gray-500 text-sm">No clients yet</p>
            @endforelse
        </div>

        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
            <h3 class="text-lg font-semibold text-white mb-4">Recent Transactions</h3>
            <div>
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-gray-700/50"><th class="px-3 py-2 text-left text-gray-400">Date</th><th class="px-3 py-2 text-left text-gray-400">Type</th><th class="px-3 py-2 text-left text-gray-400">Reference</th><th class="px-3 py-2 text-right text-gray-400">Amount</th><th class="px-3 py-2 text-right text-gray-400">Balance</th></tr></thead>
                    <tbody class="divide-y divide-gray-700/30">
                    @forelse($transactions as $t)
                    <tr>
                        <td class="px-3 py-2 text-gray-300">{{ $t->created_at->format('d M H:i') }}</td>
                        <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full {{ $t->type === 'credit' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' }}">{{ ucfirst($t->type) }}</span></td>
                        <td class="px-3 py-2 text-gray-400 text-xs">{{ $t->reference }}</td>
                        <td class="px-3 py-2 text-right {{ $t->type === 'credit' ? 'text-emerald-400' : 'text-red-400' }}">{{ $t->type === 'credit' ? '+' : '-' }}৳{{ number_format($t->amount, 2) }}</td>
                        <td class="px-3 py-2 text-right text-gray-300">৳{{ number_format($t->balance_after, 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">No transactions</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
