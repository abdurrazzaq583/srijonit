@extends('layouts.admin')

@section('title', $accessPoint->name.' - Access Point')

@section('content')
@php
$connType = $accessPoint->connection_type ?? 'ssh';
$connPort = match ($connType) {
    'ssh' => $accessPoint->ssh_port,
    'mikrotik_api' => $accessPoint->api_port,
    'snmp' => '161',
    default => '—',
};
@endphp
<div x-data="accessPointShow()" class="space-y-6">
    <div>
        <a href="{{ route('admin.access-points.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
            Back to Access Points
        </a>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mt-2">
            <div>
                <h1 class="text-2xl font-bold text-white">{{ $accessPoint->name }}</h1>
                <p class="text-gray-400 text-sm mt-1">
                    <span :class="status === 'online' ? 'text-green-400' : status === 'offline' ? 'text-red-400' : 'text-yellow-400'" x-text="statusLabel"></span>
                    · {{ strtoupper(str_replace('_', ' ', $connType)) }}
                    · <a href="http://{{ $accessPoint->ip_address }}" target="_blank" class="text-blue-400 hover:text-blue-300 font-mono underline decoration-dotted underline-offset-4" title="Open Web UI">{{ $accessPoint->ip_address }}:{{ $connPort }}</a>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="checkConnection()" :disabled="checking" class="inline-flex items-center gap-2 rounded-lg bg-cyan-500/10 px-3 py-2 text-sm font-medium text-cyan-400 hover:bg-cyan-500/20 transition-colors disabled:opacity-50">
                    <svg class="h-4 w-4" :class="checking && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                    Check Status
                </button>
                <button type="button" @click="reboot()" class="inline-flex items-center gap-2 rounded-lg bg-yellow-500/10 px-3 py-2 text-sm font-medium text-yellow-400 hover:bg-yellow-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                    Reboot
                </button>
                <a href="http://{{ $accessPoint->ip_address }}" target="_blank" title="Open router web interface" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-400 hover:bg-emerald-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm6.6-10.8H5.4M12 3a15.3 15.3 0 0 1 0 18 15.3 15.3 0 0 1 0-18Z"/></svg>
                    Web UI
                </a>
                <a href="winbox://{{ $accessPoint->ip_address }}" title="Open in WinBox (require WinBox installed)" class="inline-flex items-center gap-2 rounded-lg bg-orange-500/10 px-3 py-2 text-sm font-medium text-orange-400 hover:bg-orange-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25"/></svg>
                    WinBox
                </a>
                <a href="ssh://{{ $accessPoint->username ?: 'admin' }}@{{ $accessPoint->ip_address }}" title="Open SSH terminal (SSH client must support ssh://)" class="inline-flex items-center gap-2 rounded-lg bg-violet-500/10 px-3 py-2 text-sm font-medium text-violet-400 hover:bg-violet-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9v-1.5A2.25 2.25 0 0 1 10.5 5.25h3A2.25 2.25 0 0 1 15.75 7.5V9m-9.75 0A2.25 2.25 0 0 0 3.75 11.25v6A2.25 2.25 0 0 0 6 19.5h12a2.25 2.25 0 0 0 2.25-2.25v-6A2.25 2.25 0 0 0 18 9H6.75ZM12 12.75v4.5m-1.5-4.5h3"/></svg>
                    SSH
                </a>
                <a href="telnet://{{ $accessPoint->ip_address }}" title="Open Telnet terminal (Telnet client must support telnet://)" class="inline-flex items-center gap-2 rounded-lg bg-pink-500/10 px-3 py-2 text-sm font-medium text-pink-400 hover:bg-pink-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 0 0 2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 6.75v10.5a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    Telnet
                </a>
                <button type="button" @click="copyIp()" class="inline-flex items-center gap-2 rounded-lg bg-gray-500/10 px-3 py-2 text-sm font-medium text-gray-300 hover:bg-gray-500/20 transition-colors">
                    <svg x-show="!copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"/></svg>
                    <svg x-show="copied" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span x-text="copied ? 'Copied!' : 'Copy IP'"></span>
                </button>
                <a href="{{ route('admin.access-points.edit', $accessPoint->id) }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-500/10 px-3 py-2 text-sm font-medium text-blue-400 hover:bg-blue-500/20 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                    Edit
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
                <h2 class="text-sm font-semibold text-white mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v16h16M8 16v-4m4 4v-8m4 8V8"/></svg>
                    System Information
                </h2>
                @php $info = $accessPoint->getSystemState(); @endphp
                @if ($info && $info['uptime'])
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-gray-900/40 border border-gray-700/40 p-4">
                        <dt class="text-xs text-gray-500 uppercase tracking-wider">Hostname</dt>
                        <dd class="mt-1 text-sm font-medium text-white">{{ $info['hostname'] }}</dd>
                    </div>
                    <div class="rounded-xl bg-gray-900/40 border border-gray-700/40 p-4">
                        <dt class="text-xs text-gray-500 uppercase tracking-wider">Uptime</dt>
                        <dd class="mt-1 text-sm font-medium text-white">{{ $info['uptime'] }}</dd>
                    </div>
                    @if ($info['load'])
                    <div class="rounded-xl bg-gray-900/40 border border-gray-700/40 p-4">
                        <dt class="text-xs text-gray-500 uppercase tracking-wider">Load Average</dt>
                        <dd class="mt-1 text-sm font-medium text-white font-mono">{{ $info['load'] }}</dd>
                    </div>
                    @endif
                    @if ($info['os'])
                    <div class="rounded-xl bg-gray-900/40 border border-gray-700/40 p-4">
                        <dt class="text-xs text-gray-500 uppercase tracking-wider">OS</dt>
                        <dd class="mt-1 text-sm font-medium text-white">{{ $info['os'] }}</dd>
                    </div>
                    @endif
                    @if ($info['kernel'])
                    <div class="rounded-xl bg-gray-900/40 border border-gray-700/40 p-4 sm:col-span-2">
                        <dt class="text-xs text-gray-500 uppercase tracking-wider">Kernel</dt>
                        <dd class="mt-1 text-sm font-medium text-white font-mono">{{ $info['kernel'] }}</dd>
                    </div>
                    @endif
                </dl>
                @else
                <p class="text-sm text-gray-400">No system data yet. Run "Check Status" to fetch live info via {{ $connType === 'mikrotik_api' ? 'API' : strtoupper($connType) }}.</p>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
                <h2 class="text-sm font-semibold text-white mb-4">Details</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Connection</dt>
                        <dd class="text-gray-200">{{ strtoupper(str_replace('_', ' ', $connType)) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Model</dt>
                        <dd class="text-gray-200">{{ $accessPoint->model ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Router</dt>
                        <dd class="text-gray-200">{{ $accessPoint->router?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Location</dt>
                        <dd class="text-gray-200">{{ $accessPoint->location ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">MAC Address</dt>
                        <dd class="text-gray-200 font-mono">{{ $accessPoint->mac_address ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Last Checked</dt>
                        <dd class="text-gray-200">{{ $accessPoint->last_checked_at ? $accessPoint->last_checked_at->diffForHumans() : 'Never' }}</dd>
                    </div>
                </dl>
            </div>

            @if ($accessPoint->notes)
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
                <h2 class="text-sm font-semibold text-white mb-2">Notes</h2>
                <p class="text-sm text-gray-300 whitespace-pre-line">{{ $accessPoint->notes }}</p>
            </div>
            @endif
        </div>
    </div>

    <div x-show="toast.show" x-transition x-cloak
        class="fixed top-6 right-6 z-50 max-w-sm px-5 py-3 rounded-xl border backdrop-blur shadow-xl flex items-center gap-3 text-sm font-medium"
        :class="toast.type === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-red-500/10 border-red-500/30 text-red-400'">
        <svg x-show="toast.type === 'success'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <svg x-show="toast.type === 'error'" class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
        <span x-text="toast.message"></span>
    </div>
</div>
@endsection

@push('scripts')
<script>
function accessPointShow() {
    return {
        status: '{{ $accessPoint->status }}',
        checking: false,
        copied: false,
        toast: { show: false, type: 'success', message: '' },
        get statusLabel() {
            return this.status.charAt(0).toUpperCase() + this.status.slice(1);
        },
        showToast(type, message) {
            this.toast = { show: true, type, message };
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(() => { this.toast.show = false; }, 4000);
        },
        async copyIp() {
            const ip = '{{ $accessPoint->ip_address }}';
            try {
                await navigator.clipboard.writeText(ip);
                this.copied = true;
            } catch (e) {
                const ta = document.createElement('textarea');
                ta.value = ip;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                this.copied = true;
            }
            this.showToast('success', 'IP copied: ' + ip);
            setTimeout(() => { this.copied = false; }, 2000);
        },
        async checkConnection() {
            this.checking = true;
            try {
                const url = '{{ route('admin.access-points.checkConnection', '__ID__') }}'.replace('__ID__', '{{ $accessPoint->id }}');
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                this.status = data.success ? 'online' : 'offline';
                this.showToast(data.success ? 'success' : 'error', data.message);
                if (data.success) setTimeout(() => window.location.reload(), 800);
            } catch (e) {
                this.status = 'offline';
                this.showToast('error', 'Connection check failed');
            }
            this.checking = false;
        },
        async reboot() {
            if (!confirm('Reboot this access point? It will go offline temporarily.')) return;
            try {
                const url = '{{ route('admin.access-points.reboot', '__ID__') }}'.replace('__ID__', '{{ $accessPoint->id }}');
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();
                if (data.success) this.status = 'maintenance';
                this.showToast(data.success ? 'success' : 'error', data.message);
            } catch (e) {
                this.showToast('error', 'Reboot request failed');
            }
        },
    }
}
</script>
@endpush