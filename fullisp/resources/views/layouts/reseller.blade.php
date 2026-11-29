@php
    $reseller = Auth::guard('reseller')->user();
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reseller Panel')</title>
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('hotspot-theme'); } catch (e) {}
            var theme = saved || (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
            document.documentElement.setAttribute('data-theme', theme);
            window.toggleTheme = function () {
                var t = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', t);
                try { localStorage.setItem('hotspot-theme', t); } catch (e) {}
            };
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />
    @stack('styles')
    <style>
        :root { --sidebar-width: 11rem; }
        [x-cloak] { display: none !important; }
        .profile-menu { display: none; position: absolute; right: 0; top: 100%; z-index: 999; margin-top: 0.5rem; }
        .profile-wrap.open .profile-menu { display: block; }
    </style>
</head>
<body class="min-h-dvh bg-base-100 font-sans text-base-content antialiased" x-data="{ sidebarOpen: false }">
    <div class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak></div>

    <div class="app-shell">
        <aside class="app-sidebar" :class="sidebarOpen ? 'is-open' : ''" x-cloak>
            <div class="app-brand">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-base-100/20">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold">Reseller Panel</p>
                    <p class="truncate text-xs opacity-75">{{ $reseller->full_name ?? '' }}</p>
                </div>
            </div>

            <nav class="app-nav flex-1 overflow-y-auto">
                @php
                    $allNavItems = [
                        ['route' => 'reseller.dashboard', 'module' => 'dashboard', 'label' => 'Dashboard', 'icon' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>'],
                        ['route' => 'reseller.hotspot-users.index', 'module' => 'hotspot_users', 'label' => 'Hotspot Users', 'icon' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/>'],
                        ['route' => 'reseller.hierarchy.index', 'module' => 'hierarchy', 'label' => 'Manage Users', 'icon' => '<rect x="16" y="16" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="9" y="2" width="6" height="6" rx="1"/><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M12 12V8"/>'],
                        ['route' => 'reseller.recharges.index', 'module' => 'recharges', 'label' => 'Recharge', 'icon' => '<path d="M21 12a9 9 0 1 1-9-9"/><path d="M21 3v6h-6"/>'],
                        ['route' => 'reseller.access-points.index', 'module' => 'access_points', 'label' => 'Access Points', 'icon' => '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" x2="12.01" y1="20" y2="20"/>'],
                        ['route' => 'reseller.invoices.report', 'module' => 'invoices', 'label' => 'Invoice Reports', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>'],
                        ['route' => 'reseller.routers.index', 'module' => 'routers', 'label' => 'Routers', 'icon' => '<rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/>'],
                        ['route' => 'reseller.clients.index', 'module' => 'clients', 'label' => 'Clients', 'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
                        ['route' => 'reseller.packages.index', 'module' => 'packages', 'label' => 'Packages', 'icon' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>'],
                        ['route' => 'reseller.vouchers.index', 'module' => 'vouchers', 'label' => 'Vouchers', 'icon' => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>'],
                        ['route' => 'reseller.payments.index', 'module' => 'payments', 'label' => 'Payments', 'icon' => '<rect width="20" height="14" x="1" y="5" rx="2"/><line x1="1" x2="23" y1="10" y2="10"/>'],
                        ['route' => 'reseller.reports.index', 'module' => 'reports', 'label' => 'Reports', 'icon' => '<path d="M12 3v12"/><path d="m5 10 7 5 7-5"/><path d="M4 21h16"/>'],
                        ['route' => 'reseller.expenses.index', 'module' => 'expenses', 'label' => 'Expenses', 'icon' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>'],
                        ['route' => 'reseller.tickets.index', 'module' => null, 'label' => 'Tickets', 'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
                        ['route' => 'reseller.staff.index', 'module' => 'staff', 'label' => 'Staff', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
                        ['route' => 'reseller.settings.index', 'module' => 'settings', 'label' => 'Settings', 'icon' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'],
                    ];
                    $navItems = collect($allNavItems)->filter(function ($item) use ($reseller) {
                        return $item['module'] === null || $reseller->canModule($item['module']);
                    })->values()->all();
                @endphp
                <ul class="menu w-full min-w-0 px-3">
                    @foreach ($navItems as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" class="{{ request()->routeIs($item['route'].'*') ? 'menu-active' : '' }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" @click="sidebarOpen = !sidebarOpen" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
                </button>

                <div class="ml-auto flex items-center gap-1.5">
                    <button type="button" onclick="toggleTheme()" class="btn btn-ghost btn-square btn-sm" title="Toggle light/dark theme" aria-label="Toggle theme">
                        <svg class="h-5 w-5 theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                        <svg class="h-5 w-5 theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                    </button>

                    <div class="profile-wrap relative">
                        <button type="button" onclick="this.closest('.profile-wrap').classList.toggle('open')" class="btn btn-ghost btn-sm btn-circle" aria-label="Account menu">
                            <x-avatar :name="$reseller->full_name ?? 'R'" size="w-8" />
                        </button>
                        <ul class="menu profile-menu w-56 rounded-box border border-base-300 bg-base-100 p-2 shadow-xl">
                            <li class="menu-title px-3 py-2">
                                <span class="block truncate text-sm font-semibold text-base-content">{{ $reseller->full_name ?? '' }}</span>
                                <span class="block truncate text-xs font-normal text-base-content/60">{{ $reseller->email ?? '' }}</span>
                            </li>
                            <li><a href="{{ route('reseller.settings.index') }}">Settings</a></li>
                            <li><form method="POST" action="{{ route('reseller.logout') }}">
                                @csrf
                                <button type="submit"><span class="text-error">Logout</span></button>
                            </form></li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="app-content flex-1 p-4 lg:p-6">
                @if(session('impersonator_admin_id'))
                    <div class="mb-4 flex items-center justify-between rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                        <span>You are impersonating as {{ $reseller->full_name }}.</span>
                        <form method="POST" action="{{ route('reseller.impersonate.stop') }}">
                            @csrf
                            <button class="rounded-lg border border-amber-400/40 px-3 py-1 text-xs text-amber-100 hover:bg-amber-500/20">Return to Admin</button>
                        </form>
                    </div>
                @endif
                <x-flash />
                @yield('content')
            </main>

            <footer class="border-t border-base-300 bg-base-100 px-6 py-3 text-center text-xs text-base-content/50">Reseller Panel</footer>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => { if (window.lucide) lucide.createIcons(); });
        document.addEventListener('click', function (e) {
            document.querySelectorAll('.profile-wrap.open').forEach(function (w) {
                if (!w.contains(e.target)) w.classList.remove('open');
            });
        });
    </script>
</body>
</html>
