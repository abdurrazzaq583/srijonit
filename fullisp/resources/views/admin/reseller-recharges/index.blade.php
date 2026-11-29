@extends('layouts.admin')

@section('content')
<x-page-header title="Reseller Recharges" subtitle="bKash balance requests sent by top-level resellers.">
    <x-slot:actions>
        <x-btn href="{{ route('admin.resellers.index') }}" variant="neutral" outline>Resellers</x-btn>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
    <x-stat title="Pending" :value="$counts['pending']" :variant="$counts['pending'] > 0 ? 'warning' : null">
        <x-slot:desc>Waiting for admin approval</x-slot:desc>
    </x-stat>
    <x-stat title="Approved" :value="$counts['approved']" variant="success">
        <x-slot:desc>Credited to resellers</x-slot:desc>
    </x-stat>
    <x-stat title="Rejected" :value="$counts['rejected']" variant="error">
        <x-slot:desc>Declined requests</x-slot:desc>
    </x-stat>
</div>

<div class="mb-4 flex flex-wrap items-center gap-2">
    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.reseller-recharges.index', ['status' => $key]) }}"
           class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
    @endforeach
</div>

<x-table>
    <thead>
        <tr>
            <th>#</th>
            <th>Reseller</th>
            <th>Method</th>
            <th>Sender</th>
            <th>TrxID</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Current Balance</th>
            <th class="text-center">Status</th>
            <th>Requested</th>
            <th class="text-center">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($recharges as $recharge)
        <tr>
            <td class="text-xs text-base-content/60">#{{ $recharge->id }}</td>
            <td>
                <div class="font-medium">{{ $recharge->reseller?->full_name ?? '—' }}</div>
                <div class="text-xs text-base-content/60">{{ $recharge->reseller?->username }}</div>
                <div class="text-[11px] text-base-content/40">
                    {{ $recharge->approver_id ? 'approved via '.($recharge->approver?->full_name ?? 'reseller') : 'direct to ISP admin' }}
                </div>
            </td>
            <td class="text-xs">{{ $recharge->method }}</td>
            <td class="text-xs">{{ $recharge->sender }}</td>
            <td class="text-xs font-mono">{{ $recharge->trx_id }}</td>
            <td class="text-right font-semibold">৳{{ number_format((float) $recharge->amount, 2) }}</td>
            <td class="text-right text-xs">৳{{ number_format((float) ($recharge->reseller?->balance ?? 0), 2) }}</td>
            <td class="text-center">
                <x-badge :variant="['pending' => 'warning', 'approved' => 'success', 'rejected' => 'error'][$recharge->status] ?? 'neutral'" soft>
                    {{ ucfirst($recharge->status) }}
                </x-badge>
            </td>
            <td class="text-xs text-base-content/60">
                {{ $recharge->created_at?->format('d M Y, H:i') }}
                @if($recharge->approved_at)<div class="text-[11px]">Approved {{ $recharge->approved_at->format('d M, H:i') }}</div>@endif
            </td>
            <td class="text-center">
                @if($recharge->isPending())
                    <div class="flex flex-wrap items-center justify-center gap-1">
                        <form method="POST" action="{{ route('admin.reseller-recharges.approve', $recharge->id) }}">
                            @csrf
                            <x-btn type="submit" size="xs" variant="success">Approve</x-btn>
                        </form>
                        <form method="POST" action="{{ route('admin.reseller-recharges.reject', $recharge->id) }}" class="flex items-center gap-1">
                            @csrf
                            <x-input name="note" placeholder="Reason" size="xs" class="w-24" />
                            <x-btn type="submit" size="xs" variant="error" outline>Reject</x-btn>
                        </form>
                    </div>
                @else
                    <span class="text-xs text-base-content/40">—</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="10"><x-empty title="No recharge requests" hint="Requests sent by top-level resellers will appear here." /></td></tr>
        @endforelse
    </tbody>
</x-table>

<div class="mt-4">{{ $recharges->links() }}</div>
@endsection
