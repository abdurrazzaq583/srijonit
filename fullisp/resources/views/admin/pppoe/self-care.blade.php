@extends('layouts.admin')

@section('title', 'PPPoE Self Care Portal')

@section('content')
<div class="space-y-6" x-data="{ tab: 'settings' }">
    <x-page-header title="PPPoE Self Care Portal" subtitle="Per-content permissions, portal notice & support inbox for the client mobile app">
        <x-slot:actions>
            <x-btn href="{{ route('selfcare.login') }}" variant="neutral" outline target="_blank" rel="noopener">Open client portal</x-btn>
        </x-slot:actions>
    </x-page-header>

    <x-tabs>
        <button type="button" role="tab" class="tab" :class="tab === 'settings' && 'tab-active'" @click="tab = 'settings'">Portal Settings</button>
        <button type="button" role="tab" class="tab" :class="tab === 'tickets' && 'tab-active'" @click="tab = 'tickets'">
            Support Tickets
            @if ($tickets->where('status', \App\Models\PppoeSupportTicket::STATUS_OPEN)->count() > 0)
                <span class="badge badge-primary badge-sm ml-1">{{ $tickets->where('status', \App\Models\PppoeSupportTicket::STATUS_OPEN)->count() }}</span>
            @endif
        </button>
        <button type="button" role="tab" class="tab" :class="tab === 'requests' && 'tab-active'" @click="tab = 'requests'">
            Client Requests
            @if ($requests->where('status', \App\Models\PppoeSelfCareRequest::STATUS_PENDING)->count() > 0)
                <span class="badge badge-warning badge-sm ml-1">{{ $requests->where('status', \App\Models\PppoeSelfCareRequest::STATUS_PENDING)->count() }}</span>
            @endif
        </button>
    </x-tabs>

    <div x-show="tab === 'settings'" x-cloak>
        <form method="POST" action="{{ route('admin.pppoe.self-care.update') }}" class="space-y-6">
            @csrf

            <x-card title="Portal Status" subtitle="Master switch for the /selfcare client login & app">
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-box border border-base-300 bg-base-200 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-base-content">Self-care portal enabled</p>
                        <p class="text-xs text-base-content/60">Off = every client sees the "contact your ISP" disabled screen. Portal URL:
                            <span class="font-mono text-primary">{{ route('selfcare.login') }}</span>
                        </p>
                    </div>
                    <input type="hidden" name="selfcare_enabled" value="0">
                    <x-switch name="selfcare_enabled" value="1" :checked="old('selfcare_enabled', \App\Support\SelfCareSettings::enabled() ? '1' : '0') === '1'" />
                </div>
            </x-card>

            <x-card title="Notice, Support & Brand Content" subtitle="Shown inside the client app (News modal & login screen)">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-field label="Notice Title">
                        <x-input type="text" name="selfcare_notice_title" maxlength="150" value="{{ old('selfcare_notice_title', \App\Support\SelfCareSettings::noticeTitle()) }}" />
                        @error('selfcare_notice_title')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </x-field>

                    <x-field label="Support Phone">
                        <x-input type="text" name="selfcare_support_phone" maxlength="30" value="{{ old('selfcare_support_phone', \App\Support\SelfCareSettings::supportPhone()) }}" placeholder="+8801..." />
                        @error('selfcare_support_phone')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </x-field>

                    <x-field label="App Tagline">
                        <x-input type="text" name="selfcare_tagline" maxlength="100" value="{{ old('selfcare_tagline', \App\Models\Setting::get('selfcare_tagline', '')) }}" />
                        @error('selfcare_tagline')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </x-field>

                    <x-field label="Address Line">
                        <x-input type="text" name="selfcare_address" maxlength="255" value="{{ old('selfcare_address', \App\Models\Setting::get('selfcare_address', '')) }}" />
                        @error('selfcare_address')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                    </x-field>

                    <div class="sm:col-span-2">
                        <x-field label="Notice Body" hint="News & Event modal er bishoy">
                            <x-textarea name="selfcare_notice_body" rows="4" maxlength="2000">{{ old('selfcare_notice_body', \App\Support\SelfCareSettings::noticeBody()) }}</x-textarea>
                            @error('selfcare_notice_body')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                        </x-field>
                    </div>
                </div>
            </x-card>

            @php
                $schemaGroups = [];
                foreach ($schema as $item) {
                    $schemaGroups[$item['group']][] = $item;
                }
            @endphp

            @foreach ($schemaGroups as $group => $items)
                <x-card title="{{ $group }} Content" subtitle="Switch off to hide this block from the client app">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($items as $item)
                            <label class="flex cursor-pointer items-start justify-between gap-4 rounded-box border border-base-300 bg-base-100 px-4 py-3 transition hover:border-primary/50">
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-base-content">{{ $item['label'] }}</span>
                                    <span class="block text-xs text-base-content/60">{{ $item['hint'] }}</span>
                                </span>
                                <input type="hidden" name="selfcare_{{ $item['key'] }}" value="0">
                                <input type="checkbox" name="selfcare_{{ $item['key'] }}" value="1" class="switch switch-primary mt-1 shrink-0"
                                    @checked(old('selfcare_'.$item['key'], $flags[$item['key']] ? '1' : '0') === '1')>
                            </label>
                        @endforeach
                    </div>
                </x-card>
            @endforeach

            <div class="flex justify-end">
                <x-btn type="submit">Save Self-Care Settings</x-btn>
            </div>
        </form>
    </div>

    <div x-show="tab === 'tickets'" x-cloak>
        <x-card title="Support Tickets" subtitle="Latest 50 tickets raised from the client app" :pad="false">
            @if ($tickets->isEmpty())
                <x-empty title="No support tickets yet">Clients' tickets from the app will appear here.</x-empty>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Subject &amp; Message</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr class="align-top">
                                    <td class="font-mono text-xs">{{ $ticket->id }}</td>
                                    <td class="whitespace-nowrap text-sm">
                                        <span class="font-semibold">{{ $ticket->pppoeUser?->username ?? '—' }}</span>
                                        @if ($ticket->pppoeUser?->profile()->exists())
                                            <span class="block text-xs text-base-content/60">{{ $ticket->pppoeUser->profile()->value('name') }}</span>
                                        @endif
                                        <span class="block text-xs text-base-content/40">{{ $ticket->created_at?->diffForHumans() }}</span>
                                    </td>
                                    <td class="min-w-64 max-w-96">
                                        <span class="block text-sm font-semibold">{{ $ticket->subject }}</span>
                                        <span class="block text-xs text-base-content/70">{{ $ticket->message }}</span>
                                        @if ($ticket->admin_reply)
                                            <div class="mt-2 rounded-box bg-success/10 px-3 py-2 text-xs">
                                                <span class="font-semibold text-success">Your reply:</span> {{ $ticket->admin_reply }}
                                                @if ($ticket->replied_at)<span class="text-base-content/50">&middot; {{ $ticket->replied_at->diffForHumans() }}</span>@endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($ticket->status === \App\Models\PppoeSupportTicket::STATUS_OPEN)
                                            <x-badge variant="warning" soft>Open</x-badge>
                                        @elseif ($ticket->status === \App\Models\PppoeSupportTicket::STATUS_REPLIED)
                                            <x-badge variant="info" soft>Replied</x-badge>
                                        @else
                                            <x-badge variant="neutral" soft>Closed</x-badge>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="flex flex-col items-end gap-2">
                                            @if ($ticket->status !== \App\Models\PppoeSupportTicket::STATUS_CLOSED)
                                                <form method="POST" action="{{ route('admin.pppoe.self-care.ticket.reply', $ticket) }}" class="w-72 space-y-1.5">
                                                    @csrf
                                                    <textarea name="admin_reply" rows="2" required maxlength="2000" placeholder="Type your reply..."
                                                        class="textarea textarea-xs w-full"></textarea>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="submit" class="btn btn-primary btn-xs">Send reply</button>
                                                    </div>
                                                </form>
                                                <form method="POST" action="{{ route('admin.pppoe.self-care.ticket.close', $ticket) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline btn-error btn-xs">Close ticket</button>
                                                </form>
                                            @else
                                                <span class="text-xs text-base-content/40">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    <div x-show="tab === 'requests'" x-cloak>
        <x-card title="Client Requests" subtitle="Package change & extend time requests (approve / reject records the decision)" :pad="false">
            @if ($requests->isEmpty())
                <x-empty title="No client requests yet">Change package / extend time requests from the app will appear here.</x-empty>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Type</th>
                                <th>Requested</th>
                                <th>Status</th>
                                <th class="text-right">Decision</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $pppoeRequest)
                                <tr class="align-top">
                                    <td class="font-mono text-xs">{{ $pppoeRequest->id }}</td>
                                    <td class="whitespace-nowrap text-sm">
                                        <span class="font-semibold">{{ $pppoeRequest->pppoeUser?->username ?? '—' }}</span>
                                        <span class="block text-xs text-base-content/40">{{ $pppoeRequest->created_at?->diffForHumans() }}</span>
                                    </td>
                                    <td>
                                        @if ($pppoeRequest->type === \App\Models\PppoeSelfCareRequest::TYPE_EXTEND_TIME)
                                            <x-badge variant="info" soft>{{ $pppoeRequest->typeLabel() }}</x-badge>
                                        @else
                                            <x-badge variant="primary" soft>{{ $pppoeRequest->typeLabel() }}</x-badge>
                                        @endif
                                    </td>
                                    <td class="text-sm">
                                        @if ($pppoeRequest->type === \App\Models\PppoeSelfCareRequest::TYPE_EXTEND_TIME)
                                            {{ $pppoeRequest->requested_days }} day(s)
                                        @else
                                            {{ $pppoeRequest->requested_value ?: '—' }}
                                        @endif
                                        @if ($pppoeRequest->message)
                                            <span class="block text-xs text-base-content/60">{{ $pppoeRequest->message }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($pppoeRequest->status === \App\Models\PppoeSelfCareRequest::STATUS_PENDING)
                                            <x-badge variant="warning" soft>Pending</x-badge>
                                        @elseif ($pppoeRequest->status === \App\Models\PppoeSelfCareRequest::STATUS_APPROVED)
                                            <x-badge variant="success" soft>Approved</x-badge>
                                        @else
                                            <x-badge variant="error" soft>Rejected</x-badge>
                                        @endif
                                        @if ($pppoeRequest->admin_note)
                                            <span class="mt-1 block max-w-52 text-xs text-base-content/60">{{ $pppoeRequest->admin_note }}</span>
                                        @endif
                                        @if ($pppoeRequest->decider)
                                            <span class="block text-xs text-base-content/40">by {{ $pppoeRequest->decider->full_name }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($pppoeRequest->status === \App\Models\PppoeSelfCareRequest::STATUS_PENDING)
                                            <form method="POST" action="{{ route('admin.pppoe.self-care.request.decide', $pppoeRequest) }}" class="ml-auto w-64 space-y-1.5">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <textarea name="admin_note" rows="2" maxlength="500" placeholder="Admin note (optional)..."
                                                    class="textarea textarea-xs w-full"></textarea>
                                                <div class="flex justify-end gap-2">
                                                    <button type="submit" class="btn btn-success btn-xs">Approve</button>
                                                    <button type="submit" class="btn btn-outline btn-error btn-xs"
                                                        onclick="this.form.decision.value='rejected'">Reject</button>
                                                </div>
                                            </form>
                                        @else
                                            <span class="text-xs text-base-content/40">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
