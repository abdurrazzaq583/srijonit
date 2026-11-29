@extends('layouts.admin')

@section('title', 'Expense - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <x-page-header title="Expense" subtitle="খরচের হিসাব রাখুন" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat title="Today" value="৳{{ number_format($today, 2) }}">
            <x-slot:figure>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-error/10 text-error">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
            </x-slot:figure>
        </x-stat>
        <x-stat title="This Week" value="৳{{ number_format($week, 2) }}">
            <x-slot:figure>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-500/10 text-orange-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
            </x-slot:figure>
        </x-stat>
        <x-stat title="This Month" value="৳{{ number_format($month, 2) }}">
            <x-slot:figure>
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-warning/10 text-warning">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
            </x-slot:figure>
        </x-stat>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="খরচ যোগ করুন">
            <form action="{{ route('admin.expenses.store') }}" method="POST" class="space-y-4">
                @csrf
                <x-field label="Category" required>
                    <x-select name="category_id" required>
                        <option value="" disabled selected>Select Category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-select>
                    @error('category_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </x-field>
                <x-field label="Amount (৳)" required>
                    <x-input type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="0.00" required />
                    @error('amount') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </x-field>
                <x-field label="Date">
                    <x-input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" />
                </x-field>
                <x-field label="Remark" hint="(কি জন্য খরচ)">
                    <x-textarea name="remark" rows="2" placeholder="যেমন: অফিস ভাড়া, ইন্টারনেট লাইন রেন্ট">{{ old('remark') }}</x-textarea>
                    @error('remark') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </x-field>
                <x-btn type="submit" block>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14m7-7H5"/></svg>
                    খরচ যোগ করুন
                </x-btn>
            </form>
        </x-card>

        <x-card title="Categories">
            <form action="{{ route('admin.expenses.categories.store') }}" method="POST" class="flex flex-col gap-2 sm:flex-row">
                @csrf
                <x-input type="text" name="name" required placeholder="নতুন ক্যাটাগরি" class="sm:flex-1" />
                <x-btn type="submit" variant="neutral" outline>Add</x-btn>
            </form>
            @error('name') <p class="mt-2 text-xs text-error">{{ $message }}</p> @enderror
            <div class="mt-4 space-y-2">
                @forelse ($categories as $category)
                    <div class="flex items-center justify-between rounded-box border border-base-300 bg-base-200/60 px-3 py-2.5">
                        <div>
                            <p class="text-sm font-medium">{{ $category->name }}</p>
                            <p class="text-xs text-base-content/60">{{ $category->expenses_count }} খরচ</p>
                        </div>
                        <form action="{{ route('admin.expenses.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('ক্যাটাগরি ডিলিট করবেন?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-xs btn-circle text-error" aria-label="Delete category">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-base-content/60">কোনো ক্যাটাগরি নেই</p>
                @endforelse
            </div>
        </x-card>

        <x-card title="খরচের তালিকা">
            <div class="max-h-[520px] space-y-3 overflow-y-auto">
                @forelse ($expenses as $expense)
                    <div class="rounded-box border border-base-300 bg-base-200/60 px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="error" soft>{{ $expense->category->name ?? '—' }}</x-badge>
                                    <span class="text-xs text-base-content/60">{{ $expense->expense_date->format('d M Y') }}</span>
                                </div>
                                @if ($expense->remark)
                                    <p class="mt-1.5 break-words text-sm">{{ $expense->remark }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="text-base font-bold text-error">৳{{ number_format($expense->amount, 2) }}</span>
                                <form action="{{ route('admin.expenses.destroy', $expense->id) }}" method="POST" onsubmit="return confirm('খরচ ডিলিট করবেন?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-xs btn-circle text-error" aria-label="Delete expense">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-base-content/60">কোনো খরচ নেই</p>
                @endforelse
            </div>
            <div class="mt-4">
                {{ $expenses->links() }}
            </div>
        </x-card>
    </div>
</div>
@endsection
