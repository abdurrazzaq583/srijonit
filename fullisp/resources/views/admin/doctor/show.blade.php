@extends('layouts.admin')

@section('title', 'Report '.$report->report_id.' - Hotspot Manager')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Net Doctor Report</h1>
            <p class="text-gray-400 text-sm mt-1">{{ $report->report_id }} · {{ $report->checked_at ? $report->checked_at->format('d M Y, H:i') : '-' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.doctor.index') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors">Back</a>
            <form method="POST" action="{{ route('admin.doctor.destroy', $report) }}" onsubmit="return confirm('Delete this report?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-red-600/20 px-4 py-2 text-sm font-medium text-red-400 hover:bg-red-600/30 transition-colors">Delete</button>
            </form>
        </div>
    </div>

    {{-- MAC / bind check --}}
    @if ($report->mac_status)
        <div class="rounded-xl border p-4 flex items-start gap-3
            {{ $report->mac_status === 'changed' ? 'border-red-500/40 bg-red-500/10' : ($report->mac_status === 'matched' ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-gray-600/50 bg-gray-800/40') }}">
            <span class="text-xl">{{ $report->mac_status === 'changed' ? '🔴' : ($report->mac_status === 'matched' ? '✅' : '⚪') }}</span>
            <div>
                <p class="text-sm font-semibold text-white">Device MAC / Bind MAC</p>
                <p class="text-sm text-gray-300 mt-1">{{ $report->mac_message }}</p>
                @if ($report->bound_mac || $report->current_mac)
                    <p class="text-xs text-gray-500 mt-2 font-mono">bound: {{ $report->bound_mac ?: '—' }} · current: {{ $report->current_mac ?: '—' }}</p>
                @endif
            </div>
        </div>
    @endif

    {{-- Verdict --}}
    <div class="bg-gray-800/50 backdrop-blur border {{ $report->isHealthy() ? 'border-emerald-500/30' : 'border-red-500/30' }} rounded-xl p-5">
        <div class="flex items-center gap-3">
            <span class="text-2xl">{{ $report->isHealthy() ? '✅' : '⚠️' }}</span>
            <div>
                <h2 class="text-lg font-bold text-white">{{ $report->title ?: 'Unknown problem' }}</h2>
                <p class="text-sm text-gray-400 mt-1">{{ $report->summary ?: 'No summary supplied.' }}</p>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-5 pt-4 border-t border-gray-700/50">
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider">User</p>
                <p class="text-sm font-medium text-white mt-1">{{ $report->username ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider">Layer</p>
                <p class="text-sm font-medium text-white mt-1">{{ $report->layerLabel() }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider">Confidence</p>
                <p class="text-sm font-medium text-white mt-1">{{ $report->confidence ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider">Device</p>
                <p class="text-sm font-medium text-white mt-1">{{ $report->device['model'] ?? '—' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Checks --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
            <div class="px-4 py-3 border-b border-gray-700/50">
                <h2 class="text-sm font-semibold text-white">Checks</h2>
            </div>
            <div class="p-4 space-y-3">
                @forelse ($report->checks ?? [] as $check)
                    @php $status = $check['status'] ?? 'skip'; @endphp
                    <div class="flex items-start gap-3">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full
                            {{ $status === 'ok' ? 'bg-emerald-400' : ($status === 'bad' ? 'bg-red-400' : ($status === 'warn' ? 'bg-amber-400' : 'bg-gray-500')) }}"></span>
                        <div>
                            <p class="text-sm text-white">{{ $check['label'] ?? $check['id'] ?? 'Check' }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $check['detail'] ?? '' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No checks recorded.</p>
                @endforelse
            </div>
        </div>

        {{-- Network + Device --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
            <div class="px-4 py-3 border-b border-gray-700/50">
                <h2 class="text-sm font-semibold text-white">Network &amp; device</h2>
            </div>
            <div class="p-4">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    @foreach (($report->network ?? []) as $key => $value)
                        <dt class="text-gray-400">{{ str_replace('_', ' ', $key) }}</dt>
                        <dd class="text-white text-right">{{ is_bool($value) ? ($value ? 'yes' : 'no') : $value }}</dd>
                    @endforeach
                    @foreach (($report->device ?? []) as $key => $value)
                        <dt class="text-gray-400">{{ $key }}</dt>
                        <dd class="text-white text-right">{{ $value }}</dd>
                    @endforeach
                </dl>
            </div>
        </div>
    </div>

    {{-- Raw payload --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Raw payload</h2>
        </div>
        <pre class="p-4 text-xs text-gray-400 overflow-x-auto">{{ json_encode($report->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>

</div>
@endsection
