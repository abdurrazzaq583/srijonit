@extends('layouts.admin')

@section('title', 'Edit Client - Hotspot Manager')

@section('content')
@if ($isFix)
<div>
    <x-page-header title="Edit Fix Client" :subtitle="'Editing ' . $client->username">
        <x-slot:actions>
            <x-btn variant="neutral" href="{{ route('admin.clients.show', $client->id) }}">Back</x-btn>
        </x-slot:actions>
    </x-page-header>

    <form action="{{ route('admin.clients.update', $client->id) }}" method="POST" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="form_type" value="fix">

        <x-card title="Fix Client">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Username" required hint="Login password is the same as the username." :error="$errors->first('username')">
                    <x-input id="username" name="username" value="{{ old('username', $client->username) }}" required placeholder="e.g. user001" :error="$errors->has('username')" />
                </x-field>

                <x-field label="Full Name" required :error="$errors->first('full_name')">
                    <x-input id="full_name" name="full_name" value="{{ old('full_name', $client->full_name) }}" required placeholder="e.g. John Doe" :error="$errors->has('full_name')" />
                </x-field>

                <x-field label="Phone" :error="$errors->first('phone')">
                    <x-input id="phone" name="phone" value="{{ old('phone', $client->phone) }}" placeholder="e.g. 01712345678" :error="$errors->has('phone')" />
                </x-field>

                <x-field label="NID Number" required :error="$errors->first('nid')">
                    <x-input id="nid" name="nid" value="{{ old('nid', $client->nid) }}" required placeholder="e.g. 19901234567890123" :error="$errors->has('nid')" />
                </x-field>

                <x-field label="Email" :error="$errors->first('email')">
                    <x-input id="email" name="email" type="email" value="{{ old('email', $client->email) }}" placeholder="e.g. john@example.com" :error="$errors->has('email')" />
                </x-field>

                <x-field label="Package" :error="$errors->first('package_id')">
                    <x-select id="package_id" name="package_id" placeholder="Select a package" :error="$errors->has('package_id')">
                        @foreach ($basePackages as $package)
                            <option value="{{ $package->id }}" @selected((string) old('package_id', $client->package_id) === (string) $package->id)>{{ $package->name }} — ৳{{ number_format($package->price, 2) }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="Expire Billing Date every Month" :error="$errors->first('billing_date')">
                    <x-input id="billing_date" name="billing_date" type="date" value="{{ old('billing_date', $client->billing_date ? $client->billing_date->format('Y-m-d') : '') }}" :error="$errors->has('billing_date')" />
                </x-field>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-3">
            <x-btn variant="neutral" href="{{ route('admin.clients.show', $client->id) }}">Cancel</x-btn>
            <x-btn type="submit" variant="primary" class="px-6">Update Client</x-btn>
        </div>
    </form>
</div>
@else
<div x-data="clientEditForm()" x-init="init()">
    <x-page-header title="Edit Client" :subtitle="'Editing ' . $client->username">
        <x-slot:actions>
            <x-btn variant="neutral" href="{{ route('admin.clients.show', $client->id) }}">Back</x-btn>
        </x-slot:actions>
    </x-page-header>

    <form action="{{ route('admin.clients.update', $client->id) }}" method="POST" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <x-card title="Profile & Photos">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Client Photo" :error="$errors->first('photo')">
                    <div class="flex items-center gap-4">
                        <div class="avatar placeholder">
                            <div class="h-20 w-20 rounded-xl bg-base-200 text-base-content">
                                <template x-if="!photoPreview && !currentPhoto">
                                    <svg class="h-8 w-8 opacity-50" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                </template>
                                <img x-show="photoPreview" :src="photoPreview" alt="Preview" class="h-full w-full object-cover">
                                <img x-show="!photoPreview && currentPhoto" :src="currentPhoto" alt="Current" class="h-full w-full object-cover">
                            </div>
                        </div>
                        <div class="flex-1">
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" @change="previewPhoto($event)"
                                class="w-full text-sm file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-content">
                            @if ($client->photo)
                                <p class="fieldset-label">Leave empty to keep the current photo.</p>
                            @endif
                        </div>
                    </div>
                </x-field>

                <x-field label="NID Photo" :error="$errors->first('nid_photo')">
                    <div class="flex items-center gap-4">
                        <div class="avatar placeholder">
                            <div class="h-20 w-20 rounded-xl bg-base-200 text-base-content">
                                <template x-if="!nidPhotoPreview && !currentNidPhoto">
                                    <svg class="h-8 w-8 opacity-50" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                </template>
                                <img x-show="nidPhotoPreview" :src="nidPhotoPreview" alt="NID Preview" class="h-full w-full object-cover">
                                <img x-show="!nidPhotoPreview && currentNidPhoto" :src="currentNidPhoto" alt="Current NID" class="h-full w-full object-cover">
                            </div>
                        </div>
                        <div class="flex-1">
                            <input type="file" id="nid_photo" name="nid_photo" accept="image/jpeg,image/png,image/webp" @change="previewNidPhoto($event)"
                                class="w-full text-sm file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-content">
                            @if ($client->nid_photo)
                                <p class="fieldset-label">Leave empty to keep the current NID photo.</p>
                            @endif
                        </div>
                    </div>
                </x-field>

                <x-field label="Username" required :error="$errors->first('username')">
                    <x-input id="username" name="username" value="{{ old('username', $client->username) }}" required placeholder="e.g. user001" :error="$errors->has('username')" />
                </x-field>

                <x-field label="Password" :error="$errors->first('password')">
                    <x-input id="password" name="password" type="password" placeholder="Leave blank to keep current" :error="$errors->has('password')" />
                </x-field>

                <x-field label="Full Name" :error="$errors->first('full_name')">
                    <x-input id="full_name" name="full_name" value="{{ old('full_name', $client->full_name) }}" placeholder="e.g. John Doe" :error="$errors->has('full_name')" />
                </x-field>

                <x-field label="Phone" :error="$errors->first('phone')">
                    <x-input id="phone" name="phone" value="{{ old('phone', $client->phone) }}" placeholder="e.g. 01712345678" :error="$errors->has('phone')" />
                </x-field>

                <x-field label="NID Number" required :error="$errors->first('nid')">
                    <x-input id="nid" name="nid" value="{{ old('nid', $client->nid) }}" required placeholder="e.g. 19901234567890123" :error="$errors->has('nid')" />
                </x-field>

                <x-field label="Email" :error="$errors->first('email')">
                    <x-input id="email" name="email" type="email" value="{{ old('email', $client->email) }}" placeholder="e.g. john@example.com" :error="$errors->has('email')" />
                </x-field>
            </div>
        </x-card>

        <x-card title="Package & Router">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field label="Router" :error="$errors->first('router_id')">
                    <x-select id="router_id" name="router_id" x-model="routerId" @change="onRouterChange()" placeholder="Select a router" :error="$errors->has('router_id')">
                        @foreach ($routers as $router)
                            <option value="{{ $router->id }}">{{ $router->name }} ({{ $router->ip_address }})</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="Hotspot Server" :error="$errors->first('hotspot_server')">
                    <x-select id="hotspot_server" name="hotspot_server" x-model="server" placeholder="-- Router default --" :error="$errors->has('hotspot_server')">
                        <template x-for="s in filteredServers" :key="s.name">
                            <option :value="s.name" x-text="s.name"></option>
                        </template>
                    </x-select>
                </x-field>

                <x-field label="Selling Package" :error="$errors->first('selling_package_id')">
                    <x-select id="selling_package_id" name="selling_package_id" x-model="packageId" placeholder="Select a selling package" :error="$errors->has('selling_package_id')">
                        <template x-for="p in filteredPackages" :key="p.id">
                            <option :value="p.id" x-text="p.name + ' — ৳' + p.price"></option>
                        </template>
                    </x-select>
                </x-field>

                <x-field label="Expire At" :error="$errors->first('expire_at')">
                    <x-input id="expire_at" name="expire_at" type="datetime-local" value="{{ old('expire_at', $client->expire_at ? $client->expire_at->format('Y-m-d\TH:i') : '') }}" :error="$errors->has('expire_at')" />
                </x-field>

                <x-field label="Monthly Billing Date" hint="Billing day for monthly manual users" :error="$errors->first('billing_date')">
                    <x-input id="billing_date" name="billing_date" type="date" value="{{ old('billing_date', $client->billing_date ? $client->billing_date->format('Y-m-d') : '') }}" :error="$errors->has('billing_date')" />
                </x-field>

                <x-field label="Status" required :error="$errors->first('status')">
                    <x-select id="status" name="status" required :error="$errors->has('status')">
                        <option value="active" {{ old('status', $client->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="expired" {{ old('status', $client->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="suspended" {{ old('status', $client->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="inactive" {{ old('status', $client->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </x-select>
                </x-field>

                <x-field label="Notes" class="sm:col-span-2" :error="$errors->first('notes')">
                    <x-textarea id="notes" name="notes" rows="2" placeholder="Optional notes" :error="$errors->has('notes')">{{ old('notes', $client->notes) }}</x-textarea>
                </x-field>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-3">
            <x-btn variant="neutral" href="{{ route('admin.clients.show', $client->id) }}">Cancel</x-btn>
            <x-btn type="submit" variant="primary" class="px-6">Update Client</x-btn>
        </div>
    </form>
</div>

@push('scripts')
<script>
function clientEditForm() {
    return {
        photoPreview: null,
        nidPhotoPreview: null,
        currentPhoto: {{ $client->photo ? '@json(\Illuminate\Support\Facades\Storage::url($client->photo))' : 'null' }},
        currentNidPhoto: {{ $client->nid_photo ? '@json(\Illuminate\Support\Facades\Storage::url($client->nid_photo))' : 'null' }},
        routerId: '',
        server: '',
        packageId: '',
        servers: @json($serversJson),
        packages: @json($packagesJson),
        init() {
            this.routerId = {{ $client->router_id ?: 'null' }};
            this.server = @json($client->hotspot_server ?? '');
            this.packageId = {{ $client->selling_package_id ?: 'null' }};
            if (this.routerId) this.routerId = String(this.routerId);
            if (this.packageId) this.packageId = String(this.packageId);
        },
        get filteredServers() {
            return this.servers.filter(s => !this.routerId || String(s.router_id) === String(this.routerId));
        },
        get filteredPackages() {
            return this.packages.filter(p => !this.routerId || String(p.router_id) === String(this.routerId));
        },
        onRouterChange() {
            this.server = '';
            this.packageId = '';
        },
        previewPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.photoPreview = URL.createObjectURL(file);
        },
        previewNidPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.nidPhotoPreview = URL.createObjectURL(file);
        },
    }
}
</script>
@endpush
@endif
@endsection
