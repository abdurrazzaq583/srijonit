@extends('layouts.admin')

@section('content')
<div class="space-y-6" x-data="{ deleteOpen: false, deleteId: null, deleteProfile: false, get deleteUrl(){ return this.deleteId ? `/admin/packages/${this.deleteId}` : '#'; }, openDelete(id){ this.deleteId = id; this.deleteProfile = false; this.deleteOpen = true; }, closeDelete(){ this.deleteOpen = false; } }">
    <x-page-header title="Packages" subtitle="Manage your hotspot packages">
        <x-slot:actions>
            @if (($mode ?? 'radius') !== 'radius')
            <x-btn href="{{ route('admin.packages.sync') }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                Sync Package
            </x-btn>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Type</th>
                <th>Router</th>
                <th class="text-right">Price</th>
                <th class="text-center">Speed ↑/↓</th>
                <th class="text-center">Duration</th>
                <th class="text-center">Device Limit</th>
                <th class="text-center">Sold</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($packages as $package)
                <tr>
                    <td>
                        <p class="font-medium">{{ $package->name }}</p>
                        @if($package->user_profile)
                            <p class="font-mono text-xs text-base-content/50">profile: {{ $package->user_profile }}</p>
                        @endif
                    </td>
                    <td>
                        @if($package->type === 'fix')
                            <x-badge variant="primary" soft>Fix</x-badge>
                        @else
                            <x-badge variant="info" soft>One Time</x-badge>
                        @endif
                    </td>
                    <td>{{ $package->router->name ?? '—' }}</td>
                    <td class="text-right font-semibold">৳{{ number_format($package->price, 2) }}</td>
                    <td class="text-center">
                        @if($package->speed_up || $package->speed_down)
                            <span class="font-mono text-xs">{{ $package->speed_up ?: '∞' }}↑ / {{ $package->speed_down ?: '∞' }}↓</span>
                        @elseif($package->speed_limit)
                            <span class="font-mono text-xs">{{ $package->speed_limit }}</span>
                        @else
                            <span class="text-base-content/50">—</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $package->isRecurring() ? 'Monthly' : $package->getDurationText() }}</td>
                    <td class="text-center">{{ $package->device_limit ?? 'Unlimited' }}</td>
                    <td class="text-center">{{ $package->total_sold ?? 0 }}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('admin.packages.edit', $package->id) }}" title="Edit" class="btn btn-ghost btn-sm">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                            </a>
                            <button type="button" @click="openDelete({{ $package->id }})" title="Delete" class="btn btn-ghost btn-sm text-error">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">
                        <x-empty title="No packages">
                            @if (($mode ?? 'radius') !== 'radius')
                            <p>Sync packages from a MikroTik router to get started.</p>
                            <div class="mt-4">
                                <x-btn href="{{ route('admin.packages.sync') }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                                    Sync Package
                                </x-btn>
                            </div>
                            @else
                            <p>Add a package to get started — it will be applied on all routers via RADIUS.</p>
                            <div class="mt-4">
                                <x-btn href="{{ route('admin.packages.create') }}">Add Package</x-btn>
                            </div>
                            @endif
                        </x-empty>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>

    @if ($packages->hasPages())
        <div class="mt-4 flex justify-center">
            {{ $packages->links() }}
        </div>
    @endif

    <div x-show="deleteOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-neutral/60 backdrop-blur-sm" @click="closeDelete()"></div>
        <div class="relative w-full max-w-md rounded-box border border-base-300 bg-base-100 shadow-2xl">
            <div class="flex items-center justify-between border-b border-base-300 px-5 py-4">
                <h3 class="text-lg font-semibold">Delete Package</h3>
                <button @click="closeDelete()" class="btn btn-ghost btn-sm btn-circle" aria-label="Close">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6 6 18"/><path stroke-linecap="round" d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="deleteUrl" class="px-5 py-4">
                @csrf
                @method('DELETE')
                <p class="text-sm">Are you sure you want to delete this package?</p>
                <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-box border border-base-300 bg-base-200 p-3 transition-colors hover:border-primary/50">
                    <input type="checkbox" name="delete_profile_from_mikrotik" value="1" x-model="deleteProfile" class="checkbox checkbox-sm mt-0.5">
                    <span class="text-sm">
                        <span class="block font-medium">MikroTik থেকে profile-ও ডিলিট করুন</span>
                        <span class="block text-xs text-base-content/60">টিক দিলে রাউটারের Hotspot profile-ও সরিয়ে ফেলা হবে।</span>
                    </span>
                </label>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="closeDelete()" class="btn btn-ghost">Cancel</button>
                    <x-btn type="submit" variant="error">Delete</x-btn>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
