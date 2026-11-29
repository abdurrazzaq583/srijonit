@extends('layouts.reseller')
@section('title', 'Vouchers - Reseller Panel')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-white">Vouchers</h1>
    <a href="{{ route('reseller.vouchers.generateForm') }}" class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Generate Vouchers</a>
</div>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-700/50">
                <th class="px-4 py-3 text-left text-gray-400">Code</th>
                <th class="px-4 py-3 text-left text-gray-400">Package</th>
                <th class="px-4 py-3 text-right text-gray-400">Price</th>
                <th class="px-4 py-3 text-center text-gray-400">Status</th>
                <th class="px-4 py-3 text-left text-gray-400">Created</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($vouchers as $v)
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-white font-mono text-xs">{{ $v->voucher_code }}</td>
                    <td class="px-4 py-3 text-gray-300">{{ $v->sellingPackage->name ?? $v->package->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-right text-gray-300">৳{{ number_format($v->price, 2) }}</td>
                    <td class="px-4 py-3 text-center">
                        @php
                        $colors = ['available' => 'bg-emerald-500/10 text-emerald-400', 'used' => 'bg-blue-500/10 text-blue-400', 'expired' => 'bg-gray-600/30 text-gray-400', 'disabled' => 'bg-red-500/10 text-red-400'];
                        @endphp
                        <span class="text-xs px-2 py-1 rounded-full {{ $colors[$v->status] ?? '' }}">{{ $v->status }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-sm">{{ $v->created_at->format('d M Y') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No vouchers yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $vouchers->withQueryString()->links() }}</div>
@endsection
