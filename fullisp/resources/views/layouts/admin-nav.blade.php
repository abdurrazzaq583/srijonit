@php
    $admin = Auth::guard('admin')->user();
    $appSide = session('app_side', 'hotspot');
@endphp

<ul class="menu w-full min-w-0 px-3" x-data="{ openMenu: null, toggleMenu(name) { this.openMenu = this.openMenu === name ? null : name; } }">
    @if ($appSide === 'hotspot' && $admin->hasService('hotspot'))
    {{-- Dashboard --}}
    @if ($admin->canModule('dashboard'))
    <li>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Dashboard</span>
        </a>
    </li>
    @endif

    {{-- Clients (with submenu) --}}
    @if ($admin->canModule('clients'))
    @php $clientsActive = request()->routeIs('admin.clients.*'); @endphp
    <li>
        <button type="button" @click="toggleMenu('clients')"
            class="menu-dropdown-toggle {{ $clientsActive ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>Clients</span>
        </button>
        <ul class="menu-dropdown" :class="openMenu === 'clients' ? 'menu-dropdown-show' : ''">
            @php $rb = request('registered_by'); @endphp
            <li><a href="{{ route('admin.clients.index') }}" class="{{ ($rb === null && request()->routeIs('admin.clients.index')) ? 'menu-active' : '' }}">All Client</a></li>
            <li><a href="{{ route('admin.clients.index', ['registered_by' => 'admin']) }}" class="{{ $rb === 'admin' ? 'menu-active' : '' }}">Fix Client</a></li>
            <li><a href="{{ route('admin.clients.index', ['registered_by' => 'self']) }}" class="{{ $rb === 'self' ? 'menu-active' : '' }}">Self-Reg</a></li>
            <li><a href="{{ route('admin.clients.index', ['registered_by' => 'voucher']) }}" class="{{ $rb === 'voucher' ? 'menu-active' : '' }}">Voucher</a></li>
        </ul>
    </li>
    @endif

    {{-- Packages --}}
    @if ($admin->canModule('packages'))
    @php $pkgActive = request()->routeIs('admin.packages.*'); @endphp
    <li>
        <button type="button" @click="toggleMenu('packages')"
            class="menu-dropdown-toggle {{ $pkgActive ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>
            </svg>
            <span>Packages</span>
        </button>
        <ul class="menu-dropdown" :class="openMenu === 'packages' ? 'menu-dropdown-show' : ''">
            <li><a href="{{ route('admin.packages.index') }}" class="{{ request()->routeIs('admin.packages.index') ? 'menu-active' : '' }}">All Packages</a></li>
            <li><a href="{{ route('admin.packages.create') }}" class="{{ request()->routeIs('admin.packages.create') ? 'menu-active' : '' }}">Add Package</a></li>
            @if (\App\Support\ConnectionMode::hotspot() !== 'radius')
            <li><a href="{{ route('admin.selling-packages.index') }}" class="{{ request()->routeIs('admin.selling-packages.*') ? 'menu-active' : '' }}">Selling Packages</a></li>
            @endif
        </ul>
    </li>
    @endif

    {{-- Vouchers (with submenu) --}}
    @if ($admin->canModule('vouchers'))
    @php $vouActive = request()->routeIs('admin.vouchers.*'); @endphp
    <li>
        <button type="button" @click="toggleMenu('vouchers')"
            class="menu-dropdown-toggle {{ $vouActive ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M21 5H3"/><path d="M18 10H6"/><path d="M7 15h10"/>
            </svg>
            <span>Vouchers</span>
        </button>
        <ul class="menu-dropdown" :class="openMenu === 'vouchers' ? 'menu-dropdown-show' : ''">
            <li><a href="{{ route('admin.vouchers.index') }}" class="{{ request()->routeIs('admin.vouchers.index') ? 'menu-active' : '' }}">All Vouchers</a></li>
            <li><a href="{{ route('admin.vouchers.generateForm') }}" class="{{ request()->routeIs('admin.vouchers.generateForm') ? 'menu-active' : '' }}">Generate Voucher</a></li>
            <li><a href="{{ route('admin.vouchers.printList') }}" class="{{ request()->routeIs('admin.vouchers.printList') ? 'menu-active' : '' }}">Print Vouchers</a></li>
        </ul>
    </li>
    @endif

    {{-- Payments --}}
    @if ($admin->canModule('payments'))
    <li>
        <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="10" y1="5" x2="10" y2="19"/>
            </svg>
            <span>Payments</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.invoices.index') }}" class="{{ request()->routeIs('admin.invoices.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>
            </svg>
            <span>Invoices</span>
        </a>
    </li>
    @endif

    {{-- Routers --}}
    @if ($admin->canModule('routers'))
    <li>
        <a href="{{ route('admin.routers.index') }}" class="{{ request()->routeIs('admin.routers.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M13.5 3 12 8.5h2.5v2.5L17 6h-1.5z"/><path d="M12 8.5H7.5L9.5 13"/>
            </svg>
            <span>Routers</span>
        </a>
    </li>
    @endif

    {{-- Access Points (Device Watcher) --}}
    @if ($admin->canModule('routers'))
    <li>
        <a href="{{ route('admin.access-points.index') }}" class="{{ request()->routeIs('admin.access-points.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" x2="12.01" y1="20" y2="20"/>
            </svg>
            <span>Access Points</span>
        </a>
    </li>
    @endif

    {{-- Reports --}}
    @if ($admin->canModule('reports'))
    <li>
        <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>Reports</span>
        </a>
    </li>
    @endif

    {{-- Hotspot Doctor (Net Doctor reports) --}}
    @if ($admin->canModule('reports'))
    <li>
        <a href="{{ route('admin.doctor.index') }}" class="{{ request()->routeIs('admin.doctor.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M11 2v4"/><path d="M13 2v4"/><path d="M5 10h14"/><path d="M6 10a6 6 0 0 0 12 0"/><path d="M12 16v2a4 4 0 0 0 8 0v-3"/><circle cx="20" cy="12" r="2"/>
            </svg>
            <span>Hotspot Doctor</span>
        </a>
    </li>
    @endif

    {{-- Expenses --}}
    @if ($admin->canModule('expenses'))
    <li>
        <a href="{{ route('admin.expenses.index') }}" class="{{ request()->routeIs('admin.expenses.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
            <span>Expenses</span>
        </a>
    </li>
    @endif

    {{-- Resellers --}}
    @if ($admin->canModule('resellers'))
    <li>
        <a href="{{ route('admin.resellers.index') }}" class="{{ request()->routeIs('admin.resellers.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>Resellers</span>
        </a>
    </li>
    @endif

    {{-- Reseller Recharges --}}
    @if ($admin->canModule('resellers'))
    <li>
        <a href="{{ route('admin.reseller-recharges.index') }}" class="{{ request()->routeIs('admin.reseller-recharges.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M21 12a9 9 0 1 1-9-9"/><path d="M21 3v6h-6"/>
            </svg>
            <span>Reseller Recharges</span>
        </a>
    </li>
    @endif

    {{-- Reseller Tickets --}}
    @if ($admin->canModule('resellers'))
    <li>
        <a href="{{ route('admin.reseller-tickets.index') }}" class="{{ request()->routeIs('admin.reseller-tickets.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <span>Reseller Tickets</span>
        </a>
    </li>
    @endif

    {{-- Settings --}}
    @if ($admin->canModule('settings'))
    <li>
        <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            <span>Settings</span>
        </a>
    </li>
    @endif

    {{-- Subscription --}}
    <li>
        <a href="{{ route('admin.subscription.index') }}" class="{{ request()->routeIs('admin.subscription.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span>Subscription</span>
        </a>
    </li>
    @else
    {{-- ===== PPPoE / ISP Billing nav ===== --}}
    @if ($admin->hasService('pppoe'))
    <li>
        <a href="{{ route('admin.pppoe.dashboard') }}" class="{{ request()->routeIs('admin.pppoe.dashboard') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>ISP Dashboard</span>
        </a>
    </li>
    @endif

    @if ($admin->canModule('pppoe') && $admin->hasService('pppoe'))
    <li class="menu-title"><hr class="my-1 border-base-300 opacity-60"></li>

    <li>
        <a href="{{ route('admin.pppoe.routers') }}" class="{{ request()->routeIs('admin.pppoe.routers') || request()->routeIs('admin.pppoe.users.*') || request()->routeIs('admin.pppoe.profiles.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
            </svg>
            <span>Routers / Users</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.clients.index') }}" class="{{ request()->routeIs(['admin.pppoe.clients.index', 'admin.pppoe.clients.store', 'admin.pppoe.clients.create', 'admin.pppoe.clients.edit', 'admin.pppoe.clients.update', 'admin.pppoe.clients.destroy']) ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>PPPoE Clients</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.clients.create') }}" class="{{ request()->routeIs('admin.pppoe.clients.create') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>
            </svg>
            <span>Add PPPoE Client</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.settings.index') }}" class="{{ request()->routeIs('admin.pppoe.settings.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            <span>PPPoE Setting</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.users.all') }}" class="{{ request()->routeIs('admin.pppoe.users.all') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>All PPPoE Users</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.olt.index') }}" class="{{ request()->routeIs('admin.pppoe.olt.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M2 12c5-7 15-7 20 0"/><path d="M6 12c3-3.5 9-3.5 12 0"/><path d="M10 12c1.3-1.5 2.7-1.5 4 0"/>
            </svg>
            <span>OLT / ONU</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.branches.index') }}" class="{{ request()->routeIs('admin.pppoe.branches.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M3 21h18"/><path d="M5 21V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v13"/><path d="M9 21v-4h6v4"/>
            </svg>
            <span>Branches</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.zones.index') }}" class="{{ request()->routeIs('admin.pppoe.zones.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M12 21s-7-5.2-7-11a7 7 0 0 1 14 0c0 5.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>
            </svg>
            <span>Zones</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.clients.static') }}" class="{{ request()->routeIs('admin.pppoe.clients.static') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
            <span>ISP Clients</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.btrc.index') }}" class="{{ request()->routeIs('admin.pppoe.btrc.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M21 12a9 9 0 1 1-9-9"/><path d="M21 3v6h-6"/>
            </svg>
            <span>BTRC Logs</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.logs') }}" class="{{ request()->routeIs('admin.pppoe.logs') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M4 6h16M4 12h16M4 18h7"/><circle cx="16" cy="18" r="1.5"/><circle cx="19" cy="12" r="1.5"/><circle cx="7" cy="6" r="1.5"/>
            </svg>
            <span>Syslog / Logs</span>
        </a>
    </li>

    <li class="menu-title pt-3"><span>Tools</span></li>

    <li>
        <a href="{{ route('admin.pppoe.diagram') }}" class="{{ request()->routeIs('admin.pppoe.diagram') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="18" cy="5" r="2"/><circle cx="6" cy="12" r="2"/><circle cx="18" cy="19" r="2"/><path d="m8.2 10.9 7.6-4.8M8.2 13.1l7.6 4.8"/></svg>
            <span>Network Diagram</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.monitor.index') }}" class="{{ request()->routeIs('admin.pppoe.monitor.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 12h4l2-7 4 14 2-7h6"/></svg>
            <span>Network Monitor</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.log-server.index') }}" class="{{ request()->routeIs('admin.pppoe.log-server.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="18" cy="6" r="1.5"/><circle cx="18" cy="12" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg>
            <span>Log Server / NAT</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.traffic.index') }}" class="{{ request()->routeIs('admin.pppoe.traffic.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/></svg>
            <span>Traffic Graphs</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.audit.index') }}" class="{{ request()->routeIs('admin.pppoe.audit.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            <span>Audit Trail</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.google-map') }}" class="{{ request()->routeIs('admin.pppoe.google-map') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span>Coverage Map</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.inventory') }}" class="{{ request()->routeIs('admin.pppoe.inventory') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/></svg>
            <span>Inventory</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.hrm') }}" class="{{ request()->routeIs('admin.pppoe.hrm') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>HRM / Staff</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.message') }}" class="{{ request()->routeIs('admin.pppoe.message') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Messaging</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.self-care') }}" class="{{ request()->routeIs('admin.pppoe.self-care') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            <span>Self Care</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.user-activity') }}" class="{{ request()->routeIs('admin.pppoe.user-activity') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 8v4l3 3M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>
            <span>User Activity</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.software-support') }}" class="{{ request()->routeIs('admin.pppoe.software-support') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9.06 11.9a3 3 0 1 1 4.24-4.24M15.5 14.5a3 3 0 1 0 4.24-4.24M12.73 13.5l2-2a1 1 0 0 0-1.41-1.41l-2 2M6.5 19.5A2.5 2.5 0 0 1 7 14.5"/></svg>
            <span>Software Support</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.bin') }}" class="{{ request()->routeIs('admin.pppoe.bin') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
            <span>Bin</span>
        </a>
    </li>

    <li>
        <a href="{{ route('admin.pppoe.report') }}" class="{{ request()->routeIs('admin.pppoe.report') || request()->routeIs('admin.pppoe.funds') || request()->routeIs('admin.pppoe.expense') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
            <span>Report / Funds</span>
        </a>
    </li>

    <li class="menu-title"><hr class="my-1 border-base-300 opacity-60"></li>
    <li>
        <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            <span>Settings</span>
        </a>
    </li>
    @endif
    @endif

    @if ($admin->hasService('static') && $admin->canModule('static'))
    <li class="menu-title"><hr class="my-1 border-base-300 opacity-60"></li>
    <li>
        <a href="{{ route('admin.static.index') }}" class="{{ request()->routeIs('admin.static.*') ? 'menu-active' : '' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M4 4h16v16H4z"/><path d="M4 9h16"/><path d="M9 20V9"/>
            </svg>
            <span>Static IP</span>
        </a>
    </li>
    @endif
</ul>
