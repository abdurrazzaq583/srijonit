<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin Panel')</title>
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
                window.dispatchEvent(new Event('themechange'));
            };
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />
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
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold leading-tight">Super Admin</p>
                    <p class="truncate text-[10px] uppercase tracking-wider opacity-75">Hotspot SaaS</p>
                </div>
            </div>

            <nav class="app-nav flex-1 overflow-y-auto">
                @php
                    $navItems = [
                        ['route' => 'sa.dashboard', 'label' => 'Dashboard', 'icon' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>'],
                        ['route' => 'sa.admins.index', 'label' => 'ISP Admins', 'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
                        ['route' => 'sa.invoices.index', 'label' => 'Invoices', 'icon' => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>'],
                        ['route' => 'sa.isp-packages.index', 'label' => 'ISP Packages', 'icon' => '<path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>'],
                        ['route' => 'sa.settings.index', 'label' => 'Settings', 'icon' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'],
                    ];
                @endphp

                <ul class="menu w-full min-w-0 px-3">
                    @foreach ($navItems as $item)
                        @php
                            $isActive = request()->routeIs($item['route']) ||
                                ($item['route'] !== 'sa.dashboard' && request()->routeIs(Str::before($item['route'], '.') . '.*'));
                        @endphp
                        <li>
                            <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'menu-active' : '' }}">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="border-t border-base-300/60 p-3">
                <div class="flex items-center gap-3 px-3 py-2">
                    <x-avatar :name="Auth::guard('superadmin')->user()->username ?? 'S'" size="w-8" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ Auth::guard('superadmin')->user()->full_name ?? 'Super Admin' }}</p>
                        <p class="truncate text-xs text-base-content/60">Platform Administrator</p>
                    </div>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" @click="sidebarOpen = !sidebarOpen" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <div class="hidden lg:flex items-center gap-2 text-sm text-base-content/60">@yield('breadcrumb')</div>

                <div class="ml-auto flex items-center gap-1.5">
                    <button type="button" onclick="toggleTheme()" class="btn btn-ghost btn-square btn-sm" title="Toggle light/dark theme" aria-label="Toggle theme">
                        <svg class="h-5 w-5 theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                        <svg class="h-5 w-5 theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                    </button>

                    <div class="profile-wrap relative">
                        <button type="button" onclick="this.closest('.profile-wrap').classList.toggle('open')" class="btn btn-ghost btn-sm gap-2 px-2" aria-label="Account menu">
                            <x-avatar :name="Auth::guard('superadmin')->user()->username ?? 'S'" size="w-8" />
                            <span class="hidden text-sm font-medium md:block">{{ Auth::guard('superadmin')->user()->full_name ?? 'Super Admin' }}</span>
                            <svg class="h-4 w-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </button>
                        <ul class="menu profile-menu w-56 rounded-box border border-base-300 bg-base-100 p-2 shadow-xl">
                            <li class="menu-title px-3 py-2">
                                <span class="block truncate text-sm font-semibold text-base-content">{{ Auth::guard('superadmin')->user()->full_name ?? 'Super Admin' }}</span>
                                <span class="block truncate text-xs font-normal text-base-content/60">{{ Auth::guard('superadmin')->user()->email ?? '' }}</span>
                            </li>
                            <li><a href="{{ route('sa.settings.index') }}">Settings</a></li>
                            <li><form method="POST" action="{{ route('sa.logout') }}">
                                @csrf
                                <button type="submit"><span class="text-error">Logout</span></button>
                            </form></li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="app-content flex-1 p-4 lg:p-6">
                <x-flash />
                @yield('content')
            </main>

            <footer class="border-t border-base-300 bg-base-100 px-4 py-4 text-center text-xs text-base-content/50">
                Hotspot SaaS Platform &copy; {{ date('Y') }}. Super Admin Control Panel.
            </footer>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
        document.addEventListener('click', function (e) {
            document.querySelectorAll('.profile-wrap.open').forEach(function (w) {
                if (!w.contains(e.target)) w.classList.remove('open');
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
