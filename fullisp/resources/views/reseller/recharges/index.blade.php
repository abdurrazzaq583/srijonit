@extends('layouts.reseller')
@section('title', 'Recharge & Approvals - Reseller Panel')

@section('content')
<x-page-header title="Recharge & Approvals" subtitle="Send bKash recharge requests to your upline, approve your sub-resellers, or transfer balance directly.">
    <x-slot:actions>
        <x-btn href="{{ route('reseller.hierarchy.index') }}" variant="neutral" outline size="sm">Manage Users</x-btn>
    </x-slot:actions>
</x-page-header>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <x-stat title="My Balance" :value="'৳'.number_format((float) $reseller->balance, 2)" variant="success">
        <x-slot:desc>Credit limit ৳{{ number_format((float) $reseller->credit_limit, 2) }}</x-slot:desc>
    </x-stat>
    <x-stat title="Waiting For Me" :value="$pendingForMe" :variant="$pendingForMe > 0 ? 'warning' : null">
        <x-slot:desc>Sub-reseller requests</x-slot:desc>
    </x-stat>
    <x-stat title="My Pending" :value="$pendingSent" variant="info">
        <x-slot:desc>Awaiting approval</x-slot:desc>
    </x-stat>
    <x-stat title="Approver" :value="$approver?->full_name ?? 'ISP Admin'">
        <x-slot:desc>{{ $approver ? 'Parent reseller' : 'Requests go to admin panel' }}</x-slot:desc>
    </x-stat>
</div>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    <x-card title="Send Recharge Request" subtitle="bKash / Nagad / Rocket — your upline verifies the TrxID">
        <form method="POST" action="{{ route('reseller.recharges.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field label="Amount (৳)" required>
                    <x-input type="number" step="0.01" min="10" name="amount" value="{{ old('amount') }}" required placeholder="Minimum 10" />
                </x-field>
                <x-field label="Method">
                    <x-select name="method">
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Rocket">Rocket</option>
                        <option value="Bank">Bank</option>
                    </x-select>
                </x-field>
                <x-field label="Sender Number" required>
                    <x-input name="sender" value="{{ old('sender') }}" required placeholder="01XXXXXXXXX" />
                </x-field>
                <x-field label="Transaction ID" required>
                    <x-input name="trx_id" value="{{ old('trx_id') }}" required placeholder="e.g. 9F7A2C1B" />
                </x-field>
            </div>
            <x-field label="Notes">
                <x-input name="notes" value="{{ old('notes') }}" placeholder="Optional message for the approver" />
            </x-field>
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-base-content/60">
                    Request goes to
                    <span class="font-semibold">{{ $approver?->full_name ?? 'ISP Admin' }}</span>.
                </p>
                <x-btn type="submit" size="sm">Send Request</x-btn>
            </div>
        </form>
    </x-card>

    <x-card title="Direct Transfer to Sub-Reseller" subtitle="Instant — debits your balance and credits the child account">
        @if($children->isEmpty())
            <x-empty title="No sub-resellers" hint="Create a sub-reseller from Manage Users first." />
        @else
        <form method="POST" action="{{ route('reseller.recharges.transfer') }}" class="space-y-3">
            @csrf
            <x-field label="Sub-Reseller" required>
                <x-select name="reseller_id" required>
                    @foreach($children as $child)
                        <option value="{{ $child->id }}" @selected(old('reseller_id') == $child->id)>
                            {{ $child->full_name }} ({{ $child->username }}) — ৳{{ number_format((float) $child->balance, 2) }}
                        </option>
                    @endforeach
                </x-select>
            </x-field>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field label="Amount (৳)" required>
                    <x-input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required />
                </x-field>
                <x-field label="Note">
                    <x-input name="note" placeholder="Optional note" />
                </x-field>
            </div>
            <div class="flex justify-end"><x-btn type="submit" size="sm" variant="neutral" outline>Transfer Now</x-btn></div>
        </form>
        @endif
    </x-card>
</div>

