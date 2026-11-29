{{-- Device watcher / reseller ownership fields, shared by create + edit --}}
@php($ap = $accessPoint ?? null)
<div class="bg-gray-800/50 backdrop-blur border border-rose-500/30 rounded-xl p-6 space-y-5">
    <h3 class="text-sm font-semibold text-white flex items-center gap-2 mb-1">
        <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9h18M3 15h18M7 5h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg>
        <span>Device Watcher &amp; Reseller Owner</span>
    </h3>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="reseller_id" class="block text-sm font-medium text-gray-300 mb-1.5">Assigned Reseller / Zone</label>
            <select id="reseller_id" name="reseller_id"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all @error('reseller_id') border-red-500/50 @enderror">
                <option value="">— ISP Admin (unassigned) —</option>
                @foreach ($resellers as $reseller)
                    <option value="{{ $reseller->id }}" @selected(old('reseller_id', $ap?->reseller_id) == $reseller->id)>
                        {{ $reseller->full_name }} ({{ $reseller->username }})
                    </option>
                @endforeach
            </select>
            @error('reseller_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="zone" class="block text-sm font-medium text-gray-300 mb-1.5">Zone</label>
            <input type="text" id="zone" name="zone" value="{{ old('zone', $ap?->zone) }}" placeholder="zone1"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all @error('zone') border-red-500/50 @enderror" />
            @error('zone') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="server_name" class="block text-sm font-medium text-gray-300 mb-1.5">Hotspot Server</label>
            <input type="text" id="server_name" name="server_name" value="{{ old('server_name', $ap?->server_name) }}" placeholder="Mikrotik SafaWifi"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all @error('server_name') border-red-500/50 @enderror" />
            @error('server_name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="check_interval_min" class="block text-sm font-medium text-gray-300 mb-1.5">Check Interval (minutes)</label>
            <input type="number" id="check_interval_min" name="check_interval_min" min="1" max="1440" value="{{ old('check_interval_min', $ap?->check_interval_min ?? 10) }}"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all @error('check_interval_min') border-red-500/50 @enderror" />
            @error('check_interval_min') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="remote_host" class="block text-sm font-medium text-gray-300 mb-1.5">Remote IP / Host</label>
            <input type="text" id="remote_host" name="remote_host" value="{{ old('remote_host', $ap?->remote_host ?? 'server1.tnrsoft.com') }}"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all font-mono @error('remote_host') border-red-500/50 @enderror" />
            @error('remote_host') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="remote_port" class="block text-sm font-medium text-gray-300 mb-1.5">Remote Port</label>
            <input type="text" id="remote_port" name="remote_port" value="{{ old('remote_port', $ap?->remote_port ?? '80') }}"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all font-mono @error('remote_port') border-red-500/50 @enderror" />
            @error('remote_port') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="onu_mac" class="block text-sm font-medium text-gray-300 mb-1.5">ONU MAC (optional)</label>
            <input type="text" id="onu_mac" name="onu_mac" value="{{ old('onu_mac', $ap?->onu_mac) }}" placeholder="48:57:02:8F:11:A0"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all font-mono uppercase @error('onu_mac') border-red-500/50 @enderror" />
            @error('onu_mac') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="onu_power" class="block text-sm font-medium text-gray-300 mb-1.5">ONU Power (optional)</label>
            <input type="text" id="onu_power" name="onu_power" value="{{ old('onu_power', $ap?->onu_power) }}" placeholder="-18.50 dBm"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all font-mono @error('onu_power') border-red-500/50 @enderror" />
            @error('onu_power') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
        <div>
            <label for="status" class="block text-sm font-medium text-gray-300 mb-1.5">Initial Status</label>
            <select id="status" name="status"
                class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500/50 transition-all @error('status') border-red-500/50 @enderror">
                @foreach (['online' => 'Up (Online)', 'offline' => 'Down (Offline)', 'maintenance' => 'Maintenance'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $ap?->status ?? 'offline') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-300 cursor-pointer">
            <input type="checkbox" name="port_forward" value="1" @checked(old('port_forward', $ap?->port_forward)) class="w-4 h-4 rounded border-gray-600 bg-gray-900/50 text-rose-500 focus:ring-rose-500/40" />
            <span>Port Forward enabled</span>
        </label>
    </div>
</div>
