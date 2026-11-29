@extends('layouts.reseller')
@section('title', 'Voucher Batches - Reseller Panel')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-white">Voucher Batches</h1>
    <a href="{{ route('reseller.vouchers.generateForm') }}" class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Generate</a>
</div>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-700/50">
                <th class="px-4 py-3 text-left text-gray-400">Batch ID</th>
                <th class="px-4 py-3 text-right text-gray-400">Count</th>
                <th class="px-4 py-3 text-center text-gray-400">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($batches as $b)
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-white font-mono text-xs">{{ $b->batch_id }}</td>
                    <td class="px-4 py-3 text-right text-gray-300">{{ $b->count }}</td>
                    <td class="px-4 py-3 text-center">
                        <a href="{{ route('reseller.vouchers.print', $b->batch_id) }}" class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white rounded-lg text-xs">Print</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="px-4 py-8 text-center text-gray-500">No batches yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $batches->links() }}</div>
@endsection
