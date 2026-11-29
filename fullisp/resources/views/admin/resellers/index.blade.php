@extends('layouts.admin')

@section('content')
<x-page-header title="Resellers">
    <x-slot:actions>
        <x-btn href="{{ route('admin.resellers.create') }}">Create Reseller</x-btn>
    </x-slot:actions>
</x-page-header>

<form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
    <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="sm:flex-1" />
    <x-select name="status" class="sm:w-52">
        <option value="">All Status</option>
        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Disabled</option>
    </x-select>
    <x-btn type="submit" variant="neutral" outline>Filter</x-btn>
</form>

<x-table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Phone</th>
            <th class="text-right">Balance</th>
            <th class="text-right">Clients</th>
            <th class="text-center">Status</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($resellers as $reseller)
        <tr>
            <td class="font-medium">{{ $reseller->full_name }}</td>
            <td>{{ $reseller->username }}</td>
            <td>{{ $reseller->email }}</td>
            <td>{{ $reseller->phone ?? '-' }}</td>
            <td class="text-right font-medium text-success">৳{{ number_format($reseller->balance, 2) }}</td>
            <td class="text-right">{{ $reseller->clients_count }}</td>
            <td class="text-center">
                @if($reseller->status)
                    <x-badge variant="success" soft>Active</x-badge>
                @else
                    <x-badge variant="error" soft>Disabled</x-badge>
                @endif
            </td>
            <td class="text-center">
                <div class="flex items-center justify-center gap-1">
                    <a href="{{ route('admin.resellers.show', $reseller->id) }}" class="btn btn-ghost btn-xs btn-circle" title="View">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </a>
                    <a href="{{ route('admin.resellers.edit', $reseller->id) }}" class="btn btn-ghost btn-xs btn-circle" title="Edit">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                    </a>
                    <form method="POST" action="{{ route('admin.resellers.impersonate', $reseller->id) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-xs btn-circle" title="Login as Reseller">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.resellers.toggleStatus', $reseller->id) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-xs btn-circle" title="Toggle Status">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        @empty
        <tr><td colspan="8"><x-empty title="No resellers found" /></td></tr>
        @endforelse
    </tbody>
</x-table>

<div class="mt-4">{{ $resellers->withQueryString()->links() }}</div>
@endsection
