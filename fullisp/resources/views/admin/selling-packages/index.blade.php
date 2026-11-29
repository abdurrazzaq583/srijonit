@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Selling Packages</h1>
            <p class="text-gray-400 mt-1">Packages sold to customers, linked to MikroTik base profiles</p>
        </div>
        <a href="{{ route('admin.selling-packages.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            Add Selling Package
        </a>
    </div>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/50">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Name</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Router</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">MikroTik Profile</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Price (Retail)</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Bulk Price</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Duration</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-right py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse($packages as $package)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="py-3 px-4">
                                <p class="font-medium text-white">{{ $package->name }}</p>
                                @if($package->description)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ Str::limit($package->description, 40) }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-300">{{ $package->router->name ?? '—' }}</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center rounded-md bg-blue-500/10 px-2 py-0.5 text-[10px] font-medium text-blue-400 ring-1 ring-inset ring-blue-500/20 font-mono">{{ $package->basePackage->user_profile ?? ($package->basePackage->name ?? '—') }}</span>
                            </td>
                            <td class="py-3 px-4 text-white font-semibold">৳{{ number_format($package->price, 2) }}</td>
                            <td class="py-3 px-4 text-gray-300">{{ $package->bulk_price !== null ? '৳' . number_format($package->bulk_price, 2) : '—' }}</td>
                            <td class="py-3 px-4 text-gray-300">{{ $package->getDurationText() ?? 'Unlimited' }}</td>
                            <td class="py-3 px-4">
                                @if($package->status)
                                    <span class="inline-flex items-center rounded-md bg-green-500/10 px-2 py-0.5 text-[10px] font-medium text-green-400 ring-1 ring-inset ring-green-500/20">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-0.5 text-[10px] font-medium text-red-400 ring-1 ring-inset ring-red-500/20">Inactive</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ $package->publicUrl() }}" target="_blank" title="View public link"
                                       class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-500/10 px-2.5 py-2 text-sm font-medium text-emerald-400 hover:bg-emerald-500/20 transition-colors">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/></svg>
                                    </a>
                                    <button type="button"
                                            x-data="{ copied: false }"
                                            x-on:click="navigator.clipboard.writeText(@js($package->publicUrl())).then(() => { copied = true; setTimeout(() => copied = false, 1600); })"
                                            x-bind:title="copied ? 'Copied!' : 'Copy link'"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-500/10 px-2.5 py-2 text-sm font-medium text-blue-400 hover:bg-blue-500/20 transition-colors">
                                        <svg x-show="!copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184"/></svg>
                                        <svg x-show="copied" x-cloak class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                    </button>
                                    <a href="{{ route('admin.selling-packages.edit', $package->id) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-500/10 px-2.5 py-2 text-sm font-medium text-blue-400 hover:bg-blue-500/20 transition-colors">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                    </a>
                                    <form action="{{ route('admin.selling-packages.destroy', $package->id) }}" method="POST" onsubmit="return confirm('Delete this selling package?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-500/10 px-2.5 py-2 text-sm font-medium text-red-400 hover:bg-red-500/20 transition-colors">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
                                <h3 class="mt-2 text-sm font-semibold text-white">No selling packages</h3>
                                <p class="mt-1 text-sm text-gray-400">Sync hotspot profiles from a router first, then create selling packages.</p>
                                <div class="mt-4">
                                    <a href="{{ route('admin.selling-packages.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                        Add Selling Package
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $packages->links() }}
    </div>
</div>
@endsection
