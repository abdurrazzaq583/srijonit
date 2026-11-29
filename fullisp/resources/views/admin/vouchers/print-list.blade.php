@extends('layouts.admin')

@section('title', 'Print List - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Print List</h1>
            <p class="text-gray-400 text-sm mt-1">Generated vouchers ready for printing</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Batch</label>
                <select name="batch_id" class="px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    <option value="">All Batches</option>
                    @foreach($batches as $batch)
                        <option value="{{ $batch['batch_id'] }}" {{ request('batch_id') == $batch['batch_id'] ? 'selected' : '' }}>
                            {{ $batch['batch_id'] }} ({{ $batch['total'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-400 mb-1">Status</label>
                <select name="status" class="px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50">
                    <option value="">All</option>
                    <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>Available</option>
                    <option value="used" {{ request('status') == 'used' ? 'selected' : '' }}>Used</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded-lg transition-colors">Filter</button>
            <a href="{{ route('admin.vouchers.printList') }}" class="px-4 py-2 text-gray-400 hover:text-white text-sm transition-colors">Clear</a>
        </form>
    </div>

    {{-- Batch Quick Actions --}}
    @if(request('batch_id'))
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.vouchers.printPdf', request('batch_id')) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-purple-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-500/25 hover:from-blue-500 hover:to-purple-500 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                Download PDF
            </a>
            <a href="{{ route('admin.vouchers.print', request('batch_id')) }}"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-600 px-4 py-2.5 text-sm font-medium text-gray-300 hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Preview
            </a>
        </div>
    @endif

    {{-- Vouchers Table --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700/50">
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">#</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Voucher Code</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Scratch Code</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Package</th>
                        <th class="text-left py-3 px-4 text-gray-400 font-medium">Price</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Status</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Printed</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Type</th>
                        <th class="text-center py-3 px-4 text-gray-400 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse($vouchers as $voucher)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="py-3 px-4 text-gray-500 text-xs">{{ $voucher->id }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-white">{{ $voucher->voucher_code }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-gray-400">{{ $voucher->scratch_code }}</td>
                            <td class="py-3 px-4">
                                <span class="text-white text-xs">{{ $voucher->sellingPackage->name ?? $voucher->package->name ?? 'N/A' }}</span>
                            </td>
                            <td class="py-3 px-4 text-white text-xs">৳{{ number_format($voucher->price, 2) }}</td>
                            <td class="py-3 px-4 text-center">
                                @if($voucher->status === 'available')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Available</span>
                                @elseif($voucher->status === 'used')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">Used</span>
                                @elseif($voucher->status === 'expired')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-gray-500/10 text-gray-400 border border-gray-500/20">Expired</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-red-500/10 text-red-400 border border-red-500/20">Disabled</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($voucher->printed)
                                    <span class="text-emerald-400 text-xs font-medium">Yes ({{ $voucher->print_count }}x)</span>
                                @else
                                    <span class="text-gray-500 text-xs">No</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($voucher->price_type === 'wholesale')
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Wholesale</span>
                                @elseif($voucher->price_type === 'retail')
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">Retail</span>
                                @else
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20">Regular</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(!$voucher->printed && $voucher->status === 'available')
                                    <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher->id) }}" class="inline" onsubmit="return confirm('Delete this voucher?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-xs transition-colors">Delete</button>
                                    </form>
                                @else
                                    <span class="text-gray-600 text-xs">Protected</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <svg class="w-10 h-10 text-gray-600 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                                <p class="text-gray-500 text-sm">No vouchers in print list</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-700/50">
            {{ $vouchers->links() }}
        </div>
    </div>
</div>
@endsection
