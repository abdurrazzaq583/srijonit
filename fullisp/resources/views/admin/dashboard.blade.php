@extends('layouts.admin')

@section('title', 'Dashboard - Hotspot Manager')

@section('content')
<style>
    .metric-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        color: #0f172a;
    }
    .metric-card:hover { border-color: #cbd5e1; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); transform: translateY(-1px); }
    .metric-card p.text-gray-400, .metric-card span.text-gray-400 { color: #64748b; }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
    }

    .metric-emerald { --card-a:#065f46; --card-b:#022c22; --card-glow:#10b981; --day-a:#d1fae5; --day-b:#a7f3d0; }
    .metric-rose { --card-a:#F54927; --card-b:#F54927; --card-glow:#F54927; --day-a:#F54927; --day-b:#F54927; }
    .metric-blue { --card-a:#1d4ed8; --card-b:#172554; --card-glow:#3b82f6; --day-a:#dbeafe; --day-b:#bfdbfe; }
    .metric-amber { --card-a:#F5B027; --card-b:#F5B027; --card-glow:#F5B027; --day-a:#F5B027; --day-b:#F5B027; }
    .metric-cyan { --card-a:#0e7490; --card-b:#083344; --card-glow:#06b6d4; --day-a:#cffafe; --day-b:#a5f3fc; }
    .metric-teal { --card-a:#0f766e; --card-b:#042f2e; --card-glow:#14b8a6; --day-a:#ccfbf1; --day-b:#99f6e4; }
    .metric-violet { --card-a:#6d28d9; --card-b:#2e1065; --card-glow:#8b5cf6; --day-a:#ede9fe; --day-b:#ddd6fe; }
    .metric-purple { --card-a:#7e22ce; --card-b:#3b0764; --card-glow:#a855f7; --day-a:#f3e8ff; --day-b:#e9d5ff; }
    .metric-indigo { --card-a:#4338ca; --card-b:#1e1b4b; --card-glow:#6366f1; --day-a:#e0e7ff; --day-b:#c7d2fe; }
    .metric-green { --card-a:#15803d; --card-b:#052e16; --card-glow:#22c55e; --day-a:#dcfce7; --day-b:#bbf7d0; }
    .metric-plum { --card-a:#881337; --card-b:#312e81; --card-glow:#e11d48; --day-a:#fce7f3; --day-b:#e0e7ff; }
    .metric-red { --card-a:#b91c1c; --card-b:#450a0a; --card-glow:#ef4444; --day-a:#fee2e2; --day-b:#fecaca; }
    .metric-orange { --card-a:#F54927; --card-b:#F54927; --card-glow:#F54927; --day-a:#F54927; --day-b:#F54927; }
    .metric-yellow { --card-a:#00A300; --card-b:#00A300; --card-glow:#00A300; --day-a:#00A300; --day-b:#00A300; }
    .metric-crimson { --card-a:#be123c; --card-b:#4c0519; --card-glow:#fb7185; --day-a:#ffe4e6; --day-b:#fecdd3; }
    .metric-fuchsia { --card-a:#a21caf; --card-b:#4a044e; --card-glow:#d946ef; --day-a:#fae8ff; --day-b:#f5d0fe; }
    .metric-sky { --card-a:#0369a1; --card-b:#082f49; --card-glow:#0ea5e9; --day-a:#e0f2fe; --day-b:#bae6fd; }

    [data-theme='light'] .metric-card {
        background: #f8fafc;
        border-color: #e2e8f0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        color: #0f172a;
    }
    [data-theme='light'] .metric-card:hover { border-color: #cbd5e1; box-shadow: 0 4px 14px rgba(15, 23, 42, .06); }
    [data-theme='light'] .metric-card p.text-gray-400,
    [data-theme='light'] .metric-card span.text-gray-400 { color: #64748b; }

    /* Night/dark mode: dark card background + light text */
    [data-theme='dark'] .metric-card {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .25);
    }
    [data-theme='dark'] .metric-card:hover { border-color: #475569; box-shadow: 0 4px 14px rgba(0, 0, 0, .4); }
    [data-theme='dark'] .metric-card p.text-gray-400,
    [data-theme='dark'] .metric-card span.text-gray-400,
    [data-theme='dark'] .metric-card .text-gray-500 { color: #94a3b8; }

    [data-theme='dark'] .metric-card .text-emerald-600,
    [data-theme='dark'] .metric-card .text-emerald-700 { color: #34d399; }
    [data-theme='dark'] .metric-card .text-red-600,
    [data-theme='dark'] .metric-card .text-red-500,
    [data-theme='dark'] .metric-card .text-red-700 { color: #f87171; }
    [data-theme='dark'] .metric-card .text-blue-600 { color: #60a5fa; }
    [data-theme='dark'] .metric-card .text-amber-600 { color: #fbbf24; }
    [data-theme='dark'] .metric-card .text-teal-600 { color: #2dd4bf; }
    [data-theme='dark'] .metric-card .text-cyan-600 { color: #22d3ee; }
    [data-theme='dark'] .metric-card .text-indigo-600,
    [data-theme='dark'] .metric-card .text-indigo-700 { color: #818cf8; }
    [data-theme='dark'] .metric-card .text-purple-600 { color: #a78bfa; }
    [data-theme='dark'] .metric-card .text-rose-600,
    [data-theme='dark'] .metric-card .text-rose-700 { color: #fb7185; }
    [data-theme='dark'] .metric-card .text-green-700 { color: #4ade80; }
    [data-theme='dark'] .metric-card .text-orange-600,
    [data-theme='dark'] .metric-card .text-orange-700 { color: #fb923c; }
</style>
<div class="space-y-6" x-data="dashboard()" x-init="startPolling(); initCharts(); rebuildChartsOnThemeChange()">

    {{-- Page Header + Filter --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-white">Dashboard</h1>
            <span class="relative flex h-2.5 w-2.5" x-show="live">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <select name="month" onchange="this.form.submit()" class="px-3 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $i => $m)
                        <option value="{{ $i + 1 }}" {{ $selectedMonth == ($i + 1) ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>
                <select name="year" onchange="this.form.submit()" class="px-3 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @foreach(range(now()->year, now()->year - 5) as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- 4 Stat Cards --}}
    <div class="metric-grid">

        {{-- Active Users --}}
        <a href="{{ route('admin.clients.index', ['status' => 'active']) }}" class="metric-card metric-emerald backdrop-blur border rounded-xl p-4 transition-all block">
            <div class="flex items-center justify-between mb-3">
                <p class="text-emerald-600 text-sm font-semibold">Active Users</p>
                <div class="w-8 h-8 bg-emerald-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-emerald-600 mb-3" x-text="stats.active_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.active_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.active_voucher"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self-Reg</span>
                    <span class="text-white font-semibold" x-text="stats.active_selfreg"></span>
                </div>
            </div>
        </a>

        {{-- Inactive Users --}}
        <a href="{{ route('admin.clients.index', ['registered_by' => 'admin', 'status' => 'inactive']) }}" class="metric-card metric-rose backdrop-blur border rounded-xl p-4 transition-all block">
            <div class="flex items-center justify-between mb-3">
                <p class="text-red-600 text-sm font-semibold">Inactive Users</p>
                <div class="w-8 h-8 bg-red-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-red-600 mb-3" x-text="stats.inactive_manual"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client only</span>
                    <span class="text-white font-semibold" x-text="stats.inactive_manual"></span>
                </div>
            </div>
        </a>

        {{-- Online Users --}}
        <div class="metric-card metric-blue backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-blue-600 text-sm font-semibold">Online Users</p>
                <div class="w-8 h-8 bg-blue-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/>
                        <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-blue-600 mb-3" x-text="stats.online_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.online_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.online_voucher"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self-Reg</span>
                    <span class="text-white font-semibold" x-text="stats.online_selfreg"></span>
                </div>
            </div>
        </div>

        {{-- Offline Users --}}
        <div class="metric-card metric-amber backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-amber-600 text-sm font-semibold">Offline Users</p>
                <div class="w-8 h-8 bg-amber-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                        <path d="M21 3v5h-5"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-amber-600 mb-3" x-text="stats.offline_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.offline_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.offline_voucher"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self-Reg</span>
                    <span class="text-white font-semibold" x-text="stats.offline_selfreg"></span>
                </div>
            </div>
        </div>

    </div>

    {{-- Second Row: Connected Users (Month + Today) + Voucher Sold + Income --}}
    <div class="metric-grid">

        {{-- Connected Users This Month --}}
        <div class="metric-card metric-cyan backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-teal-600 text-sm font-semibold">Connected Users (Month)</p>
                <div class="w-8 h-8 bg-teal-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-teal-600 mb-3" x-text="stats.filtered_connections"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_connected_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_connected_voucher"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self-Reg</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_connected_selfreg"></span>
                </div>
            </div>
        </div>

        {{-- Connected Users Today --}}
        <div class="metric-card metric-teal backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-cyan-600 text-sm font-semibold">Connected Users (Today)</p>
                <div class="w-8 h-8 bg-cyan-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-cyan-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-cyan-600 mb-3" x-text="stats.today_connections"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.today_connected_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.today_connected_voucher"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self-Reg</span>
                    <span class="text-white font-semibold" x-text="stats.today_connected_selfreg"></span>
                </div>
            </div>
        </div>

        {{-- Voucher Sold --}}
        <div class="metric-card metric-violet backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-indigo-600 text-sm font-semibold">Voucher Sold</p>
                <div class="w-8 h-8 bg-indigo-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-indigo-600 mb-3" x-text="stats.filtered_voucher_sold"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Today</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_voucher_sold_today"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Week</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_voucher_sold_week"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Month</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_voucher_sold"></span>
                </div>
            </div>
        </div>

        {{-- Self Reg --}}
        <div class="metric-card metric-purple backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-purple-600 text-sm font-semibold">Self Reg</p>
                <div class="w-8 h-8 bg-purple-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-purple-600 mb-3" x-text="stats.filtered_selfreg"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Today</span>
                    <span class="text-white font-semibold" x-text="stats.selfreg_today"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Week</span>
                    <span class="text-white font-semibold" x-text="stats.selfreg_week"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Month</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_selfreg"></span>
                </div>
            </div>
        </div>

        {{-- Fixt Client --}}
        <div class="metric-card metric-indigo backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-rose-600 text-sm font-semibold">Fixt Client</p>
                <div class="w-8 h-8 bg-rose-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-rose-600 mb-3" x-text="stats.filtered_fix"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Today</span>
                    <span class="text-white font-semibold" x-text="stats.fix_today"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Week</span>
                    <span class="text-white font-semibold" x-text="stats.fix_week"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Month</span>
                    <span class="text-white font-semibold" x-text="stats.filtered_fix"></span>
                </div>
            </div>
        </div>

        {{-- Income --}}
        <div class="metric-card metric-green backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-green-700 text-sm font-semibold">Income</p>
                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-700 border border-emerald-600/20">Running Month</span>
                <div class="w-8 h-8 bg-emerald-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-green-700 mb-3" x-text="'৳' + formatNumber(stats.income_month)"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Today</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.income_today)"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Week</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.income_week)"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Month</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.income_month)"></span>
                </div>
            </div>
        </div>

        {{-- Profit-Loss --}}
        <div class="metric-card metric-plum backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-indigo-700 text-sm font-semibold">Profit-Loss</p>
                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-red-500/10 text-red-700 border border-red-600/20">Running Month</span>
                <div class="w-8 h-8 bg-red-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M3 3v18h18"/><path d="M7 16l4-4 4 4 5-5"/>
                    </svg>
                </div>
            </div>
            <p class="text-3xl font-normal mb-3" :class="stats.running_net >= 0 ? 'text-emerald-600' : 'text-red-600'" x-text="(stats.running_net >= 0 ? '৳' : '−৳') + formatNumber(Math.abs(stats.running_net))"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Gross</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.running_gross)"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Expense</span>
                    <span class="text-red-400 font-semibold" x-text="'−৳' + formatNumber(stats.running_expense)"></span>
                </div>
                <div class="flex items-center justify-between text-sm pt-1 border-t border-gray-200">
                    <span class="text-gray-400">Net Profit</span>
                    <span class="font-semibold" :class="stats.running_net >= 0 ? 'text-emerald-400' : 'text-red-400'" x-text="(stats.running_net >= 0 ? '৳' : '−৳') + formatNumber(Math.abs(stats.running_net))"></span>
                </div>
            </div>
        </div>

        {{-- Expense --}}
        <a href="{{ route('admin.expenses.index') }}" class="metric-card metric-red backdrop-blur border rounded-xl p-4 transition-all block">
            <div class="flex items-center justify-between mb-3">
                <p class="text-red-500 text-sm font-semibold">Expense</p>
                <div class="w-8 h-8 bg-red-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-red-500 mb-3" x-text="'৳' + formatNumber(stats.running_expense)"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Today</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.today_expense)"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Week</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.week_expense)"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">This Month</span>
                    <span class="text-white font-semibold" x-text="'৳' + formatNumber(stats.running_expense)"></span>
                </div>
            </div>
        </a>

    </div>

    {{-- Will Expire + Expense Row --}}
    <div class="metric-grid">

        {{-- Today Expire --}}
        <div class="metric-card metric-orange backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-orange-600 text-sm font-semibold">Today Expire</p>
                <div class="w-8 h-8 bg-orange-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-orange-600 mb-3" x-text="stats.expire_today_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.expire_today_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self</span>
                    <span class="text-white font-semibold" x-text="stats.expire_today_self"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.expire_today_voucher"></span>
                </div>
            </div>
        </div>

        {{-- Tomorrow Expire --}}
        <div class="metric-card metric-yellow backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-orange-700 text-sm font-semibold">Tomorrow Expire</p>
                <div class="w-8 h-8 bg-orange-600/15 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-orange-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-orange-700 mb-3" x-text="stats.expire_tomorrow_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.expire_tomorrow_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self</span>
                    <span class="text-white font-semibold" x-text="stats.expire_tomorrow_self"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.expire_tomorrow_voucher"></span>
                </div>
            </div>
        </div>

        {{-- This Week Expire --}}
        <div class="metric-card metric-crimson backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-rose-700 text-sm font-semibold">This Week Expire</p>
                <div class="w-8 h-8 bg-rose-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-rose-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-rose-700 mb-3" x-text="stats.expire_week_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Fixt Client</span>
                    <span class="text-white font-semibold" x-text="stats.expire_week_manual"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Self</span>
                    <span class="text-white font-semibold" x-text="stats.expire_week_self"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Voucher</span>
                    <span class="text-white font-semibold" x-text="stats.expire_week_voucher"></span>
                </div>
            </div>
        </div>

    </div>

    {{-- New Row: Voucher Overview + Payment Methods + Customer Growth --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">

        {{-- Voucher Overview --}}
        <a href="{{ route('admin.vouchers.index') }}" class="metric-card metric-fuchsia backdrop-blur border rounded-xl p-4 transition-all block">
            <div class="flex items-center justify-between mb-3">
                <p class="text-indigo-700 text-sm font-semibold">Voucher Overview</p>
                <div class="w-8 h-8 bg-indigo-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-indigo-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-indigo-700 mb-3" x-text="stats.voucher_total"></p>
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Available</span>
                    <span class="text-emerald-400 font-semibold" x-text="stats.voucher_available"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Sold</span>
                    <span class="text-blue-400 font-semibold" x-text="stats.voucher_sold_total"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Used</span>
                    <span class="text-purple-400 font-semibold" x-text="stats.voucher_used"></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">Expired</span>
                    <span class="text-red-400 font-semibold" x-text="stats.voucher_expired"></span>
                </div>
            </div>
        </a>

        {{-- Payment Methods --}}
        <div class="metric-card metric-sky backdrop-blur border rounded-xl p-4 transition-all">
            <div class="flex items-center justify-between mb-3">
                <p class="text-emerald-700 text-sm font-semibold">Payment Methods</p>
                <div class="w-8 h-8 bg-emerald-500/10 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                </div>
            </div>
            <p class="text-3xl font-normal text-emerald-700 mb-3" x-text="'৳' + formatNumber(paymentMethodsTotal())"></p>
            <div class="space-y-1.5">
                <template x-for="pm in paymentMethodsList()" :key="pm.key">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-400" x-text="pm.label"></span>
                        <span class="font-semibold" :class="pm.color" x-text="'৳' + formatNumber(pm.value)"></span>
                    </div>
                </template>
                <div x-show="paymentMethodsList().length === 0" class="flex items-center justify-between text-sm">
                    <span class="text-gray-400">No payments yet</span>
                    <span class="text-gray-500 font-semibold">৳0</span>
                </div>
            </div>
        </div>

        {{-- Customer Growth Chart --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-white">Customer Growth</h2>
                <span class="text-xs text-gray-500">Last 6 months</span>
            </div>
            <div class="h-48">
                <canvas x-ref="customerChart"></canvas>
            </div>
        </div>

    </div>

    {{-- New Row: Voucher Sales Chart + Top Selling Packages --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- Voucher Sales Chart --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-white">Voucher Sales</h2>
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                    <span x-text="'Today ' + stats.voucher_sales_today"></span>
                    <span class="text-gray-600">|</span>
                    <span x-text="'This Month ' + stats.voucher_sales_month"></span>
                </div>
            </div>
            <div class="h-48">
                <canvas x-ref="voucherChart"></canvas>
            </div>
        </div>

        {{-- Top Selling Packages --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
            <div class="flex items-center justify-between p-4 pb-0">
                <h2 class="text-sm font-semibold text-white">Top Selling Packages</h2>
                <a href="{{ route('admin.packages.index') }}" class="text-xs text-blue-400 hover:text-blue-300 transition-colors">View All</a>
            </div>
            <div class="p-4">
                <div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-700/50">
                                <th class="text-left py-2.5 px-3 text-gray-400 font-medium">Package</th>
                                <th class="text-center py-2.5 px-3 text-gray-400 font-medium">Users</th>
                                <th class="text-center py-2.5 px-3 text-gray-400 font-medium">Sold</th>
                                <th class="text-right py-2.5 px-3 text-gray-400 font-medium">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/30">
                            <template x-for="(pkg, i) in stats.top_packages" :key="i">
                                <tr class="hover:bg-gray-700/20 transition-colors">
                                    <td class="py-2.5 px-3">
                                        <span class="text-white font-medium" x-text="pkg.name"></span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center text-gray-300" x-text="pkg.users"></td>
                                    <td class="py-2.5 px-3 text-center text-gray-300" x-text="pkg.sold"></td>
                                    <td class="py-2.5 px-3 text-right text-emerald-400 font-semibold" x-text="'৳' + formatNumber(pkg.revenue)"></td>
                                </tr>
                            </template>
                            <tr x-show="stats.top_packages.length === 0">
                                <td colspan="4" class="py-8 text-center text-sm text-gray-500">No package sales yet</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    {{-- Third Row: Routers Status + Recent Transactions --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Routers Status --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
            <div class="flex items-center justify-between p-6 pb-0">
                <h2 class="text-lg font-semibold text-white">Router Status</h2>
                <a href="{{ route('admin.routers.index') }}" class="text-sm text-blue-400 hover:text-blue-300 transition-colors">View All</a>
            </div>
            <div class="p-6">
                <div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-700/50">
                                <th class="text-left py-3 px-4 text-gray-400 font-medium">Name</th>
                                <th class="text-left py-3 px-4 text-gray-400 font-medium">IP Address</th>
                                <th class="text-center py-3 px-4 text-gray-400 font-medium">Status</th>
                                <th class="text-center py-3 px-4 text-gray-400 font-medium">Users</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/30">
                            @forelse ($routers ?? [] as $router)
                                <tr class="hover:bg-gray-700/20 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <div class="w-2 h-2 rounded-full {{ ($router->status === 'online') ? 'bg-emerald-400' : 'bg-gray-600' }}"></div>
                                            <span class="text-white font-medium">{{ $router->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-gray-400 font-mono text-xs">{{ $router->ip_address }}</td>
                                    <td class="py-3 px-4 text-center">
                                        @if ($router->status === 'online')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full animate-pulse"></span>
                                                Online
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-500/10 text-gray-400 border border-gray-500/20">
                                                <span class="w-1.5 h-1.5 bg-gray-500 rounded-full"></span>
                                                Offline
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="text-white font-medium">{{ $router->total_active_users ?? 0 }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center">
                                        <svg class="w-8 h-8 text-gray-600 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                            <rect width="20" height="8" x="2" y="2" rx="2" ry="2"/>
                                            <rect width="20" height="8" x="2" y="14" rx="2" ry="2"/>
                                            <line x1="6" x2="6.01" y1="6" y2="6"/>
                                            <line x1="6" x2="6.01" y1="18" y2="18"/>
                                        </svg>
                                        <p class="text-sm text-gray-500">No routers configured</p>
                                        <a href="{{ route('admin.routers.create') }}" class="text-sm text-blue-400 hover:text-blue-300 mt-1 inline-block">Add Router</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Recent Transactions --}}
        <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
            <div class="flex items-center justify-between p-6 pb-0">
                <h2 class="text-lg font-semibold text-white">Recent Transactions</h2>
                <a href="{{ route('admin.payments.index') }}" class="text-sm text-blue-400 hover:text-blue-300 transition-colors">View All</a>
            </div>
            <div class="p-6">
                <div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-700/50">
                                <th class="text-left py-3 px-4 text-gray-400 font-medium">Client</th>
                                <th class="text-left py-3 px-4 text-gray-400 font-medium">Type</th>
                                <th class="text-right py-3 px-4 text-gray-400 font-medium">Amount</th>
                                <th class="text-left py-3 px-4 text-gray-400 font-medium">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/30">
                            @forelse ($recentTransactions ?? [] as $transaction)
                                <tr class="hover:bg-gray-700/20 transition-colors">
                                    <td class="py-3 px-4">
                                        <span class="text-white font-medium">{{ $transaction->client->username ?? 'N/A' }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @php
                                            $typeColors = [
                                                'recharge' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
                                                'package' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
                                                'voucher' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
                                            ];
                                        @endphp
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium border {{ $typeColors[$transaction->type] ?? 'bg-gray-500/10 text-gray-400 border-gray-500/20' }}">
                                            {{ ucfirst($transaction->type) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="text-white font-medium">৳{{ number_format($transaction->amount, 2) }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-gray-400 text-xs">
                                        {{ $transaction->created_at->diffForHumans() }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center">
                                        <svg class="w-8 h-8 text-gray-600 mx-auto mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                            <rect width="20" height="14" x="2" y="5" rx="2"/>
                                            <line x1="2" x2="22" y1="10" y2="10"/>
                                        </svg>
                                        <p class="text-sm text-gray-500">No transactions yet</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Analytics Section --}}
    <div class="pt-4 border-t border-gray-700/50">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
            <div>
                <h2 class="text-xl font-bold text-white">Analytics</h2>
                <p class="text-gray-400 text-sm mt-0.5">{{ $analyticsLabel }}</p>
            </div>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                <select name="analytics_period" onchange="if (this.value === 'custom') { document.getElementById('analytics-custom-months').style.display = 'inline-flex'; } else { this.form.submit(); }" class="px-3 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="month" {{ $analyticsPeriod === 'month' ? 'selected' : '' }}>Running Month</option>
                    <option value="2m" {{ $analyticsPeriod === '2m' ? 'selected' : '' }}>Last 2 Months</option>
                    <option value="3m" {{ $analyticsPeriod === '3m' ? 'selected' : '' }}>Last 3 Months</option>
                    <option value="6m" {{ $analyticsPeriod === '6m' ? 'selected' : '' }}>Last 6 Months</option>
                    <option value="1y" {{ $analyticsPeriod === '1y' ? 'selected' : '' }}>Last Year</option>
                    <option value="2y" {{ $analyticsPeriod === '2y' ? 'selected' : '' }}>Last 2 Years</option>
                    <option value="custom" {{ $analyticsPeriod === 'custom' ? 'selected' : '' }}>Custom</option>
                </select>
                <div id="analytics-custom-months" class="items-center gap-2" style="{{ $analyticsPeriod === 'custom' ? 'display:inline-flex' : 'display:none' }}">
                    <input type="number" name="analytics_months" min="1" max="24" value="{{ $analyticsMonths }}" class="w-20 px-3 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500" placeholder="Months">
                    <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium rounded-lg transition-colors">Apply</button>
                </div>
            </form>
        </div>

        {{-- Summary Cards --}}
        <div class="metric-grid">
            <div class="metric-card metric-blue backdrop-blur border rounded-xl p-4">
                <p class="text-gray-400 text-sm font-medium mb-1">Total Customers</p>
                <p class="text-2xl font-bold text-white">{{ number_format($analytics['total_customers']) }}</p>
            </div>
            <div class="metric-card metric-green backdrop-blur border rounded-xl p-4">
                <p class="text-gray-400 text-sm font-medium mb-1">Total Revenue</p>
                <p class="text-2xl font-bold text-emerald-400">৳{{ number_format($analytics['total_revenue'], 2) }}</p>
            </div>
            <div class="metric-card metric-red backdrop-blur border rounded-xl p-4">
                <p class="text-gray-400 text-sm font-medium mb-1">Total Expense</p>
                <p class="text-2xl font-bold text-red-400">৳{{ number_format($analytics['total_expense'], 2) }}</p>
            </div>
            <div class="metric-card metric-violet backdrop-blur border rounded-xl p-4">
                <p class="text-gray-400 text-sm font-medium mb-1">Vouchers (Sold)</p>
                <p class="text-2xl font-bold text-violet-400">{{ number_format($analytics['sold_vouchers']) }} <span class="text-sm text-gray-400">/ {{ number_format($analytics['total_vouchers']) }}</span></p>
            </div>
        </div>

        {{-- Income vs Expense + Net Profit --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
                <h2 class="text-sm font-semibold text-white mb-4">Income vs Expense</h2>
                <div class="h-64">
                    <canvas x-ref="incomeExpenseChart"></canvas>
                </div>
            </div>
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
                <h2 class="text-sm font-semibold text-white mb-4">Net Profit</h2>
                <div class="h-64">
                    <canvas x-ref="profitChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Customer Growth + Voucher Sales --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
                <h2 class="text-sm font-semibold text-white mb-4">Customer Growth</h2>
                <div class="h-64">
                    <canvas x-ref="customerGrowthChart"></canvas>
                </div>
            </div>
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
                <h2 class="text-sm font-semibold text-white mb-4">Voucher Sales vs Used</h2>
                <div class="h-64">
                    <canvas x-ref="voucherUsageChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Top Packages + Payment Methods --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-4">

            <div class="lg:col-span-2 bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl">
                <div class="p-4 pb-0">
                    <h2 class="text-sm font-semibold text-white">Package Performance</h2>
                </div>
                <div class="p-4">
                    <div>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-700/50">
                                    <th class="text-left py-2.5 px-3 text-gray-400 font-medium">Package</th>
                                    <th class="text-left py-2.5 px-3 text-gray-400 font-medium">Router</th>
                                    <th class="text-center py-2.5 px-3 text-gray-400 font-medium">Users</th>
                                    <th class="text-center py-2.5 px-3 text-gray-400 font-medium">Sold</th>
                                    <th class="text-right py-2.5 px-3 text-gray-400 font-medium">Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700/30">
                                @forelse ($analytics['top_packages'] as $pkg)
                                    <tr class="hover:bg-gray-700/20 transition-colors">
                                        <td class="py-2.5 px-3">
                                            <span class="text-white font-medium">{{ $pkg['name'] }}</span>
                                            <span class="text-xs text-gray-500 ml-1">৳{{ number_format($pkg['price'], 0) }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-gray-400">{{ $pkg['router'] }}</td>
                                        <td class="py-2.5 px-3 text-center text-gray-300">{{ $pkg['users'] }}</td>
                                        <td class="py-2.5 px-3 text-center text-gray-300">{{ number_format($pkg['sold']) }}</td>
                                        <td class="py-2.5 px-3 text-right text-emerald-400 font-semibold">৳{{ number_format($pkg['revenue'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-sm text-gray-500">No package sales yet</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Payment Methods --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-4">
                <h2 class="text-sm font-semibold text-white mb-4">Payment Methods</h2>
                <div class="space-y-3">
                    @foreach ($analytics['payment_breakdown'] as $pm)
                        <div>
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="text-gray-400 capitalize">{{ $pm['method'] }}</span>
                                <span class="text-white font-semibold">৳{{ number_format($pm['amount'], 2) }}</span>
                            </div>
                            <div class="h-1.5 bg-gray-700/50 rounded-full overflow-hidden">
                                <div class="h-full bg-blue-500 rounded-full" style="width: {{ $analytics['payment_total'] > 0 ? round(($pm['amount'] / $analytics['payment_total']) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function dashboard() {
    return {
        interval: 15000,
        timer: null,
        live: true,
        lastUpdate: 'just now',
        stats: {
            active_total: {{ $stats['active_total'] }},
            active_manual: {{ $stats['active_manual'] }},
            active_voucher: {{ $stats['active_voucher'] }},
            active_selfreg: {{ $stats['active_selfreg'] }},
            inactive_manual: {{ $stats['inactive_manual'] }},
            online_total: {{ $stats['online_total'] }},
            online_manual: {{ $stats['online_manual'] }},
            online_voucher: {{ $stats['online_voucher'] }},
            online_selfreg: {{ $stats['online_selfreg'] }},
            offline_total: {{ $stats['offline_total'] }},
            offline_manual: {{ $stats['offline_manual'] }},
            offline_voucher: {{ $stats['offline_voucher'] }},
            offline_selfreg: {{ $stats['offline_selfreg'] }},
            filtered_connections: {{ $stats['filtered_connections'] }},
            filtered_connected_manual: {{ $stats['filtered_connected_manual'] }},
            filtered_connected_voucher: {{ $stats['filtered_connected_voucher'] }},
            filtered_connected_selfreg: {{ $stats['filtered_connected_selfreg'] }},
            filtered_voucher_sold: {{ $stats['filtered_voucher_sold'] }},
            filtered_voucher_sold_today: {{ $stats['filtered_voucher_sold_today'] }},
            filtered_voucher_sold_week: {{ $stats['filtered_voucher_sold_week'] }},
            filtered_selfreg: {{ $stats['filtered_selfreg'] }},
            selfreg_today: {{ $stats['selfreg_today'] }},
            selfreg_week: {{ $stats['selfreg_week'] }},
            filtered_fix: {{ $stats['filtered_fix'] }},
            fix_today: {{ $stats['fix_today'] }},
            fix_week: {{ $stats['fix_week'] }},
            filtered_revenue: {{ $stats['filtered_revenue'] }},
            filtered_gross: {{ $stats['filtered_gross'] }},
            payment_totals: {
                bkash: {{ $stats['payment_totals']['bkash'] ?? 0 }},
                rocket: {{ $stats['payment_totals']['rocket'] ?? 0 }},
                nagad: {{ $stats['payment_totals']['nagad'] ?? 0 }},
                dgepay: {{ $stats['payment_totals']['dgepay'] ?? 0 }},
                eps: {{ $stats['payment_totals']['eps'] ?? 0 }},
                paystation: {{ $stats['payment_totals']['paystation'] ?? 0 }},
                sslcommerz: {{ $stats['payment_totals']['sslcommerz'] ?? 0 }},
                aamarpay: {{ $stats['payment_totals']['aamarpay'] ?? 0 }},
                shurjopay: {{ $stats['payment_totals']['shurjopay'] ?? 0 }},
                portwallet: {{ $stats['payment_totals']['portwallet'] ?? 0 }},
                moneybag: {{ $stats['payment_totals']['moneybag'] ?? 0 }},
                manual: {{ $stats['payment_totals']['manual'] ?? 0 }},
            },
            today_connections: {{ $stats['today_connections'] }},
            today_connected_manual: {{ $stats['today_connected_manual'] }},
            today_connected_voucher: {{ $stats['today_connected_voucher'] }},
            today_connected_selfreg: {{ $stats['today_connected_selfreg'] }},
            today_expense: {{ $stats['today_expense'] }},
            week_expense: {{ $stats['week_expense'] }},
            filtered_expense: {{ $stats['filtered_expense'] }},
            net_profit: {{ $stats['net_profit'] }},
            expire_today_total: {{ $stats['expire_today_total'] }},
            expire_today_manual: {{ $stats['expire_today_manual'] }},
            expire_today_self: {{ $stats['expire_today_self'] }},
            expire_today_voucher: {{ $stats['expire_today_voucher'] }},
            expire_tomorrow_total: {{ $stats['expire_tomorrow_total'] }},
            expire_tomorrow_manual: {{ $stats['expire_tomorrow_manual'] }},
            expire_tomorrow_self: {{ $stats['expire_tomorrow_self'] }},
            expire_tomorrow_voucher: {{ $stats['expire_tomorrow_voucher'] }},
            expire_week_total: {{ $stats['expire_week_total'] }},
            expire_week_manual: {{ $stats['expire_week_manual'] }},
            expire_week_self: {{ $stats['expire_week_self'] }},
            expire_week_voucher: {{ $stats['expire_week_voucher'] }},
            voucher_total: {{ $stats['voucher_total'] }},
            voucher_available: {{ $stats['voucher_available'] }},
            voucher_used: {{ $stats['voucher_used'] }},
            voucher_expired: {{ $stats['voucher_expired'] }},
            voucher_disabled: {{ $stats['voucher_disabled'] }},
            voucher_sold_total: {{ $stats['voucher_sold_total'] }},
            voucher_sales_today: {{ $stats['voucher_sales_today'] }},
            voucher_sales_yesterday: {{ $stats['voucher_sales_yesterday'] }},
            voucher_sales_week: {{ $stats['voucher_sales_week'] }},
            voucher_sales_month: {{ $stats['voucher_sales_month'] }},
            income_today: {{ $stats['income_today'] }},
            income_week: {{ $stats['income_week'] }},
            income_year: {{ $stats['income_year'] }},
            running_gross: {{ $stats['running_gross'] }},
            running_expense: {{ $stats['running_expense'] }},
            running_net: {{ $stats['running_net'] }},
            customer_growth: @json($stats['customer_growth']),
            voucher_sales_series: @json($stats['voucher_sales_series']),
            revenue_series: @json($stats['revenue_series']),
            expense_series: @json($stats['expense_series']),
            top_packages: @json($stats['top_packages']),
        },
        analytics: @json($analytics),
        paymentLabels: {
            bkash: { label: 'bKash', color: 'text-pink-400' },
            rocket: { label: 'Rocket', color: 'text-red-400' },
            nagad: { label: 'Nagad', color: 'text-orange-400' },
            dgepay: { label: 'DGE Pay', color: 'text-cyan-400' },
            eps: { label: 'EPS', color: 'text-blue-400' },
            paystation: { label: 'PayStation', color: 'text-rose-400' },
            sslcommerz: { label: 'SSLCommerz', color: 'text-green-400' },
            aamarpay: { label: 'aamarPay', color: 'text-cyan-400' },
            shurjopay: { label: 'ShurjoPay', color: 'text-blue-400' },
            portwallet: { label: 'PortWallet', color: 'text-purple-400' },
            moneybag: { label: 'Moneybag', color: 'text-yellow-400' },
            manual: { label: 'Manual', color: 'text-gray-400' },
        },
        formatNumber(val) {
            return Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        charts: {},
        paymentMethodsList() {
            return Object.entries(this.paymentLabels)
                .map(([key, v]) => ({ key, label: v.label, color: v.color, value: this.stats.payment_totals[key] || 0 }))
                .filter(p => p.value > 0)
                .sort((a, b) => b.value - a.value);
        },
        paymentMethodsTotal() {
            return this.paymentMethodsList().reduce((sum, p) => sum + Number(p.value), 0);
        },
        chartPalette() {
            const light = document.documentElement.getAttribute('data-theme') === 'light';
            return {
                grid: light ? 'rgba(15,23,42,0.07)' : 'rgba(148,163,184,0.08)',
                tickColor: light ? '#64748b' : '#9ca3af',
                legendColor: light ? '#334155' : '#d1d5db',
            };
        },
        initCharts() {
            if (!window.Chart) return;
            const p = this.chartPalette();
            const grid = p.grid;
            const ticks = { color: p.tickColor, font: { size: 11 } };
            const base = { responsive: true, maintainAspectRatio: false, scales: { x: { grid: { color: grid }, ticks }, y: { grid: { color: grid }, ticks } } };

            if (this.$refs.customerChart) {
                this.charts.customer = new Chart(this.$refs.customerChart, {
                    type: 'bar',
                    data: {
                        labels: this.stats.customer_growth.map(d => d.label),
                        datasets: [{
                            label: 'New Customers',
                            data: this.stats.customer_growth.map(d => d.count),
                            backgroundColor: 'rgba(59,130,246,0.65)',
                            borderRadius: 6,
                        }],
                    },
                    options: { ...base, plugins: { legend: { display: false } } },
                });
            }

            if (this.$refs.voucherChart) {
                this.charts.voucher = new Chart(this.$refs.voucherChart, {
                    type: 'bar',
                    data: {
                        labels: ['Today', 'Yesterday', 'This Week', 'This Month'],
                        datasets: [{
                            label: 'Sold',
                            data: [
                                this.stats.voucher_sales_today,
                                this.stats.voucher_sales_yesterday,
                                this.stats.voucher_sales_week,
                                this.stats.voucher_sales_month,
                            ],
                            backgroundColor: ['rgba(139,92,246,0.45)', 'rgba(139,92,246,0.25)', 'rgba(139,92,246,0.55)', 'rgba(139,92,246,0.8)'],
                            borderRadius: 6,
                        }],
                    },
                    options: { ...base, plugins: { legend: { display: false } } },
                });
            }

            this.initAnalyticsCharts();
        },
        initAnalyticsCharts() {
            if (!this.$refs.incomeExpenseChart) return;

            const p = this.chartPalette();
            const grid = p.grid;
            const ticks = { color: p.tickColor, font: { size: 11 } };
            const base = { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: p.legendColor, boxWidth: 12, font: { size: 11 } } } }, scales: { x: { grid: { color: grid }, ticks }, y: { grid: { color: grid }, ticks } } };

            const labels = this.analytics.revenue_series.map(d => d.label);

            this.charts.incomeExpense = new Chart(this.$refs.incomeExpenseChart, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Income', data: this.analytics.revenue_series.map(d => d.total), backgroundColor: 'rgba(16,185,129,0.65)', borderRadius: 6 },
                        { label: 'Expense', data: this.analytics.expense_series.map(d => d.total), backgroundColor: 'rgba(239,68,68,0.65)', borderRadius: 6 },
                    ],
                },
                options: base,
            });

            const profitData = this.analytics.profit_series.map(d => d.total);
            this.charts.profit = new Chart(this.$refs.profitChart, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Net Profit',
                        data: profitData,
                        borderColor: 'rgba(59,130,246,1)',
                        backgroundColor: 'rgba(59,130,246,0.1)',
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: profitData.map(v => v >= 0 ? '#34d399' : '#f87171'),
                    }],
                },
                options: { ...base, plugins: { legend: { display: false } } },
            });

            this.charts.customerGrowth = new Chart(this.$refs.customerGrowthChart, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Fixt Client', data: this.analytics.customer_growth.map(d => d.manual), backgroundColor: 'rgba(59,130,246,0.65)', borderRadius: 4 },
                        { label: 'Voucher', data: this.analytics.customer_growth.map(d => d.voucher), backgroundColor: 'rgba(139,92,246,0.65)', borderRadius: 4 },
                        { label: 'Self', data: this.analytics.customer_growth.map(d => d.self), backgroundColor: 'rgba(16,185,129,0.65)', borderRadius: 4 },
                    ],
                },
                options: base,
            });

            this.charts.voucherUsage = new Chart(this.$refs.voucherUsageChart, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        { label: 'Sold', data: this.analytics.voucher_sales_series.map(d => d.sold), backgroundColor: 'rgba(139,92,246,0.65)', borderRadius: 4 },
                        { label: 'Used', data: this.analytics.voucher_sales_series.map(d => d.used), backgroundColor: 'rgba(245,158,11,0.65)', borderRadius: 4 },
                    ],
                },
                options: base,
            });
        },
        rebuildChartsOnThemeChange() {
            window.addEventListener('themechange', () => {
                Object.values(this.charts).forEach(c => { if (c) c.destroy(); });
                this.charts = {};
                this.initCharts();
            });
        },
        updateCharts() {
            if (this.charts.customer) {
                this.charts.customer.data.labels = this.stats.customer_growth.map(d => d.label);
                this.charts.customer.data.datasets[0].data = this.stats.customer_growth.map(d => d.count);
                this.charts.customer.update();
            }
            if (this.charts.voucher) {
                this.charts.voucher.data.datasets[0].data = [
                    this.stats.voucher_sales_today,
                    this.stats.voucher_sales_yesterday,
                    this.stats.voucher_sales_week,
                    this.stats.voucher_sales_month,
                ];
                this.charts.voucher.update();
            }
        },
        async fetchStats() {
            try {
                const params = new URLSearchParams(window.location.search);
                const res = await fetch('{{ route("admin.dashboard.stats") }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    this.stats = data;
                    this.live = true;
                    this.lastUpdate = new Date().toLocaleTimeString();
                    this.updateCharts();
                }
            } catch (e) {
                this.live = false;
            }
        },
        startPolling() {
            this.fetchStats();
            this.timer = setInterval(() => this.fetchStats(), this.interval);
        },
        restartPolling() {
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => this.fetchStats(), this.interval);
        }
    }
}
</script>
@endsection
