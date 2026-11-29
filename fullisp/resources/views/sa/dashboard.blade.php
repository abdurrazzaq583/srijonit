@extends('layouts.superadmin')

@section('title', 'Super Admin Dashboard')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <span>Dashboard</span>
@endsection

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">Platform Dashboard</h1>
            <p class="text-sm text-gray-400 mt-1">Overview of all ISP administrators and SaaS revenue</p>
        </div>
        <form method="POST" action="{{ route('sa.dashboard.runBilling') }}" class="inline">
            @csrf
            <button type="submit"
                class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-indigo-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M20 6 9 17l-5-5"/>
                </svg>
                Run Billing
            </button>
        </form>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total ISP Admins</p>
            <p class="text-3xl font-bold text-white mt-2">{{ $totalAdmins }}</p>
            <div class="flex items-center gap-3 mt-2 text-xs">
                <span class="text-emerald-400">{{ $active }} active</span>
                <span class="text-amber-400">{{ $pendingApproval }} pending</span>
                <span class="text-red-400">{{ $suspended }} suspended</span>
            </div>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Billed This Month</p>
            <p class="text-3xl font-bold text-white mt-2">{{ number_format($totalBilledThisMonth, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2">MRR: {{ number_format($monthlyRecurring, 2) }}</p>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Collected This Month</p>
            <p class="text-3xl font-bold text-emerald-400 mt-2">{{ number_format($collectedThisMonth, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2">Confirmed payments</p>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Unpaid Total</p>
            <p class="text-3xl font-bold text-red-400 mt-2">{{ number_format($unpaidTotal, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2">All pending invoices</p>
        </div>
    </div>

    {{-- ISP Admins Table --}}
    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-800">
            <h2 class="text-lg font-semibold text-white">ISP Administrators</h2>
            <a href="{{ route('sa.admins.create') }}"
                class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 5v14"/><path d="M5 12h14"/>
                </svg>
                Add ISP
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">ISP</th>
                        <th class="px-5 py-3 font-semibold">Contact</th>
                        <th class="px-5 py-3 font-semibold">Clients</th>
                        <th class="px-5 py-3 font-semibold">Current Invoice</th>
                        <th class="px-5 py-3 font-semibold">Advance</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    @forelse ($adminRows as $row)
                        @php
                            $admin = $row['admin'];
                            $invoice = $row['invoice'];
                        @endphp
                        <tr class="hover:bg-gray-800/40 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-medium text-white">#{{ $admin->isp_id }} {{ $admin->full_name }}</p>
                                <p class="text-xs text-gray-500">{{ $admin->username }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-gray-300">{{ $admin->phone ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $admin->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-gray-300">{{ $row['clients_used'] }}</span>
                                <span class="text-xs text-gray-500">/ {{ $admin->user_limit }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($invoice)
                                    <p class="text-gray-300 font-medium">{{ number_format($invoice->amount, 2) }}</p>
                                    <p class="text-xs {{ $invoice->status === 'paid' ? 'text-emerald-400' : 'text-amber-400' }}">
                                        {{ strtoupper($invoice->status) }} &middot; ends {{ \Carbon\Carbon::parse($invoice->period_end)->format('M d, Y') }}
                                    </p>
                                @else
                                    <span class="text-gray-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-gray-300">{{ number_format($admin->advance_balance, 2) }}</td>
                            <td class="px-5 py-4">
                                @if (!$admin->approved)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/30">Pending</span>
                                @elseif (!$admin->status)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-500/10 text-red-400 border border-red-500/30">Suspended</span>
                                @elseif ($invoice && $invoice->status !== 'paid')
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
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">No ISP administrators yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
