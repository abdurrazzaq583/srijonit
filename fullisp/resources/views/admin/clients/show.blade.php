@extends('layouts.admin')

@section('title', 'Client Details - Hotspot Manager')

@section('content')
<div class="space-y-6">

    <x-page-header title="Client Details" subtitle="Viewing profile for {{ $client->username }}">
        <x-slot:actions>
            @if ($client->status !== 'active')
                <form method="POST" action="{{ route('admin.clients.enable', $client->id) }}">
                    @csrf
                    <x-btn type="submit" variant="success">Enable</x-btn>
                </form>
            @endif

            @if ($client->status === 'active')
                <form method="POST" action="{{ route('admin.clients.disable', $client->id) }}">
                    @csrf
                    <x-btn type="submit" variant="warning">Disable</x-btn>
                </form>
                <form method="POST" action="{{ route('admin.clients.kick', $client->id) }}"
                      onsubmit="return confirm('Kick this client from active session?')">
                    @csrf
                    <x-btn type="submit" variant="warning" outline>Kick</x-btn>
                </form>
            @endif

            @if (in_array($client->registered_by, ['admin', 'self', 'self_registration']))
                <x-btn href="{{ route('admin.payments.recharge', ['client_id' => $client->id]) }}" variant="success">Recharge</x-btn>
            @endif

            <x-btn href="{{ route('admin.clients.edit', $client->id) }}" variant="neutral">Edit</x-btn>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            <x-card :pad="true">
                <div class="mb-6 flex items-center gap-4">
                    <div class="avatar placeholder">
                        <div class="w-16 rounded-2xl bg-gradient-to-br from-primary to-secondary text-2xl font-bold text-primary-content ring-2 ring-base-300">
                            <span>{{ strtoupper(substr($client->username, 0, 1)) }}</span>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-xl font-bold">{{ $client->full_name ?? $client->username }}</h2>
                        <p class="text-sm text-base-content/60">{{ $client->username }}</p>
                    </div>
                </div>

                @php
                    $displayStatus = $client->status;
                    if ($displayStatus === 'active' && $client->isExpired()) {
                        $displayStatus = 'expired';
                    }
                @endphp
                @if ($displayStatus === 'active')
                    <x-badge variant="success" soft><span class="mr-1 inline-block h-2 w-2 animate-pulse rounded-full bg-success"></span>Active</x-badge>
                @elseif ($displayStatus === 'expired')
                    <x-badge variant="warning" soft>Expired</x-badge>
                @elseif ($displayStatus === 'disabled')
                    <x-badge variant="error" soft>Disabled</x-badge>
                @else
                    <x-badge variant="neutral" soft>Inactive</x-badge>
                @endif
            </x-card>

            @if ($client->photo || $client->nid_photo)
                <x-card title="Documents">
                    <div class="grid grid-cols-2 gap-4">
                        @if ($client->photo)
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($client->photo) }}" target="_blank" class="group">
                                <div class="aspect-square overflow-hidden rounded-xl border border-base-300 bg-base-200 transition group-hover:border-primary/50">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($client->photo) }}" alt="Profile photo" class="h-full w-full object-cover">
                                </div>
                                <p class="mt-2 text-center text-xs text-base-content/60">Profile Photo</p>
                            </a>
                        @endif
                        @if ($client->nid_photo)
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($client->nid_photo) }}" target="_blank" class="group">
                                <div class="aspect-square overflow-hidden rounded-xl border border-base-300 bg-base-200 transition group-hover:border-primary/50">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($client->nid_photo) }}" alt="NID photo" class="h-full w-full object-cover">
                                </div>
                                <p class="mt-2 text-center text-xs text-base-content/60">NID Photo</p>
                            </a>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card title="Information">
                <dl class="divide-y divide-base-200">
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">ID</dt>
                        <dd class="font-mono text-sm">#{{ $client->id }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Phone</dt>
                        <dd class="text-sm">{{ $client->phone ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">NID</dt>
                        <dd class="text-sm">{{ $client->nid ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Email</dt>
                        <dd class="text-sm">{{ $client->email ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Package</dt>
                        <dd class="text-sm">{{ $client->package->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Router</dt>
                        <dd class="text-sm">{{ $client->router->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Balance</dt>
                        <dd class="text-sm font-medium">&#2547;{{ number_format($client->balance ?? 0, 2) }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Expire</dt>
                        <dd class="text-sm {{ $client->expire_at?->isPast() ? 'text-error' : '' }}">
                            {{ $client->expire_at?->format('M d, Y H:i') ?? '-' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Monthly Billing</dt>
                        <dd class="text-sm">{{ $client->billing_date?->format('M d') ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-sm text-base-content/60">Created</dt>
                        <dd class="text-sm">{{ $client->created_at->format('M d, Y') }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <div class="space-y-6 lg:col-span-2">
            @include('admin.clients._services')

            @if ($client->status === 'active' && ($client->session ?? null))
                <x-card title="Active Session" subtitle="Live MikroTik session data">
                    <div class="mb-4 flex items-center gap-2">
                        <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-success"></span>
                        <span class="text-sm font-medium text-success">Connected</span>
                    </div>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">IP Address</p>
                            <p class="font-mono text-sm">{{ $client->session->ip_address ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">MAC Address</p>
                            <p class="font-mono text-sm">{{ $client->session->mac_address ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Data Up</p>
                            <p class="text-sm">{{ $client->session->bytes_in ?? '0 B' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Data Down</p>
                            <p class="text-sm">{{ $client->session->bytes_out ?? '0 B' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Uptime</p>
                            <p class="text-sm">{{ $client->session->uptime ?? '-' }}</p>
                        </div>
                        <div class="rounded-xl bg-base-200 p-4">
                            <p class="mb-1 text-xs text-base-content/60">Connected At</p>
                            <p class="text-sm">{{ $client->session->connected_at?->diffForHumans() ?? '-' }}</p>
                        </div>
                    </div>
                </x-card>
            @endif

            <x-card title="Transaction History" :pad="false">
                <x-table :wrap="false">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($client->transactions ?? [] as $transaction)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-base-content/60">
                                    {{ $transaction->created_at->format('M d, Y H:i') }}
                                </td>
                                <td>
                                    @if ($transaction->type === 'recharge')
                                        <x-badge variant="success" soft>{{ ucfirst($transaction->type) }}</x-badge>
                                    @elseif ($transaction->type === 'package')
                                        <x-badge variant="info" soft>{{ ucfirst($transaction->type) }}</x-badge>
                                    @elseif ($transaction->type === 'voucher')
                                        <x-badge variant="secondary" soft>{{ ucfirst($transaction->type) }}</x-badge>
                                    @else
                                        <x-badge variant="warning" soft>{{ ucfirst($transaction->type) }}</x-badge>
                                    @endif
                                </td>
                                <td class="text-sm">{{ $transaction->description ?? '-' }}</td>
                                <td class="text-right">
                                    <span class="text-sm font-medium {{ ($transaction->amount ?? 0) >= 0 ? 'text-success' : 'text-error' }}">
                                        {{ ($transaction->amount ?? 0) >= 0 ? '+' : '' }}&#2547;{{ number_format(abs($transaction->amount ?? 0), 2) }}
                                    </span>
                                </td>
                                <td class="text-right text-sm text-base-content/60">
                                    &#2547;{{ number_format($transaction->balance_after ?? 0, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center">
                                    <x-empty title="No transactions yet" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-table>
            </x-card>
        </div>
    </div>
</div>
@endsection