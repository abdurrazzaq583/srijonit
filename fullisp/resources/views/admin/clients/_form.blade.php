{{-- Client Create/Edit Form Partial --}}
@php
    $isEdit = isset($client);
@endphp

<div class="space-y-6">
    {{-- Basic Information --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
        <h3 class="text-lg font-semibold text-white mb-6">Basic Information</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-1.5">
                    Username <span class="text-red-400">*</span>
                </label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username', $client->username ?? '') }}"
                    required
                    {{ $isEdit ? 'readonly' : '' }}
                    placeholder="e.g. user001"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all {{ $isEdit ? 'opacity-60 cursor-not-allowed' : '' }}"
                />
                @if ($isEdit)
                    <p class="text-xs text-gray-500 mt-1">Username cannot be changed after creation</p>
                @endif
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">
                    Password <span class="{{ $isEdit ? 'text-gray-500' : 'text-red-400' }}">*{{ $isEdit ? '(leave blank to keep)' : '' }}</span>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    {{ $isEdit ? '' : 'required' }}
                    placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'Enter password' }}"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                />
            </div>

            <div>
                <label for="full_name" class="block text-sm font-medium text-gray-300 mb-1.5">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="{{ old('full_name', $client->full_name ?? '') }}"
                    placeholder="e.g. John Doe"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                />
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-gray-300 mb-1.5">Phone</label>
                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="{{ old('phone', $client->phone ?? '') }}"
                    placeholder="e.g. 01712345678"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $client->email ?? '') }}"
                    placeholder="e.g. user@example.com"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                />
            </div>
        </div>
    </div>

    {{-- Package & Router --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
        <h3 class="text-lg font-semibold text-white mb-6">Package & Router</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="package_id" class="block text-sm font-medium text-gray-300 mb-1.5">Package</label>
                <select
                    id="package_id"
                    name="package_id"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                >
                    <option value="">Select Package</option>
                    @foreach ($packages ?? [] as $package)
                        <option
                            value="{{ $package->id }}"
                            {{ old('package_id', $client->package_id ?? '') == $package->id ? 'selected' : '' }}
                        >
                            {{ $package->name }} - ৳{{ number_format($package->price, 2) }}/{{ $package->duration_days }}d
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="router_id" class="block text-sm font-medium text-gray-300 mb-1.5">Router</label>
                <select
                    id="router_id"
                    name="router_id"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                >
                    <option value="">Select Router</option>
                    @foreach ($routers ?? [] as $router)
                        <option
                            value="{{ $router->id }}"
                            {{ old('router_id', $client->router_id ?? '') == $router->id ? 'selected' : '' }}
                        >
                            {{ $router->name }} ({{ $router->ip_address }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Status --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl p-6">
        <h3 class="text-lg font-semibold text-white mb-6">Status</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="status" class="block text-sm font-medium text-gray-300 mb-1.5">Status</label>
                <select
                    id="status"
                    name="status"
                    class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                >
                    @php
                        $statuses = [
                            'active' => 'Active',
                            'inactive' => 'Inactive',
                            'disabled' => 'Disabled',
                            'expired' => 'Expired',
                        ];
                    @endphp
                    @foreach ($statuses as $value => $label)
                        <option
                            value="{{ $value }}"
                            {{ old('status', $client->status ?? 'active') === $value ? 'selected' : '' }}
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Submit Buttons --}}
    <div class="flex items-center justify-end gap-3">
        <a
            href="{{ route('admin.clients.index') }}"
            class="px-5 py-2.5 text-sm font-medium text-gray-400 hover:text-white bg-gray-700 hover:bg-gray-600 rounded-xl transition-colors"
        >
            Cancel
        </a>
        <button
            type="submit"
            class="px-6 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-blue-500/40 transition-all duration-200"
        >
            {{ $isEdit ? 'Update Client' : 'Create Client' }}
        </button>
    </div>
</div>
