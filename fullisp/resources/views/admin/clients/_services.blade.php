{{--
     Service switch: shows both subscriptions and lets an operator move the
     client between Hotspot and PPPoE. The switch is a recorded saga, so the
     outcome of every attempt is listed underneath.
--}}

@php
    $hotspotSub = $client->hotspotSubscription;
    $pppoeSub = $client->pppoeSubscription;
    $currentService = $client->subscriptions()
        ->where('is_active', true)
        ->whereIn('status', [\App\Models\Subscription::STATUS_ACTIVE, \App\Models\Subscription::STATUS_SWITCHING])
        ->orderByDesc('id')
        ->value('service_type');
    $targetService = $currentService === 'pppoe' ? 'hotspot' : 'pppoe';
    $recentSwitches = $client->serviceSwitches()->latest('id')->limit(8)->get();

    $serviceCards = [
        'hotspot' => ['label' => 'Hotspot', 'sub' => $hotspotSub],
        'pppoe' => ['label' => 'PPPoE', 'sub' => $pppoeSub],
    ];
@endphp

<x-card title="Services">
    @if ($currentService)
        <x-slot:actions><x-badge variant="info" soft>Currently on {{ strtoupper($currentService) }}</x-badge></x-slot:actions>
    @else
        <x-slot:actions><x-badge variant="neutral" soft>No active service</x-badge></x-slot:actions>
    @endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        @foreach ($serviceCards as $key => $info)
            @php
                $sub = $info['sub'];
                $isCurrent = $currentService === $key;
            @endphp
            <div class="rounded-xl border p-4 {{ $isCurrent ? 'border-primary/50 bg-primary/5' : 'border-base-300 bg-base-200/50' }}">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-sm font-semibold">{{ $info['label'] }}</p>
                    @if ($isCurrent)
                        <x-badge variant="primary" size="xs">Live</x-badge>
                    @endif
                </div>
                @if ($sub)
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-base-content/60">Status</span>
                            <span>{{ ucfirst($sub->status) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-base-content/60">Username</span>
                            <span class="font-mono">{{ $sub->username ?? '-' }}</span>
                        </div>
                        @if ($sub->isPppoe())
                            <div class="flex justify-between">
                                <span class="text-base-content/60">Remote address</span>
                                <span class="font-mono">{{ $sub->remote_address ?? '-' }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-base-content/60">Expires</span>
                            <span>{{ $sub->expires_at ? $sub->expires_at->format('M d, Y H:i') : '-' }}</span>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-base-content/50">No {{ $info['label'] }} subscription on record.</p>
                @endif
            </div>
        @endforeach
    </div>

    @if (! $client->router_id)
        <div class="rounded-xl border border-warning/30 bg-warning/10 p-3">
            <p class="text-xs text-warning">This client has no router assigned, so the service cannot be switched.</p>
        </div>
    @else
        <form method="POST" action="{{ route('admin.clients.serviceSwitch', $client->id) }}" class="space-y-4"
              onsubmit="return confirm('Switch this client to {{ strtoupper($targetService) }}? The current service will be removed from the router first.')">
            @csrf
            <input type="hidden" name="service_type" value="{{ $targetService }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-field label="New {{ strtoupper($targetService) }} password">
                    <x-input id="switch_password" name="password" type="text" autocomplete="off" placeholder="Leave blank to generate one" />
                    <p class="mt-1.5 text-xs text-base-content/50">Given to the client on {{ strtoupper($targetService) }}.</p>
                </x-field>
                <x-field label="Current password">
                    <x-input id="switch_current_password" name="current_password" type="text" autocomplete="off" placeholder="Required only to undo a failed switch" />
                    <p class="mt-1.5 text-xs text-base-content/50">Only needed so a failed switch can be rolled back.</p>
                </x-field>
            </div>

            <x-field label="Reason">
                <x-input id="switch_reason" name="reason" type="text" maxlength="255" placeholder="e.g. customer requested fibre upgrade" />
            </x-field>

            <div class="flex justify-end">
                <x-btn type="submit" variant="info">Switch to {{ strtoupper($targetService) }}</x-btn>
            </div>
        </form>
    @endif

    <div class="mt-6 border-t border-base-200 pt-6">
        <h4 class="mb-1 text-sm font-semibold">Re-issue password</h4>
        <p class="mb-4 text-xs text-base-content/50">
            Updates the login password, re-pushes it to the router and re-grants FreeRADIUS access.
            Use this when a switch was rolled back and the client still needs the old credentials restored.
            @if (! config('radius.enabled'))
                FreeRADIUS is currently disabled, so only the router and database will be updated.
            @endif
        </p>
        <form method="POST" action="{{ route('admin.clients.reissuePassword', $client->id) }}"
              onsubmit="return confirm('Issue a new password to this client? They must be given the new one.')">
            @csrf
            <div class="flex flex-col gap-3 sm:flex-row">
                <x-input name="password" type="text" autocomplete="off" required minlength="6" placeholder="New password (minimum 6 characters)" />
                <x-btn type="submit" variant="neutral" class="shrink-0">Re-issue</x-btn>
            </div>
        </form>
    </div>
</x-card>

@if ($recentSwitches->isNotEmpty())
    <x-card title="Service Switch History">
        <div class="space-y-3">
            @foreach ($recentSwitches as $switch)
                <div class="rounded-xl border border-base-300 bg-base-200/50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="text-base-content/60">{{ strtoupper($switch->from_service_type ?? 'none') }}</span>
                            <svg class="h-3.5 w-3.5 text-base-content/40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                            <span class="font-medium">{{ strtoupper($switch->to_service_type) }}</span>
                        </div>
                        @if ($switch->status === 'completed')
                            <x-badge variant="success" soft>{{ ucfirst(str_replace('_', ' ', $switch->status)) }}</x-badge>
                        @elseif ($switch->status === 'rolled_back' || $switch->status === 'failed')
                            <x-badge variant="error" soft>{{ ucfirst(str_replace('_', ' ', $switch->status)) }}</x-badge>
                        @elseif (in_array($switch->status, ['pending', 'running']))
                            <x-badge variant="info" soft>{{ ucfirst(str_replace('_', ' ', $switch->status)) }}</x-badge>
                        @else
                            <x-badge variant="neutral" soft>{{ ucfirst(str_replace('_', ' ', $switch->status)) }}</x-badge>
                        @endif
                    </div>
                    @if ($switch->reason)
                        <p class="mt-2 text-xs text-base-content/60">Reason: {{ $switch->reason }}</p>
                    @endif
                    @if ($switch->error)
                        <p class="mt-2 text-xs text-error">{{ $switch->error }}</p>
                    @endif
                    <p class="mt-2 text-xs text-base-content/50">
                        {{ $switch->completed_at ? 'Finished' : 'Started' }} {{ $switch->completed_at?->format('M d, Y H:i') ?? $switch->created_at->format('M d, Y H:i') }}
                    </p>
                </div>
            @endforeach
        </div>
    </x-card>
@endif