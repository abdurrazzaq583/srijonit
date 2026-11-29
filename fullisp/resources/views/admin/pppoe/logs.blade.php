@extends('layouts.admin')

@section('title', 'Syslog & Connection Logs - ISP Billing')

@section('content')
<style>
    .isp-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        padding: 16px 20px;
        transition: all .2s ease;
    }
    .isp-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,.06); }
    .isp-tbl th { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; font-weight: 600; }
    .isp-tbl td { font-size: 13px; }
    [data-theme='dark'] .isp-card { background: #1f2937; border-color: #374151; }
    [data-theme='dark'] .isp-card:hover { box-shadow: 0 8px 25px rgba(0,0,0,.4); }
    [data-theme='dark'] .isp-tbl th { color: #9ca3af; }
</style>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Syslog & Connection Logs</h1>
            <p class="text-sm text-gray-500">Unified stream of router heartbeat, forwarded syslog and PPPoE connection events</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.pppoe.btrc.index') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-600">BTRC Report</a>
            <a href="{{ route('admin.pppoe.routers') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-600">Routers</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="isp-card">
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Total Entries</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
        </div>
        <div class="isp-card">
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Syslog</p>
            <p class="mt-1 text-2xl font-bold text-sky-600 dark:text-sky-400">{{ $stats['syslog'] }}</p>
        </div>
        <div class="isp-card">
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">PPPoE Events</p>
            <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $stats['btrc'] }}</p>
        </div>
        <div class="isp-card">
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Success</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $stats['success'] }}</p>
        </div>
        <div class="isp-card">
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Failed / Other</p>
            <p class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $stats['failed'] }}</p>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Log Timeline</h3>
            <p class="text-[11px] text-gray-500 mt-0.5">Most recent {{ $rows->count() }} entries (client-side paginated)</p>
        </div>
        <div class="overflow-x-auto">
            <table class="isp-tbl min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800/60">
                    <tr>
                        <th class="px-5 py-3 text-left">Time</th>
                        <th class="px-5 py-3 text-left">Source</th>
                        <th class="px-5 py-3 text-left">Router / IP</th>
                        <th class="px-5 py-3 text-left">Status</th>
                        <th class="px-5 py-3 text-left">Message</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/20 transition-colors">
                            <td class="px-5 py-3 font-mono text-xs text-blue-600 dark:text-blue-400 font-medium whitespace-nowrap">
                                {{ optional(\Carbon\Carbon::parse($row['time']))->format('Y-m-d h:i:s A') }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-md px-2 py-1 text-[10px] font-semibold {{ $row['source'] === 'syslog' ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                    {{ strtoupper($row['source']) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">{{ $row['router'] ?: ($row['ip'] ?: '—') }}</td>
                            <td class="px-5 py-3">
                                @php $sev = strtolower((string) $row['severity']); $ok = in_array($sev, ['success','ok','connected','polling success','up'], true); @endphp
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold {{ $ok ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $ok ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ $ok ? 'OK' : 'FAIL' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300 max-w-lg">{{ $row['message'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-gray-400">No log entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
