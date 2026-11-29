@extends('layouts.admin')

@section('title', 'ISP Funds')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Funds</h1>
            <p class="text-gray-400 text-sm mt-1">Collections and expenses overview</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.pppoe.report') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Report</a>
            <a href="{{ route('admin.pppoe.expense') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Expenses</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Total Collected</p>
            <p class="text-2xl font-bold text-emerald-400">৳{{ number_format($total_collected, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">This Month</p>
            <p class="text-2xl font-bold text-blue-400">৳{{ number_format($this_month, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Last Month</p>
            <p class="text-2xl font-bold text-gray-300">৳{{ number_format($last_month, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Balance</p>
            <p class="text-2xl font-bold {{ $balance >= 0 ? 'text-emerald-400' : 'text-red-400' }}">৳{{ number_format($balance, 2) }}</p>
            <p class="text-xs text-gray-500 mt-1">Collected − Expenses ({{ number_format($total_expense, 2) }})</p>
        </div>
    </div>

    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-700/50"><h2 class="text-sm font-semibold text-white">Recent Payments</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead><tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Note / Account</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($recent_payments as $p)
                        <tr class="hover:bg-gray-700/20">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('d M Y h:i A') : '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $p->payment_type }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $p->note ?: ('Account #' . $p->billing_account_id) }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-emerald-400 text-right">৳{{ number_format($p->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
