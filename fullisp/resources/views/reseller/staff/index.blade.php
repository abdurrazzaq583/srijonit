@extends('layouts.reseller')
@section('title', 'Staff')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-white">Staff</h1>
    <a href="{{ route('reseller.staff.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm">Add Staff</a>
</div>

@if(session('success'))
    <div class="mb-4 p-4 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-sm text-emerald-300">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl text-sm text-red-300">{{ session('error') }}</div>
@endif

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-700/50 text-left text-xs uppercase tracking-wider text-gray-400">
                <th class="px-4 py-3">Name</th>
                <th class="px-4 py-3">Username</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Last Login</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-700/30">
            @forelse($staff as $member)
            <tr>
                <td class="px-4 py-3 text-white">{{ $member->name }}</td>
                <td class="px-4 py-3 text-gray-300">{{ $member->username }}</td>
                <td class="px-4 py-3">
                    <span class="{{ $member->status ? 'text-emerald-400' : 'text-gray-400' }}">{{ $member->status ? 'Active' : 'Disabled' }}</span>
                </td>
                <td class="px-4 py-3 text-gray-400">{{ $member->last_login ? $member->last_login->diffForHumans() : 'Never' }}</td>
                <td class="px-4 py-3 text-right space-x-2">
                    <a href="{{ route('reseller.staff.edit', $member->id) }}" class="text-blue-400 hover:text-blue-300">Edit</a>
                    <form method="POST" action="{{ route('reseller.staff.toggle', $member->id) }}" class="inline">@csrf<button class="text-amber-400 hover:text-amber-300">{{ $member->status ? 'Disable' : 'Enable' }}</button></form>
                    <form method="POST" action="{{ route('reseller.staff.destroy', $member->id) }}" class="inline" onsubmit="return confirm('Delete this staff member?')">@csrf @method('DELETE')<button class="text-red-400 hover:text-red-300">Delete</button></form>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No staff members</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
