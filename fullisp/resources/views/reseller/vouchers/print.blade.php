@extends('layouts.reseller')
@section('title', 'Print Vouchers - Reseller Panel')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('reseller.vouchers.printList') }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
        <h1 class="text-2xl font-bold text-white">Batch: {{ $batchId }}</h1>
    </div>
    <button onclick="window.print()" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Print</button>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
    @foreach($vouchers as $v)
    <div class="bg-gray-800/50 border border-gray-700/50 rounded-xl p-4 print:bg-white print:border print:border-gray-300">
        <p class="text-xs text-gray-400 mb-1 print:text-gray-500">{{ $v->sellingPackage->name ?? $v->package->name ?? '' }}</p>
        <p class="text-white font-mono text-sm font-bold break-all print:text-black">{{ $v->voucher_code }}</p>
        <p class="text-gray-400 font-mono text-xs mt-1 print:text-gray-600">{{ $v->scratch_code }}</p>
    </div>
    @endforeach
</div>
@endsection
