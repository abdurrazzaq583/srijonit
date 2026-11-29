@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <x-page-header title="Vouchers" subtitle="Browse, verify and manage voucher codes">
        <x-slot:actions>
            @if(isset($currentBatch))
                <x-btn href="{{ route('admin.vouchers.print', $currentBatch) }}" target="_blank" variant="neutral" outline>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m0 0a48.159 48.159 0 0 1 8.5 0m-8.5 0V5.625a2.25 2.25 0 0 1 2.25-2.25h3.75a2.25 2.25 0 0 1 2.25 2.25v1.804"/></svg>
                    Print Batch
                </x-btn>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card pad>
        <form action="{{ route('admin.vouchers.index') }}" method="GET" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <x-field label="Status">
                <x-select name="status" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                    <option value="used" {{ request('status') === 'used' ? 'selected' : '' }}>Used</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                </x-select>
            </x-field>
            <x-field label="Batch">
                <x-select name="batch_id">
                    <option value="">All Batches</option>
                    @foreach($batches ?? [] as $batch)
                        <option value="{{ $batch['batch_id'] }}" {{ request('batch_id') === $batch['batch_id'] ? 'selected' : '' }}>
                            {{ $batch['batch_id'] }} ({{ $batch['available_count'] }} avail)
                        </option>
                    @endforeach
                </x-select>
            </x-field>
            <div class="sm:col-span-2">
                <x-field label="Search Code">
                    <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Voucher code" />
                </x-field>
            </div>
        </form>
    </x-card>

    <x-table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Package</th>
                <th>Price</th>
                <th>Batch</th>
                <th>Status</th>
                <th>Used By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($vouchers as $voucher)
                <tr>
                    <td><code class="rounded bg-base-200 px-2 py-0.5 font-mono text-sm">{{ $voucher->voucher_code }}</code></td>
                    <td>{{ $voucher->sellingPackage->name ?? $voucher->package->name ?? 'N/A' }}</td>
                    <td class="font-medium">৳{{ number_format($voucher->price, 2) }}</td>
                    <td class="text-base-content/60">{{ $voucher->batch_id ?? '—' }}</td>
                    <td>
                        @if($voucher->status === 'available')
                            <x-badge variant="success" soft>Available</x-badge>
                        @elseif($voucher->status === 'used')
                            <x-badge variant="neutral" soft>Used</x-badge>
                        @elseif($voucher->status === 'expired')
                            <x-badge variant="error" soft>Expired</x-badge>
                        @endif
                    </td>
                    <td class="text-base-content/60">{{ $voucher->usedBy->phone ?? '—' }}</td>
                    <td>
                        <div class="flex items-center gap-1">
                            <button onclick="verifyVoucher('{{ $voucher->voucher_code }}')" class="btn btn-ghost btn-xs">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                                Verify
                            </button>
                            @if(!$voucher->printed)
                                <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher->id) }}" class="inline" onsubmit="return confirm('Delete this voucher? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-xs text-error">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty title="No vouchers found">
                            <p>No vouchers match your filters.</p>
                        </x-empty>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-table>

    @if(method_exists($vouchers, 'links'))
        <div class="border-t border-base-300 px-4 py-3">
            {{ $vouchers->links() }}
        </div>
    @endif
</div>

<script>
    function verifyVoucher(code) {
        fetch('{{ url("admin/vouchers/verify") }}/' + code)
            .then(r => r.json())
            .then(data => {
                if (data.valid) {
                    alert('Voucher is VALID\nPackage: ' + (data.package_name || 'N/A') + '\nPrice: ৳' + (data.package_price || '') + '\nDuration: ' + (data.duration || ''));
                } else {
                    alert('Voucher is INVALID: ' + (data.message || 'Not found'));
                }
            })
            .catch(() => alert('Error verifying voucher'));
    }
</script>
@endsection
