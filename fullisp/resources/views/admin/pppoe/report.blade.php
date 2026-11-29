@extends('layouts.admin')

@section('title', 'ISP Billing Report')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Billing Report</h1>
            <p class="text-gray-400 text-sm mt-1">This month's overview</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.pppoe.funds') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Funds</a>
            <a href="{{ route('admin.pppoe.expense') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Expenses</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Total Clients</p>
            <p class="text-2xl font-bold text-white">{{ number_format($total_clients) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $active_clients }} active</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Monthly Fee (billed)</p>
            <p class="text-2xl font-bold text-blue-400">৳{{ number_format($monthly_fee, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Collected (this month)</p>
            <p class="text-2xl font-bold text-emerald-400">৳{{ number_format($collected, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Balance</p>
            <p class="text-2xl font-bold {{ $balance >= 0 ? 'text-emerald-400' : 'text-red-400' }}">৳{{ number_format($balance, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Expense (excl. salary)</p>
            <p class="text-2xl font-bold text-red-400">৳{{ number_format($expense, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Salary</p>
            <p class="text-2xl font-bold text-red-400">৳{{ number_format($salary, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Paid / Unpaid</p>
            <p class="text-2xl font-bold text-white">{{ $paid }} <span class="text-sm text-gray-500">/</span> <span class="text-red-400">{{ $unpaid }}</span></p>
            <p class="text-xs text-gray-500 mt-1">PPPoE clients this month</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">New This Month</p>
            <p class="text-2xl font-bold text-yellow-400">{{ number_format($new_this_month) }}</p>
        </div>
    </div>
</div>
@endsection
