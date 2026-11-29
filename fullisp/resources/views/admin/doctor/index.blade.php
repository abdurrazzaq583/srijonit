@extends('layouts.admin')

@section('title', 'Hotspot Doctor - Hotspot Manager')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Hotspot Doctor</h1>
            <p class="text-gray-400 text-sm mt-1">Net Doctor diagnostic reports, user-wise</p>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-xs text-gray-400 uppercase tracking-wider">Total reports</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-xs text-gray-400 uppercase tracking-wider">Users</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $stats['users'] }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-xs text-gray-400 uppercase tracking-wider">Healthy</p>
            <p class="text-2xl font-bold text-emerald-400 mt-1">{{ $stats['healthy'] }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <p class="text-xs text-gray-400 uppercase tracking-wider">Problems</p>
            <p class="text-2xl font-bold text-red-400 mt-1">{{ $stats['problems'] }}</p>
        </div>
    </div>

    {{-- User-wise list --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Users</h2>
            <span class="text-xs text-gray-500">Latest report first</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Hotspot User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Reports</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Last report</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($users as $u)
                        @php $uClient = \App\Models\Client::withoutGlobalScopes()->where('username', $u->username)->first(); @endphp
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="px-4 py-3 text-sm font-medium text-white">{{ $u->username ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $uClient->full_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-300">{{ $u->total }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-400">
                                {{ $u->last_at ? \Illuminate\Support\Carbon::parse($u->last_at)->format('d M Y, H:i') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">No users yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.doctor.index') }}" class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Search</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Username, problem or report ID"
                    class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Layer</label>
                <select name="layer" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="">All</option>
                    @foreach (['ok', 'phone', 'dhcp', 'mikrotik', 'radius', 'dns', 'upstream', 'billing'] as $l)
                        <option value="{{ $l }}" {{ $layer === $l ? 'selected' : '' }}>{{ ucfirst($l) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-500 transition-colors">Filter</button>
                <a href="{{ route('admin.doctor.index') }}" class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-gray-300 hover:bg-gray-600 hover:text-white transition-colors">Reset</a>
            </div>
        </div>
    </form>

    {{-- Reports --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/50">
            <h2 class="text-sm font-semibold text-white">Reports</h2>
            <span class="text-xs text-gray-500">Total: {{ $reports->total() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-700/50">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">User</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Problem</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Layer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">MAC</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Report ID</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Checked</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-400 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/30">
                    @forelse ($reports as $report)
                        <tr class="hover:bg-gray-700/20 transition-colors">
                            <td class="px-4 py-3 text-sm font-medium text-white">{{ $report->username ?: '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-300">{{ $report->title ?: '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($report->isHealthy())
                                    <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">{{ $report->layerLabel() }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20">{{ $report->layerLabel() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($report->mac_status === 'changed')
                                    <span class="inline-flex items-center rounded-md bg-red-500/10 px-2 py-1 text-xs font-medium text-red-400 ring-1 ring-inset ring-red-500/20" title="{{ $report->mac_message }}">CHANGED</span>
                                @elseif ($report->mac_status === 'matched')
                                    <span class="inline-flex items-center rounded-md bg-emerald-500/10 px-2 py-1 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20" title="{{ $report->mac_message }}">MATCHED</span>
                                @else
                                    <span class="inline-flex items-center rounded-md bg-gray-500/10 px-2 py-1 text-xs font-medium text-gray-400 ring-1 ring-inset ring-gray-500/20" title="{{ $report->mac_message }}">{{ strtoupper($report->mac_status ?: 'N/A') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $report->report_id }}</td>
                            <td class="px-4 py-3 text-sm text-gray-400">{{ $report->checked_at ? $report->checked_at->format('d M Y, H:i') : '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.doctor.show', $report) }}" class="text-blue-400 hover:text-blue-300 text-sm font-medium">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No reports found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-700/50 px-4 py-3">
            {{ $reports->links() }}
        </div>
    </div>

</div>
@endsection
