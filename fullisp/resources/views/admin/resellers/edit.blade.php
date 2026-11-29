@extends('layouts.admin')

@section('content')
<div class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold text-white mb-6">Edit Reseller</h1>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        @if ($errors->any())
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl">
            <p class="text-sm text-red-400">{{ $errors->first() }}</p>
        </div>
        @endif

        <form method="POST" action="{{ route('admin.resellers.update', $reseller->id) }}" class="space-y-4" id="resellerForm">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $reseller->full_name) }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Email *</label>
                    <input type="email" name="email" value="{{ old('email', $reseller->email) }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $reseller->phone) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Credit Limit</label>
                    <input type="number" name="credit_limit" min="0" step="0.01" value="{{ old('credit_limit', $reseller->credit_limit) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Parent Reseller</label>
                    <select name="parent_id" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                        <option value="">None</option>
                        @foreach($parentResellers ?? [] as $p)
                            <option value="{{ $p->id }}" {{ old('parent_id', $reseller->parent_id) == $p->id ? 'selected' : '' }}>{{ $p->full_name }} ({{ $p->username }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Client ID Prefix</label>
                    <input type="text" name="id_prefix" value="{{ old('id_prefix', $reseller->id_prefix) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white" placeholder="e.g. RS01-">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Client ID Infix</label>
                    <input type="text" name="id_infix" value="{{ old('id_infix', $reseller->id_infix) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white" placeholder="e.g. /23/">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Client ID Postfix</label>
                    <input type="text" name="id_postfix" value="{{ old('id_postfix', $reseller->id_postfix) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white" placeholder="e.g. -BD">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Client ID Padding</label>
                    <input type="number" name="id_padding" min="1" max="12" value="{{ old('id_padding', $reseller->id_padding ?? 4) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Next Client ID #</label>
                    <input type="number" name="id_next" min="1" value="{{ old('id_next', $reseller->id_next ?? 1) }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                </div>
                <div class="flex items-center">
                    <label class="flex items-center text-sm text-gray-300">
                        <input type="checkbox" name="prorate_days" value="1" @checked(old('prorate_days', $reseller->prorate_days)) class="mr-2">
                        Pro-rate enabled days (extend expiry while disabled)
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-700/50">
                <label class="block text-sm font-medium text-gray-300 mb-3">Modules</label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(config('saas.reseller_modules', []) as $module => $label)
                        <label class="flex items-center text-sm text-gray-300"><input type="checkbox" name="modules[]" value="{{ $module }}" @checked(!empty($reseller->permissions['modules']) ? in_array($module, $reseller->permissions['modules']) : true) class="mr-2"> {{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <div class="pt-4 border-t border-gray-700/50">
                <label class="block text-sm font-medium text-gray-300 mb-3">Actions</label>
                <div class="grid grid-cols-2 gap-4">
                    @foreach(config('saas.reseller_actions') as $module => $actions)
                        <div class="bg-gray-900 p-3 rounded-lg">
                            <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">{{ $module }}</h4>
                            @foreach($actions as $action)
                                <label class="flex items-center text-sm text-gray-300">
                                    <input type="checkbox" name="actions[{{ $module }}][]" value="{{ $action }}"
                                        {{ (isset($reseller->permissions['actions'][$module]) && in_array($action, $reseller->permissions['actions'][$module])) ? 'checked' : (empty($reseller->permissions['actions']) ? 'checked' : '') }}
                                        class="mr-2"> {{ ucfirst($action) }}
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-gray-700/50">
                <label class="block text-sm font-medium text-gray-300 mb-1">MikroTik Router &amp; Package Assignment</label>
                <p class="text-xs text-gray-500 mb-3">Step 1: Select Server → Step 2: Select Router → Step 3: Choose Packages</p>

                <div id="mapping-container" class="space-y-4">
                    @foreach($reseller->routerMappings as $mapping)
                        <div class="bg-gray-900/30 border border-gray-700/50 rounded-xl p-4 space-y-3 mapping-row" data-index="{{ $loop->index }}" data-existing-server="{{ $mapping->hotspot_server_id }}">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wide">Assignment {{ $loop->index + 1 }}</span>
                                <button type="button" onclick="this.closest('.mapping-row').remove()" class="text-red-400 hover:text-red-300 text-sm px-2">Remove</button>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">1. Server</label>
                                <select name="mappings[{{ $loop->index }}][hotspot_server_id]" class="server-select w-full px-3 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white" required onchange="onServerChange(this.closest('.mapping-row'), this)">
                                    @foreach($servers as $server)
                                        <option value="{{ $server->id }}" {{ $mapping->hotspot_server_id == $server->id ? 'selected' : '' }}>{{ $server->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">2. Router</label>
                                <select name="mappings[{{ $loop->index }}][router_id]" class="router-select w-full px-3 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white" required onchange="onRouterChange(this.closest('.mapping-row'), this)">
                                    <option value="{{ $mapping->router_id }}" selected>{{ $mapping->router?->name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-400 mb-1">3. Selling Packages</label>
                                <div class="package-box">
                                    <!-- Filled by JS -->
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="addMapping()" class="mt-3 px-4 py-2 text-sm bg-blue-600/20 border border-blue-500/40 text-blue-300 hover:bg-blue-600/30 rounded-lg transition-colors">+ Add Router Assignment</button>
            </div>

            @include('admin.resellers._commission_rules', ['sellingPackages' => $sellingPackages, 'rules' => $rules, 'admin' => $admin])

            <div class="flex gap-3 pt-2">
                <a href="{{ route('admin.resellers.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 text-white rounded-xl font-medium transition-all">Update Reseller</button>
            </div>
        </form>
    </div>
</div>

<script>
const SERVERS = {!! json_encode($servers->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'router_id' => $s->router_id])) !!};
const ROUTERS = {!! json_encode($routers->map(fn($r) => [
    'id' => $r->id,
    'name' => $r->name,
    'server_ids' => $r->hotspotServers->pluck('id'),
    'packages' => $r->sellingPackages->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price])->values(),
])) !!};
const ASSIGNED_PACKAGES = {!! json_encode($assignedPackageIds) !!};

let mappingCount = {{ $reseller->routerMappings->count() }};

function serverOptions(selected = '') {
    let html = '<option value="">Select Server</option>';
    SERVERS.forEach(s => {
        const sel = String(selected) === String(s.id) ? 'selected' : '';
        html += `<option value="${s.id}" ${sel}>${s.name}</option>`;
    });
    return html;
}

function routerOptions(serverId, selected = '') {
    let html = '<option value="">Select Router</option>';
    const server = SERVERS.find(s => String(s.id) === String(serverId));
    if (!server) return html;
    const router = ROUTERS.find(r => String(r.id) === String(server.router_id));
    if (router) {
        const sel = String(selected) === String(router.id) || String(selected) === '' ? 'selected' : '';
        html += `<option value="${router.id}" ${sel}>${router.name}</option>`;
    }
    ROUTERS.forEach(r => {
        if (r.server_ids && r.server_ids.includes(Number(serverId)) && String(r.id) !== String(server.router_id)) {
            const sel = String(selected) === String(r.id) ? 'selected' : '';
            html += `<option value="${r.id}" ${sel}>${r.name}</option>`;
        }
    });
    return html;
}

function packageHtml(routerId, selectedIds = []) {
    if (!routerId) return '<p class="text-sm text-gray-500">Select a router to see packages.</p>';
    const router = ROUTERS.find(r => String(r.id) === String(routerId));
    if (!router || !router.packages || router.packages.length === 0) {
        return '<p class="text-sm text-gray-500">No selling packages for this router.</p>';
    }
    let html = '';
    router.packages.forEach(p => {
        const checked = selectedIds.includes(String(p.id)) ? 'checked' : '';
        html += `
            <label class="flex items-center gap-3 p-3 border border-gray-700/50 rounded-lg bg-gray-900/40 cursor-pointer hover:border-blue-500/50 transition-colors mb-2">
                <input type="checkbox" name="selling_packages[]" value="${p.id}" ${checked} class="w-4 h-4 text-blue-500 focus:ring-blue-500">
                <div class="flex-1">
                    <div class="text-sm text-white font-medium">${p.name}</div>
                </div>
                <div class="text-sm text-gray-400">৳${Number(p.price).toFixed(2)}</div>
            </label>
        `;
    });
    return html;
}

function onServerChange(div, select) {
    const serverId = select.value;
    const routerSel = div.querySelector('.router-select');
    const packageBox = div.querySelector('.package-box');
    routerSel.innerHTML = routerOptions(serverId, div.dataset.existingRouter || '');
    packageBox.innerHTML = packageHtml(routerSel.value, ASSIGNED_PACKAGES);
    const pkgSelects = packageBox.querySelectorAll('input[name="selling_packages[]"]');
    pkgSelects.forEach(cb => {
        if (ASSIGNED_PACKAGES.includes(cb.value)) cb.checked = true;
    });
}

function onRouterChange(div, select) {
    const packageBox = div.querySelector('.package-box');
    packageBox.innerHTML = packageHtml(select.value, ASSIGNED_PACKAGES);
    const pkgSelects = packageBox.querySelectorAll('input[name="selling_packages[]"]');
    pkgSelects.forEach(cb => {
        if (ASSIGNED_PACKAGES.includes(cb.value)) cb.checked = true;
    });
}

function addMapping() {
    const container = document.getElementById('mapping-container');
    const index = mappingCount;
    const div = document.createElement('div');
    div.className = 'bg-gray-900/30 border border-gray-700/50 rounded-xl p-4 space-y-3 mapping-row';
    div.dataset.index = index;
    div.innerHTML = `
        <div class="flex items-center justify-between mb-1">
            <span class="text-xs font-bold text-gray-400 uppercase tracking-wide">Assignment ${index + 1}</span>
            <button type="button" onclick="this.closest('.mapping-row').remove()" class="text-red-400 hover:text-red-300 text-sm px-2">Remove</button>
        </div>
        <div>
            <label class="block text-xs text-gray-400 mb-1">1. Server</label>
            <select name="mappings[${index}][hotspot_server_id]" class="server-select w-full px-3 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white" required onchange="onServerChange(this.closest('.mapping-row'), this)">
                ${serverOptions()}
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-400 mb-1">2. Router</label>
            <select name="mappings[${index}][router_id]" class="router-select w-full px-3 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white" required onchange="onRouterChange(this.closest('.mapping-row'), this)">
                <option value="">Select Server First</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-400 mb-1">3. Selling Packages</label>
            <div class="package-box">
                <p class="text-sm text-gray-500">Select a server &amp; router to see packages.</p>
            </div>
        </div>
    `;
    container.appendChild(div);
    mappingCount++;
}

// Initialize existing mappings
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.mapping-row').forEach(div => {
        const serverSel = div.querySelector('.server-select');
        const routerSel = div.querySelector('.router-select');
        const packageBox = div.querySelector('.package-box');
        if (serverSel && serverSel.value) {
            // Capture the currently assigned router id before repopulating
            const currentRouterId = routerSel ? routerSel.value : '';
            routerSel.innerHTML = routerOptions(serverSel.value, currentRouterId || div.dataset.existingRouter || '');
            // If routerOptions did not set a selection (e.g. mismatched), keep original
            if (!routerSel.value && currentRouterId) {
                const existing = new Option(div.querySelector('.router-select').textContent || 'Router', currentRouterId, true, true);
                routerSel.appendChild(existing);
            }
            const pkg = packageHtml(routerSel.value, ASSIGNED_PACKAGES);
            packageBox.innerHTML = pkg;
            packageBox.querySelectorAll('input[name="selling_packages[]"]').forEach(cb => {
                if (ASSIGNED_PACKAGES.includes(cb.value)) cb.checked = true;
            });
        }
    });
});
</script>
@endsection