<x-card class="mt-4" title="Requests Waiting For My Approval" :subtitle="$pendingForMe.' pending'" flush>
    <div class="divide-y divide-base-300">
        @php $pendingRows = $pendingList; @endphp
        @forelse($pendingRows as $request)
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
            <div class="min-w-0">
                <p class="text-sm font-medium">
                    {{ $request->reseller?->full_name ?? 'Unknown' }}
                    <span class="text-xs font-normal text-base-content/60">({{ $request->reseller?->username }})</span>
                </p>
                <p class="text-xs text-base-content/60">
                    {{ $request->method }} · Sender {{ $request->sender }} · TrxID {{ $request->trx_id }}
                </p>
                <p class="text-[11px] text-base-content/40">{{ $request->created_at?->format('d M Y, H:i') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold">৳{{ number_format((float) $request->amount, 2) }}</span>
                <form method="POST" action="{{ route('reseller.recharges.approve', $request->id) }}">
                    @csrf
                    <x-btn type="submit" size="xs" variant="success">Approve</x-btn>
                </form>
                <form method="POST" action="{{ route('reseller.recharges.reject', $request->id) }}" class="flex items-center gap-1">
                    @csrf
                    <x-input name="note" placeholder="Reason" size="xs" class="w-28" />
                    <x-btn type="submit" size="xs" variant="error" outline>Reject</x-btn>
                </form>
            </div>
        </div>
        @empty
        <div class="px-5 py-8"><x-empty title="Nothing to approve" hint="Your sub-resellers have no pending recharge requests." /></div>
        @endforelse
    </div>
    @if($pendingForMe > $pendingRows->count())
        <div class="border-t border-base-300 px-5 py-3 text-xs text-base-content/60">
            Showing {{ $pendingRows->count() }} of {{ $pendingForMe }} pending requests.
        </div>
    @endif
</x-card>

<div class="mt-6 flex flex-wrap items-center gap-2">
    <h2 class="mr-2 text-lg font-semibold">Recharge History</h2>
    @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('reseller.recharges.index', ['status' => $key]) }}"
           class="btn btn-xs {{ request('status', 'all') === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
    @endforeach
</div>

<x-table class="mt-3">
    <thead>
        <tr>
            <th>#</th>
            <th>Account</th>
            <th>Method</th>
            <th>Sender / TrxID</th>
            <th class="text-right">Amount</th>
            <th>Approver</th>
            <th class="text-center">Status</th>
            <th>Date</th>
        </tr>
    </thead>
    <tbody>
        @forelse($history as $row)
        <tr>
            <td class="text-xs text-base-content/60">#{{ $row->id }}</td>
            <td>
                <div class="font-medium">{{ $row->reseller?->full_name ?? '—' }}</div>
                <div class="text-xs text-base-content/60">{{ $row->reseller?->username }}</div>
            </td>
            <td>{{ $row->method }}</td>
            <td class="text-xs">
                <div>{{ $row->sender }}</div>
                <div class="text-base-content/50">{{ $row->trx_id }}</div>
            </td>
            <td class="text-right font-medium">৳{{ number_format((float) $row->amount, 2) }}</td>
            <td class="text-xs">{{ $row->approver?->full_name ?? 'ISP Admin' }}</td>
            <td class="text-center">
                <x-badge :variant="['pending' => 'warning', 'approved' => 'success', 'rejected' => 'error'][$row->status] ?? 'neutral'" soft size="sm">
                    {{ ucfirst($row->status) }}
                </x-badge>
            </td>
            <td class="text-xs text-base-content/60">
                {{ $row->created_at?->format('d M Y, H:i') }}
                @if($row->approved_at)<div class="text-[11px]">Approved {{ $row->approved_at->format('d M, H:i') }}</div>@endif
            </td>
        </tr>
        @empty
        <tr><td colspan="8"><x-empty title="No recharge history yet" /></td></tr>
        @endforelse
    </tbody>
</x-table>

<div class="mt-4">{{ $history->links() }}</div>
@endsection
