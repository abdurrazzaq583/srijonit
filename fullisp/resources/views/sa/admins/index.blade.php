@extends('layouts.superadmin')

@section('title', 'ISP Admins')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <span>ISP Admins</span>
@endsection

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">ISP Administrators</h1>
            <p class="text-sm text-gray-400 mt-1">Manage tenant accounts, approvals and subscriptions</p>
        </div>
        <a href="{{ route('sa.admins.create') }}"
            class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Add ISP Admin
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('sa.admins.index') }}" class="flex flex-col sm:flex-row gap-3 mb-6">
        <div class="flex-1">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name, username, phone or ISP ID..."
                class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
        </div>
        <select name="status" class="px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending approval</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
        </select>
        <button type="submit" class="px-4 py-2.5 bg-gray-800 hover:bg-gray-700 text-white text-sm font-medium rounded-xl transition-colors">Filter</button>
    </form>

    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">ISP</th>
                        <th class="px-5 py-3 font-semibold">Contact</th>
                        <th class="px-5 py-3 font-semibold">Plan</th>
                        <th class="px-5 py-3 font-semibold">Clients</th>
                        <th class="px-5 py-3 font-semibold">Advance</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    @forelse ($admins as $admin)
                        @php
                            $pendingCount = $admin->saInvoices->where('status', 'pending')->count();
                            $state = $saas->billingState($admin);
                        @endphp
                        <tr class="hover:bg-gray-800/40 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-medium text-white">#{{ $admin->isp_id }}</p>
                                <p class="text-xs text-gray-500">{{ $admin->full_name }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-gray-300">{{ $admin->phone ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $admin->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-gray-300">{{ number_format($admin->monthly_fee, 2) }}/mo</p>
                                <p class="text-xs text-gray-500">{{ $admin->user_limit }} clients limit</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-gray-300">{{ $admin->clientsCount() }}</span>
                                <span class="text-xs text-gray-500">/ {{ $admin->user_limit }}</span>
                            </td>
                            <td class="px-5 py-4 text-gray-300">{{ number_format($admin->advance_balance, 2) }}</td>
                            <td class="px-5 py-4">
                                @if (!$admin->approved)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/30">Pending</span>
                                @elseif (!$admin->status)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-500/10 text-red-400 border border-red-500/30">Suspended</span>
                                @elseif ($state['locked'])
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-500/10 text-red-400 border border-red-500/30">Locked</span>
                                @elseif ($pendingCount > 0)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-orange-500/10 text-orange-400 border border-orange-500/30">Unpaid</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">Active</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('sa.admins.edit', $admin->id) }}" class="text-blue-400 hover:text-blue-300 text-xs font-medium">Edit</a>
                                <span class="text-gray-700 mx-1">|</span>
                                <a href="{{ route('sa.admins.invoices', $admin->id) }}" class="text-indigo-400 hover:text-indigo-300 text-xs font-medium">Invoices</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">No ISP administrators found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-gray-800">
            {{ $admins->links() }}
        </div>
    </div>
@endsection
