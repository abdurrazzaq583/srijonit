@extends('layouts.admin')

@section('title', 'ISP Expenses')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Expenses</h1>
            <p class="text-gray-400 text-sm mt-1">Track operational expenses</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.pppoe.report') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Report</a>
            <a href="{{ route('admin.pppoe.funds') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-600">Funds</a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-400">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">Total Expense</p>
            <p class="text-2xl font-bold text-red-400">৳{{ number_format($total, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-gray-400 text-sm font-medium mb-1">This Month</p>
            <p class="text-2xl font-bold text-yellow-400">৳{{ number_format($this_month, 2) }}</p>
        </div>
    </div>

    {{-- Add Expense --}}
    <form method="POST" action="{{ route('admin.pppoe.expense.store') }}" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
        @csrf
        <h2 class="text-sm font-semibold text-white mb-3">Add Expense</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div><label class="block text-sm font-medium text-gray-300 mb-1">Amount *</label><input type="number" name="amount" step="0.01" min="0" required class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-300 mb-1">Category *</label>
                <select name="category" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm">
                    @foreach (['expense' => 'Expense','salary' => 'Salary','rent' => 'Rent','electricity' => 'Electricity','fuel' => 'Fuel','maintenance' => 'Maintenance','other' => 'Other'] as $v => $l)
                        <option value="{{ $v }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3"><label class="block text-sm font-medium text-gray-300 mb-1">Note</label><input type="text" name="note" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm"></div>
            <div class="flex items-end"><button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 transition-colors">Save</button></div>
        </div>
    </form>

    {{-- Expense List --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-700/50"><h2 class="text-sm font-semibold text-white">Expenses</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead><tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Note</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Amount</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($expenses as $e)
                        <tr class="hover:bg-gray-700/20">
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $e->spent_at ? \Carbon\Carbon::parse($e->spent_at)->format('d M Y') : '—' }}</td>
                            <td class="px-4 py-3"><span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">{{ ucfirst($e->category) }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $e->note ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-red-400 text-right">৳{{ number_format($e->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">No expenses yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">{{ $expenses->links() }}</div>
    </div>
</div>
@endsection
