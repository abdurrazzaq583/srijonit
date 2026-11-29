@php
    use App\Models\Setting;

    $companyName = Setting::get('company_name', Setting::get('site_name', 'Hotspot Manager'));
    $companyLogo = Setting::get('logo_url');
    $themeColor = Setting::get('theme_color', '#8b5cf6');
    $appSide = session('app_side', 'hotspot');
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hotspot Manager')</title>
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
        :root { --sidebar-width: 17rem; }
        [x-cloak] { display: none !important; }
        .profile-menu { display: none; position: absolute; right: 0; top: 100%; z-index: 999; margin-top: 0.5rem; }
        .profile-wrap.open .profile-menu { display: block; }
    </style>
</head>
<body class="min-h-dvh bg-base-100 font-sans text-base-content antialiased" x-data="{ sidebarOpen: false }">

    <div class="app-shell">
        <aside class="app-sidebar" :class="sidebarOpen ? 'is-open' : ''" x-cloak @click.outside="sidebarOpen = false">
            <div class="app-brand">
                @if ($companyLogo)
                    <img src="{{ $companyLogo }}" class="h-8 w-8 rounded bg-base-100/20 object-contain p-0.5" alt="Logo">
                @endif
                <span class="truncate text-sm font-bold tracking-tight">{{ $companyName }}</span>
            </div>

            {{-- Client Search --}}
            <div class="shrink-0 px-3 pt-3" x-data="clientSearch()" @click.outside="open = false">
                <label class="input input-sm w-full">
                    <svg class="h-4 w-4 shrink-0 text-base-content/50" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input x-model="query" @input="search()" @focus="open = results.length > 0" type="search" placeholder="Search clients…" class="grow">
                </label>
                <div x-show="open" x-cloak class="absolute inset-x-3 z-50 mt-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xl">
                    <p class="border-b border-base-300 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Search Results</p>
                    <p x-show="results.length === 0" class="px-3 py-3 text-xs text-base-content/60">No clients found</p>
                    <template x-for="client in results" :key="client.url">
                        <a :href="client.url" class="block border-b border-base-200 px-3 py-2 last:border-0 hover:bg-base-200">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold text-base-content" x-text="client.username"></p>
                                <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold"
                                      :class="client.is_active ? 'bg-success/15 text-success' : 'bg-base-200 text-base-content/60'"
                                      x-text="client.is_active ? 'Active' : 'Inactive'"></span>
                            </div>
                            <p class="mt-0.5 truncate text-[11px] text-base-content/60">
                                <span x-text="client.name"></span>
                                <span class="mx-1 opacity-40">•</span>
                                <span x-text="typeLabel(client.registered_by)"></span>
                            </p>
                        </a>
                    </template>
                </div>
            </div>

            <nav class="app-nav flex-1 overflow-y-auto">
                @include('layouts.admin-nav')
            </nav>
        </aside>

        @php
            $adminUser = Auth::guard('admin')->user();
            $adminName = $adminUser->full_name ?? 'Admin';
            $adminEmail = $adminUser->email ?? '';
            $adminAvatar = $adminUser->avatar ?? null;
        @endphp

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" @click="sidebarOpen = !sidebarOpen" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <div class="ml-auto flex items-center gap-1.5">
                    {{-- Mode Toggle: Hotspot | PPPoE --}}
                    <div class="join hidden sm:flex">
                        @foreach (['hotspot' => 'Hotspot', 'pppoe' => 'PPPoE'] as $key => $label)
                            <form method="POST" action="{{ route('admin.switchSide') }}" class="m-0 join-item">
                                @csrf
                                <input type="hidden" name="side" value="{{ $key }}">
                                <button type="submit"
                                    {{ $appSide === $key ? 'disabled' : '' }}
                                    class="btn btn-xs {{ $appSide === $key ? 'btn-primary' : 'btn-ghost btn-neutral' }}">
                                    {{ $label }}
                                </button>
                            </form>
                        @endforeach
                    </div>

                    {{-- Day/Night Toggle --}}
                    <button type="button" onclick="toggleTheme()" class="btn btn-ghost btn-square btn-sm" title="Toggle light/dark theme" aria-label="Toggle theme">
                        <svg class="h-5 w-5 theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/>
                        </svg>
                        <svg class="h-5 w-5 theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>
                        </svg>
                    </button>

                    {{-- Notification Bell --}}
                    <button type="button" class="btn btn-ghost btn-square btn-sm" title="Notifications" aria-label="Notifications">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.85 23.85 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                        </svg>
                        <span class="absolute end-1.5 top-1.5 h-2 w-2 rounded-full bg-error"></span>
                    </button>

                    {{-- User Profile Dropdown --}}
                    <div class="profile-wrap relative">
                        <button type="button" onclick="this.closest('.profile-wrap').classList.toggle('open')"
                                class="btn btn-ghost btn-sm h-auto min-h-0 max-w-40 gap-2 px-2 py-1" aria-label="Account menu">
                            <x-avatar :src="$adminAvatar" :name="$adminName" size="w-8" />
                            <span class="hidden max-w-28 truncate text-sm font-medium md:block">{{ $adminName }}</span>
                            <svg class="hidden h-4 w-4 opacity-60 md:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </button>

                        <ul class="menu profile-menu w-60 rounded-box border border-base-300 bg-base-100 p-2 shadow-xl">
                            <li class="menu-title px-3 py-2">
                                <span class="block truncate text-sm font-semibold text-base-content">{{ $adminName }}</span>
                                <span class="block truncate text-xs font-normal text-base-content/60">{{ $adminEmail }}</span>
                            </li>
                            <li><a href="{{ route('admin.profile.edit') }}">
                                <svg class="h-4 w-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                Profile
                            </a></li>
                            <li><a href="{{ route('admin.settings.index') }}">
                                <svg class="h-4 w-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                Settings
                            </a></li>
                            <li><a href="{{ route('admin.plan.select') }}">
                                <svg class="h-4 w-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                                My Package
                            </a></li>
                            <li><form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit">
                                    <svg class="h-4 w-4 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                                    <span class="text-error">Logout</span>
                                </button>
                            </form></li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="app-content w-full max-w-full p-6">
                <x-flash />
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
    <script>
        function clientSearch() {
            return {
                query: '', results: [], open: false, timer: null,
                typeLabels: {
                    admin: 'Fixt Client',
                    voucher: 'Voucher',
                    self: 'Self-Reg',
                },
                typeLabel(type) { return this.typeLabels[type] || 'Client'; },
                search() {
                    clearTimeout(this.timer);
                    if (this.query.trim().length < 2) { this.results = []; this.open = false; return; }
                    this.timer = setTimeout(async () => {
                        try {
                            const res = await fetch('{{ route('admin.clients.search') }}?q=' + encodeURIComponent(this.query.trim()));
                            const data = await res.json();
                            this.results = data.clients || [];
                            this.open = true;
                        } catch (e) { this.results = []; }
                    }, 250);
                },
            };
        }

        document.addEventListener('click', function (e) {
            document.querySelectorAll('.profile-wrap.open').forEach(function (w) {
                if (!w.contains(e.target)) w.classList.remove('open');
            });
        });
    </script>
</body>
</html>
