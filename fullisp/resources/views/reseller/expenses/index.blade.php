@extends('layouts.reseller')
@section('title', 'Expenses - Reseller Panel')
@section('content')
<div class="space-y-6">
    <div><h1 class="text-2xl font-bold text-white">Expenses</h1><p class="text-gray-400 mt-1">Track your expenses</p></div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-5">
            <p class="text-gray-400 text-sm font-medium mb-1">Today</p>
            <p class="text-3xl font-bold text-white">৳{{ number_format($today, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-5">
            <p class="text-gray-400 text-sm font-medium mb-1">This Week</p>
            <p class="text-3xl font-bold text-white">৳{{ number_format($week, 2) }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-5">
            <p class="text-gray-400 text-sm font-medium mb-1">This Month</p>
            <p class="text-3xl font-bold text-white">৳{{ number_format($month, 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-5">
            <h2 class="text-lg font-semibold text-white">Add Expense</h2>
            <form action="{{ route('reseller.expenses.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Category <span class="text-red-400">*</span></label>
                    <select name="category_id" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50">
                        <option value="" disabled selected>Select Category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Amount (৳) <span class="text-red-400">*</span></label>
                    <input type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" required placeholder="0.00" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50">
                    @error('amount') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Date</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Remark</label>
                    <textarea name="remark" rows="2" placeholder="What was this expense for?" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50">{{ old('remark') }}</textarea>
                </div>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-red-600 to-orange-600 hover:from-red-500 hover:to-orange-500 rounded-xl shadow-lg shadow-red-500/25 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14m7-7H5"/></svg>
                    Add Expense
                </button>
            </form>
        </div>

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-white">Categories</h2>
            <form action="{{ route('reseller.expenses.categories.store') }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="name" required placeholder="New category" class="flex-1 px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/50">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-700 hover:bg-gray-600 text-white text-sm font-medium transition-colors">Add</button>
            </form>
            <div class="space-y-2">
                @forelse ($categories as $category)
                    <div class="flex items-center justify-between px-3 py-2.5 bg-gray-900/50 border border-gray-700/50 rounded-xl">
                        <div><p class="text-sm font-medium text-white">{{ $category->name }}</p><p class="text-xs text-gray-500">{{ $category->expenses_count }} expenses</p></div>
                        <form action="{{ route('reseller.expenses.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Delete this category?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-red-400 hover:bg-red-500/10 transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-4">No categories yet</p>
                @endforelse
            </div>
        </div>

        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
            <h2 class="text-lg font-semibold text-white mb-4">Expense List</h2>
            <div class="space-y-3 max-h-[520px] overflow-y-auto">
                @forelse ($expenses as $expense)
                    <div class="px-4 py-3 bg-gray-900/50 border border-gray-700/50 rounded-xl">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-red-500/10 text-red-400 border border-red-500/20">{{ $expense->category->name ?? '—' }}</span>
                                    <span class="text-xs text-gray-500">{{ $expense->expense_date->format('d M Y') }}</span>
                                </div>
                                @if ($expense->remark)<p class="text-sm text-gray-300 mt-1.5 break-words">{{ $expense->remark }}</p>@endif
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-base font-bold text-red-400">৳{{ number_format($expense->amount, 2) }}</span>
                                <form action="{{ route('reseller.expenses.destroy', $expense->id) }}" method="POST" onsubmit="return confirm('Delete?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1 rounded text-gray-500 hover:text-red-400 transition-colors"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-8">No expenses yet</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $expenses->links() }}</div>
        </div>
    </div>
</div>
@endsection
