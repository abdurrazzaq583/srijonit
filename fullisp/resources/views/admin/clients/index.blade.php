@extends('layouts.admin')

@section('title', 'Clients - Hotspot Manager')

@section('content')
<div class="space-y-6" x-data="clientManager()">

    <x-page-header title="{{ $type ?? 'Clients Management' }}" subtitle="View, manage, recharge, and control all hotspot users">
        <x-slot:actions>
            @if ($type)
                <x-btn href="{{ route('admin.clients.index') }}" variant="neutral" outline>All Clients</x-btn>
            @endif
            @if (request('registered_by') === 'admin')
                <x-btn href="{{ route('admin.clients.create', ['type' => 'fix']) }}">Add Fix Client</x-btn>
            @else
                <x-btn href="{{ route('admin.clients.create') }}">Add Client</x-btn>
            @endif
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('admin.clients.index') }}"
        class="flex flex-nowrap items-center gap-2 overflow-x-auto rounded-box border border-base-300 bg-base-100 px-3 py-2 shadow-sm">
        <div class="min-w-[12rem] max-w-md flex-1">
            <x-input type="text" name="search" value="{{ request('search') }}" placeholder="Search user, ID, phone, voucher..." size="sm" />
        </div>
        <div class="w-36 shrink-0">
            <x-select name="status" size="sm">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                <option value="expired" @selected(request('status') === 'expired')>Expired</option>
            </x-select>
        </div>
        <div class="w-36 shrink-0">
            <x-select name="registered_by" size="sm">
                <option value="">All Types</option>
                <option value="admin" @selected(request('registered_by') === 'admin')>Fixt Client</option>
                <option value="voucher" @selected(request('registered_by') === 'voucher')>Voucher</option>
                <option value="self" @selected(in_array(request('registered_by'), ['self', 'self_registration']))>Self-Reg</option>
            </x-select>
        </div>
        @if (isset($routers) && $routers->count() > 1)
            <div class="w-36 shrink-0">
                <x-select name="router_id" size="sm">
                    <option value="">All Routers</option>
                    @foreach ($routers as $r)
                        <option value="{{ $r->id }}" @selected((string) request('router_id') === (string) $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-select>
            </div>
        @endif
        <label class="flex shrink-0 items-center gap-1.5 text-xs text-base-content/70">
            <span class="whitespace-nowrap">Per Page</span>
            <span class="inline-block w-20">
                <x-select name="per_page" size="sm" onchange="this.form.submit()">
                    @foreach ([100, 200, 300, 500, 1000, 3000, 5000] as $pp)
                        <option value="{{ $pp }}" @selected((string) ($perPageValue ?? '100') === (string) $pp)>{{ $pp }}</option>
                    @endforeach
                    <option value="all" @selected(($perPageValue ?? '100') === 'all')>All</option>
                </x-select>
            </span>
        </label>
        <div class="ms-auto flex shrink-0 gap-2">
            <x-btn type="submit" size="sm">Filter</x-btn>
            @if (request('search') || request('status') || request('registered_by') || request('router_id'))
                <x-btn href="{{ route('admin.clients.index') }}" variant="neutral" outline size="sm">Reset</x-btn>
            @endif
        </div>
    </form>

    <div x-show="selected.length > 0" x-cloak x-transition
        class="sticky top-[72px] z-20 flex flex-wrap items-center gap-3 rounded-box border border-base-300 bg-base-100/95 px-4 py-3 shadow-lg backdrop-blur">
        <span class="text-sm font-semibold">
            <span class="mr-1 inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-primary px-1.5 text-xs text-primary-content" x-text="selected.length"></span>
            selected
        </span>
        <div class="h-6 w-px bg-base-300"></div>
        <x-btn type="button" size="sm" variant="secondary" @click="bulkAction('refresh')">MAC Fresh</x-btn>
        <x-btn type="button" size="sm" variant="success" @click="bulkAction('active')">Active</x-btn>
        <x-btn type="button" size="sm" variant="neutral" @click="bulkAction('inactive')">Inactive</x-btn>
        <x-btn type="button" size="sm" variant="error" @click="bulkDeleteConfirm()">Delete</x-btn>
        <x-btn type="button" size="sm" variant="ghost" class="ml-auto" @click="selected = []">Clear</x-btn>
    </div>

    <x-card :pad="false">
        <x-table :wrap="false">
            <thead>
                <tr>
                    <th>
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" :checked="allSelected" @change="toggleSelectAll"
                                class="checkbox checkbox-primary checkbox-sm">
                            ID
                        </label>
                    </th>
                    <th>User Details</th>
                    <th>Phone</th>
                    <th>Package</th>
                    <th>Payment</th>
                    <th>Billing</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clients as $client)
                    @php
                        $pageOffset = ($clients->currentPage() - 1) * $clients->perPage();
                        $rowNumber = 1000 + $pageOffset + $loop->iteration;

                        $isOnline = (bool) $client->activeSession;
                        $isEnabled = (bool) $client->is_active && $client->status === 'active';
                        $bill = (float) ($client->sellingPackage?->price ?? $client->package?->price ?? 0);
                        $balance = (float) ($client->balance ?? 0);
                        $due = max(0, $bill - $balance);
                        $voucherPrice = (float) ($client->voucher?->price ?: ($client->sellingPackage?->price ?? 0));
                        $rechargeAmount = (float) ($client->sellingPackage?->price ?? $client->package?->price ?? 0);

                        if ($client->registered_by === 'admin') {
                            $isPaid = ($bill > 0 && $balance >= $bill) || ($bill == 0 && $client->status === 'active');
                        } else {
                            $isPaid = true;
                        }

                        $displayStatus = $client->isExpired() ? 'expired' : $client->status;
                    @endphp
                    <tr class="align-middle" id="client-row-{{ $client->id }}">
                        <td>
                            <div class="flex flex-col items-center gap-1">
                                <input type="checkbox" value="{{ $client->id }}" @change="toggleSelect({{ $client->id }})"
                                    :checked="selected.includes({{ $client->id }})"
                                    class="checkbox checkbox-primary checkbox-sm">
                                @if ($isOnline)
                                    <span class="tooltip" data-tip="Online">
                                        <span class="relative flex h-4 w-4">
                                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success opacity-75"></span>
                                            <span class="relative inline-flex h-4 w-4 rounded-full bg-success"></span>
                                        </span>
                                    </span>
                                @else
                                    <span class="tooltip" data-tip="Offline">
                                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-base-content/30"></span>
                                    </span>
                                @endif
                                <span class="badge badge-outline badge-sm font-mono">{{ $rowNumber }}</span>
                            </div>
                        </td>

                        <td>
                            <div class="flex items-center gap-1.5 font-semibold">{{ $client->username }}</div>
                            @if ($client->registered_by === 'admin')
                                @if ($client->full_name)
                                    <div class="text-xs text-base-content/70">{{ $client->full_name }}</div>
                                @endif
                                @if ($client->phone)
                                    <div class="font-mono text-[11px] text-base-content/50">Pass: {{ $client->phone }}</div>
                                @endif
                            @elseif (in_array($client->registered_by, ['self', 'self_registration']))
                                <div class="font-mono text-[11px] text-base-content/50">Pass: {{ $client->phone ?? 'Mobile No' }}</div>
                            @elseif ($client->registered_by === 'voucher')
                                @if ($client->voucher?->code)
                                    <div class="font-mono text-[11px] font-medium text-success">Voucher: {{ $client->voucher->code }}</div>
                                @endif
                            @endif
                        </td>

                        <td>
                            @if ($client->phone)
                                <a href="tel:{{ $client->phone }}" class="font-mono text-xs hover:text-primary">{{ $client->phone }}</a>
                            @else
                                <span class="text-xs text-base-content/40">-</span>
                            @endif
                            <div class="mt-1">
                                @if ($client->registered_by === 'admin')
                                    <x-badge variant="info" soft>Fixt Client</x-badge>
                                @elseif (in_array($client->registered_by, ['self', 'self_registration']))
                                    <x-badge variant="secondary" soft>Self-Reg</x-badge>
                                @else
                                    <x-badge variant="success" soft>Voucher</x-badge>
                                @endif
                            </div>
                        </td>

                        <td>
                            <div class="text-xs font-medium">{{ $client->sellingPackage?->name ?? $client->package?->name ?? 'No Package' }}</div>
                            @php
                                $mainPkg = $client->sellingPackage?->basePackage?->name ?? $client->package?->name;
                            @endphp
                            @if ($mainPkg && $mainPkg !== ($client->sellingPackage?->name))
                                <div class="text-[10px] text-base-content/50">Main: {{ $mainPkg }}</div>
                            @endif
                        </td>

                        <td>
                            <div class="space-y-0.5">
                                @if ($isPaid)
                                    <x-badge variant="success" size="xs">PAID</x-badge>
                                @else
                                    <x-badge variant="error" size="xs">UNPAID</x-badge>
                                @endif
                                @if ($client->registered_by === 'admin')
                                    <div class="font-mono text-[11px]">Bill: &#2547;{{ number_format($bill) }}</div>
                                    <div class="font-mono text-[10px] text-base-content/50">Bal: &#2547;{{ number_format($balance) }}</div>
                                    @if ($due > 0)
                                        <div class="font-mono text-[10px] font-semibold text-error">Due: &#2547;{{ number_format($due) }}</div>
                                    @endif
                                @else
                                    <div class="font-mono text-[11px] font-semibold">&#2547;{{ number_format($client->registered_by === 'voucher' ? $voucherPrice : $rechargeAmount) }}</div>
                                @endif
                            </div>
                        </td>

                        <td>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($displayStatus === 'active')
                                        <x-badge variant="success" soft size="xs"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-success"></span>Active</x-badge>
                                    @elseif ($displayStatus === 'expired')
                                        <x-badge variant="warning" soft size="xs"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-warning"></span>Expired</x-badge>
                                    @elseif ($displayStatus === 'disabled')
                                        <x-badge variant="error" soft size="xs"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-error"></span>Disabled</x-badge>
                                    @else
                                        <x-badge variant="neutral" soft size="xs"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-base-content/40"></span>Inactive</x-badge>
                                    @endif
                                    @if ($isEnabled)
                                        <x-badge variant="success" size="xs">Enabled</x-badge>
                                    @else
                                        <x-badge variant="neutral" size="xs">Disabled</x-badge>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] {{ $client->isExpired() ? 'font-semibold text-error' : 'text-base-content/70' }}">
                                    {{ $client->expire_at ? $client->expire_at->format('d/m/Y h:i A') : 'No Expiry' }}
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="flex flex-wrap items-center justify-center gap-0.5">
                                <a href="{{ route('admin.clients.show', $client->id) }}" class="btn btn-ghost btn-xs btn-square" title="View Profile">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </a>

                                @if ($client->registered_by === 'admin')
                                    <a href="{{ route('admin.clients.edit', $client->id) }}" class="btn btn-ghost btn-xs btn-square text-warning" title="Edit Client">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                        </svg>
                                    </a>
                                    <a href="{{ route('admin.payments.recharge', ['client_id' => $client->id]) }}" class="btn btn-ghost btn-xs btn-square text-info" title="Recharge Balance">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>
                                            <path d="M6 12h.01M18 12h.01"/>
                                        </svg>
                                    </a>
                                @endif

                                @if ($client->status === 'active' && $client->is_active)
                                    <button @click="toggleStatus({{ $client->id }}, 'disable')" class="btn btn-ghost btn-xs btn-square text-warning" title="Disable Client (Set Inactive)">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                    </button>
                                @else
                                    <button @click="toggleStatus({{ $client->id }}, 'enable')" class="btn btn-ghost btn-xs btn-square text-success" title="Enable Client (Set Active)">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                    </button>
                                @endif

                                @if ($isOnline)
                                    <button @click="kickClient({{ $client->id }})" class="btn btn-ghost btn-xs btn-square text-warning" title="Kick Offline">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    </button>
                                @endif

                                <button @click="refreshClient({{ $client->id }})" class="btn btn-ghost btn-xs btn-square text-secondary" title="Fresh Reset">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36L21 8"/><path d="M21 3v5h-5"/></svg>
                                </button>

                                <button @click="openDelete({{ $client->id }}, '{{ $client->username }}')" class="btn btn-ghost btn-xs btn-square text-error" title="Delete Client">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-14 text-center">
                            <x-empty title="No clients found">
                                <a href="{{ request('registered_by') === 'admin' ? route('admin.clients.create', ['type' => 'fix']) : route('admin.clients.create') }}" class="link link-primary">Add your first client</a>
                            </x-empty>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>

        @if ($clients->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-base-300 px-4 py-3">
                <p class="text-sm text-base-content/60">
                    Showing {{ $clients->firstItem() }}–{{ $clients->lastItem() }} of {{ $clients->total() }}
                </p>
                @if ($clients->hasPages())
                    <div>{{ $clients->withQueryString()->links() }}</div>
                @endif
            </div>
        @endif
    </x-card>

    <div class="modal" :class="deleteOpen && 'modal-open'">
        <div class="modal-backdrop" @click="closeDelete()"></div>
        <div class="modal-box">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold">Delete Client</h3>
                <button class="btn btn-circle btn-ghost btn-sm" @click="closeDelete()">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="deleteUrl" x-ref="deleteForm" class="mt-4">
                @csrf
                @method('DELETE')
                <p class="text-sm">
                    Are you sure you want to delete client
                    <span class="font-semibold" x-text="deleteUsername"></span>?
                </p>
                <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-box border border-base-300 bg-base-200 p-3">
                    <input type="checkbox" name="delete_from_mikrotik" value="1" x-model="deleteFromMikroTik" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                    <span class="text-sm">
                        <span class="block font-medium">MikroTik থেকেও ডিলিট করুন</span>
                        <span class="block text-xs text-base-content/60">টিক দিলে এই ইউজারটি রাউটারের Hotspot থেকে-ও সরানো হবে।</span>
                    </span>
                </label>
                <div class="mt-5 flex justify-end gap-2">
                    <x-btn type="button" variant="neutral" outline @click="closeDelete()">Cancel</x-btn>
                    <x-btn type="button" variant="error" @click="confirmDelete()">Delete</x-btn>
                </div>
            </form>
        </div>
    </div>

    <div x-show="loading" x-cloak class="fixed bottom-4 right-4 z-50">
        <div class="flex items-center gap-2 rounded-xl border border-base-300 bg-base-100 px-4 py-2 shadow-lg">
            <span class="loading loading-spinner loading-sm text-primary"></span>
            <span class="text-sm">Processing...</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function clientManager() {
    return {
        loading: false,

        selected: [],
        pageIds: @json($clients->pluck('id')->map(fn($id) => (int) $id)->values()),

        get allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selected.includes(id));
        },

        toggleSelect(id) {
            const idx = this.selected.indexOf(id);
            if (idx >= 0) {
                this.selected.splice(idx, 1);
            } else {
                this.selected.push(id);
            }
        },

        toggleSelectAll() {
            if (this.allSelected) {
                this.selected = this.selected.filter(id => !this.pageIds.includes(id));
            } else {
                const merged = [...this.selected];
                this.pageIds.forEach(id => {
                    if (!merged.includes(id)) merged.push(id);
                });
                this.selected = merged;
            }
        },

        async bulkAction(action) {
            if (this.selected.length === 0) {
                alert('Please select at least one client');
                return;
            }

            const labels = {
                refresh: 'MAC Fresh reset',
                active: 'activate',
                inactive: 'deactivate',
                delete: 'delete',
            };

            if (!confirm(`Are you sure you want to ${labels[action]} ${this.selected.length} selected client(s)?`)) return;

            this.loading = true;
            try {
                const response = await fetch(`/admin/clients/bulk`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ action, ids: this.selected }),
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Bulk operation failed');
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred. Please try again.');
            } finally {
                this.loading = false;
            }
        },

        bulkDeleteConfirm() {
            if (this.selected.length === 0) {
                alert('Please select at least one client');
                return;
            }
            if (!confirm(`Are you sure you want to delete ${this.selected.length} selected client(s)?\n\nThis will also remove them from MikroTik.`)) return;
            this.bulkAction('delete');
        },

        deleteOpen: false,
        deleteId: null,
        deleteUsername: '',
        deleteFromMikroTik: false,
        deleteUrl: '',

        openDelete(clientId, username) {
            this.deleteId = clientId;
            this.deleteUsername = username;
            this.deleteFromMikroTik = false;
            this.deleteUrl = `/admin/clients/${clientId}`;
            this.deleteOpen = true;
        },

        closeDelete() {
            this.deleteOpen = false;
        },

        confirmDelete() {
            const form = this.$refs.deleteForm;
            if (form) form.submit();
        },

        async toggleStatus(clientId, action) {
            const verb = action === 'enable' ? 'activate and enable' : 'deactivate and disable';
            if (!confirm(`Are you sure you want to ${verb} this client?`)) return;

            this.loading = true;
            try {
                const response = await fetch(`/admin/clients/${clientId}/${action}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (response.ok) {
                    window.location.reload();
                } else {
                    alert(data.message || `Failed to ${action} client`);
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred. Please try again.');
            } finally {
                this.loading = false;
            }
        },

        async kickClient(clientId) {
            if (!confirm('Are you sure you want to disconnect (kick) this client from the router?')) return;

            this.loading = true;
            try {
                const response = await fetch(`/admin/clients/${clientId}/kick`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (response.ok) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to kick client');
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred. Please try again.');
            } finally {
                this.loading = false;
            }
        },

        async refreshClient(clientId) {
            if (!confirm('Fresh reset করবেন?\n\nThe user এর সব active session, cookie, host ও MAC/IP binding MikroTik থেকে মুছে যাবে।\nUsername ও Password থাকবে।')) return;

            this.loading = true;
            try {
                const response = await fetch(`/admin/clients/${clientId}/refresh`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    alert('Fresh reset সম্পন্ন হয়েছে।');
                    window.location.reload();
                } else {
                    alert(data.message || 'Fresh reset fail হয়েছে');
                }
            } catch (error) {
                console.error(error);
                alert('An error occurred. Please try again.');
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endpush