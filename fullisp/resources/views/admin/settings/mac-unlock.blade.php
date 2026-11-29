@extends('layouts.admin')

@section('title', 'Device Change (MAC Unlock) - Hotspot Manager')

@section('content')
    <div class="p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white">Device Change (MAC Unlock)</h1>
                <p class="text-sm text-gray-400 mt-1">Let customers switch their allowed device when their MAC address changes.</p>
            </div>
            <a href="{{ route('mac-unlock.show') }}" target="_blank"
               class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                Open Customer Page
            </a>
        </div>

        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-sm">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-white mb-5">Settings</h2>

                <form action="{{ route('admin.settings.macUnlock.update') }}" method="POST"
                      x-data="{
                        enabled: {{ isset($settings['mac_unlock_enabled']) && (int) $settings['mac_unlock_enabled'] ? 'true' : 'true' }},
                        requireOtp: {{ isset($settings['mac_unlock_require_otp']) && (int) $settings['mac_unlock_require_otp'] ? 'true' : 'true' }},
                        audit: {{ isset($settings['mac_unlock_audit_enabled']) && (int) $settings['mac_unlock_audit_enabled'] ? 'true' : 'true' }}
                      }">
                    @csrf

                    <label class="flex items-center justify-between p-4 rounded-xl bg-gray-700/50 border border-gray-600 cursor-pointer mb-4">
                        <div>
                            <div class="text-sm font-medium text-white">Enable Device Change</div>
                            <div class="text-xs text-gray-400">Allow customers to unlock a new device from the captive portal.</div>
                        </div>
                        <input type="checkbox" name="mac_unlock_enabled" x-model="enabled" class="form-checkbox h-5 w-5 text-blue-500 rounded" checked>
                    </label>

                    <label class="flex items-center justify-between p-4 rounded-xl bg-gray-700/50 border border-gray-600 cursor-pointer mb-4">
                        <div>
                            <div class="text-sm font-medium text-white">Require SMS OTP</div>
                            <div class="text-xs text-gray-400">Verify the phone number with a 6-digit SMS code before changing the device.</div>
                        </div>
                        <input type="checkbox" name="mac_unlock_require_otp" x-model="requireOtp" class="form-checkbox h-5 w-5 text-blue-500 rounded" checked>
                    </label>

                    <label class="flex items-center justify-between p-4 rounded-xl bg-gray-700/50 border border-gray-600 cursor-pointer mb-4">
                        <div>
                            <div class="text-sm font-medium text-white">Keep Audit Logs</div>
                            <div class="text-xs text-gray-400">Record every device change attempt for review below.</div>
                        </div>
                        <input type="checkbox" name="mac_unlock_audit_enabled" x-model="audit" class="form-checkbox h-5 w-5 text-blue-500 rounded" checked>
                    </label>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-xs text-gray-400 mb-1.5">Max changes per day (per account)</label>
                            <input type="number" name="mac_unlock_max_per_day" min="1" max="100"
                                   value="{{ $settings['mac_unlock_max_per_day'] ?? 3 }}"
                                   class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-400 mb-1.5">Attempts per minute (per phone)</label>
                            <input type="number" name="mac_unlock_rate_limit_per_minute" min="1" max="20"
                                   value="{{ $settings['mac_unlock_rate_limit_per_minute'] ?? 3 }}"
                                   class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-blue-500">
                        </div>
                    </div>

                    <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                        Save Settings
                    </button>
                </form>
            </div>

            <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-white mb-5">Recent Activity</h2>

                @if($logs->isEmpty())
                    <p class="text-sm text-gray-500">No device change activity yet.</p>
                @else
                    <div class="space-y-3 max-h-[520px] overflow-y-auto pr-1">
                        @foreach($logs as $log)
                            <div class="p-4 rounded-xl bg-gray-700/50 border border-gray-600">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-medium text-white">
                                        {{ $log->client?->full_name ?: $log->phone }}
                                    </span>
                                    <span class="text-[10px] font-bold px-2 py-1 rounded-lg
                                        {{ $log->status === 'success'
                                            ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30'
                                            : 'bg-red-500/15 text-red-400 border border-red-500/30' }}">
                                        {{ strtoupper($log->status) }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-400 font-mono">
                                    {{ $log->old_mac ?? '—' }} &rarr; {{ $log->new_mac ?? '—' }}
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ $log->verification_method === 'otp' ? 'OTP' : 'No OTP' }}
                                    @if($log->router)
                                        &middot; {{ $log->router->name }}
                                    @endif
                                    @if($log->radius_server)
                                        &middot; {{ $log->radius_server }}
                                    @endif
                                </div>
                                @if($log->failure_reason)
                                    <div class="text-xs text-red-400 mt-1">{{ $log->failure_reason }}</div>
                                @endif
                                <div class="text-[11px] text-gray-500 mt-1">{{ $log->created_at->diffForHumans() }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
