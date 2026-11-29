@extends('layouts.admin')

@section('title', 'Edit Router - Hotspot Manager')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <x-page-header title="Edit Router" :subtitle="strtoupper($mode) . ' Mode — ' . $router->name . ' — ' . $router->ip_address">
        <x-slot:actions>
            <x-btn variant="neutral" outline href="{{ route('admin.routers.show', $router->id) }}">Back to Router</x-btn>
        </x-slot:actions>
    </x-page-header>

    @if ($mode === 'radius')
    {{-- ================= RADIUS MODE FORM ================= --}}
    <form method="POST" action="{{ route('admin.routers.update', $router->id) }}" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="auth_mode" value="radius" />

        <x-card title="Router Information" subtitle="Everything FreeRADIUS needs to authenticate this router and account its sessions">
            <div class="space-y-5">
                <x-field label="Router Name" hint="Identifies this router to you. FreeRADIUS calls the same router a NAS client, declared in clients.conf as client &lt;this name&gt;." required :error="$errors->first('name')">
                    <x-input id="name" name="name" value="{{ old('name', $router->name) }}" required placeholder="e.g. Main Office Router" :error="$errors->has('name')" />
                </x-field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="Router Public IP" hint="The address FreeRADIUS sees on the wire, so a router behind NAT is listed by its public address." required :error="$errors->first('ip_address')">
                        <x-input id="ip_address" name="ip_address" value="{{ old('ip_address', $router->ip_address) }}" required placeholder="139.162.18.11" :error="$errors->has('ip_address')" />
                    </x-field>
                    <x-field label="Shared Secret" hint="Identical in exactly two places: the MikroTik RADIUS client, and the clients.conf block for this router. A placeholder like 12345678 is guessable, so replace it." required :error="$errors->first('radius_secret')">
                        <x-input id="radius_secret" name="radius_secret" type="password" value="{{ old('radius_secret', $router->radius_secret) }}" required placeholder="••••••••••••••••" :error="$errors->has('radius_secret')" />
                    </x-field>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <x-field label="Authentication Port" hint="UDP 1812 by default." required :error="$errors->first('radius_port')">
                        <x-input id="radius_port" name="radius_port" type="number" value="{{ old('radius_port', $router->radius_port ?? '1812') }}" required min="1" max="65535" :error="$errors->has('radius_port')" />
                    </x-field>
                    <x-field label="Accounting Port" hint="UDP 1813 by default." required :error="$errors->first('accounting_port')">
                        <x-input id="accounting_port" name="accounting_port" type="number" value="{{ old('accounting_port', $router->accounting_port ?? '1813') }}" required min="1" max="65535" :error="$errors->has('accounting_port')" />
                    </x-field>
                    <x-field label="CoA / Disconnect Port" hint="Optional. 3799 is the RFC 5176 CoA/Disconnect port. MikroTik does not listen for CoA, so this records intent rather than changing behaviour." :error="$errors->first('coa_port')">
                        <x-input id="coa_port" name="coa_port" type="number" value="{{ old('coa_port', $router->coa_port ?? '1813') }}" min="1" max="65535" :error="$errors->has('coa_port')" />
                    </x-field>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="RADIUS Server Host / IP" hint="Optional. FreeRADIUS address the router sends to. It must be reachable from the router, so a private address such as a WSL or LAN IP will not do." :error="$errors->first('radius_server')">
                        <x-input id="radius_server" name="radius_server" value="{{ old('radius_server', $router->radius_server) }}" placeholder="radius.example.com or 203.0.113.10" :error="$errors->has('radius_server')" />
                    </x-field>
                    <x-field label="Interim Accounting Interval" hint="Optional. RouterOS radius-interim-update format." :error="$errors->first('interim_interval')">
                        <x-input id="interim_interval" name="interim_interval" value="{{ old('interim_interval', $router->interim_interval ?? '00:05:00') }}" placeholder="00:05:00" :error="$errors->has('interim_interval')" />
                    </x-field>
                </div>
            </div>
        </x-card>

        <div class="flex items-center gap-3">
            <x-btn type="submit" variant="primary">Update Router</x-btn>
            <x-btn variant="neutral" outline href="{{ route('admin.routers.show', $router->id) }}">Cancel</x-btn>
        </div>
    </form>
    @else
    {{-- ================= API MODE FORM ================= --}}
    <form method="POST" action="{{ route('admin.routers.update', $router->id) }}" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="auth_mode" value="api" />

        <x-card title="Router Information">
            <div class="space-y-5">
                <x-field label="Router Name" required :error="$errors->first('name')">
                    <x-input id="name" name="name" value="{{ old('name', $router->name) }}" required placeholder="e.g. Main Office Router" :error="$errors->has('name')" />
                </x-field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="IP Address" required :error="$errors->first('ip_address')">
                        <x-input id="ip_address" name="ip_address" value="{{ old('ip_address', $router->ip_address) }}" required placeholder="192.168.1.1" :error="$errors->has('ip_address')" />
                    </x-field>
                    <x-field label="API Port" required :error="$errors->first('api_port')">
                        <x-input id="api_port" name="api_port" type="number" value="{{ old('api_port', $router->api_port) }}" required min="1" max="65535" :error="$errors->has('api_port')" />
                    </x-field>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-field label="Username" required :error="$errors->first('username')">
                        <x-input id="username" name="username" value="{{ old('username', $router->username) }}" required placeholder="admin" :error="$errors->has('username')" />
                    </x-field>
                    <x-field label="Password" hint="Leave blank to keep the current password." :error="$errors->first('password')">
                        <x-input id="password" name="password" type="password" value="" placeholder="••••••" :error="$errors->has('password')" />
                    </x-field>
                </div>
            </div>
        </x-card>

        <div class="flex items-center gap-3">
            <x-btn type="submit" variant="primary">Update Router</x-btn>
            <x-btn variant="neutral" outline href="{{ route('admin.routers.show', $router->id) }}">Cancel</x-btn>
        </div>
    </form>
    @endif
</div>
@endsection