@extends('layouts.admin')

@php
    use App\Models\Setting;
    use Illuminate\Support\Facades\Storage;
@endphp

@section('title', 'Admin Profile - Hotspot Manager')

@section('content')
<div class="max-w-5xl space-y-6">
    <x-page-header title="Admin Profile" subtitle="Owner, company, contact, and account security settings." />

    @if ($errors->any())
        <x-alert type="error" soft>{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <x-card title="Owner Account" subtitle="This name appears in the top-right profile menu.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="flex items-center gap-4 md:col-span-2">
                    @if ($admin->avatar)
                        <img src="{{ Storage::url($admin->avatar) }}" class="h-16 w-16 rounded-full object-cover" alt="Profile photo">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-primary text-xl font-bold text-primary-content">
                            {{ strtoupper(substr($admin->full_name ?: $admin->username, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <label class="block text-sm font-medium">Profile Photo</label>
                        <input type="file" name="avatar" accept="image/*" class="mt-1 block w-full text-sm file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-content">
                        <p class="mt-1 text-xs text-base-content/60">JPG, PNG, WebP. Maximum 2 MB.</p>
                    </div>
                </div>
                <x-field label="Owner Name">
                    <x-input name="full_name" value="{{ old('full_name', $admin->full_name) }}" required />
                </x-field>
                <x-field label="Username">
                    <x-input name="username" value="{{ old('username', $admin->username) }}" required />
                </x-field>
                <x-field label="Email">
                    <x-input type="email" name="email" value="{{ old('email', $admin->email) }}" required />
                </x-field>
                <x-field label="Personal Phone">
                    <x-input name="phone" value="{{ old('phone', $admin->phone) }}" />
                </x-field>
                <div class="md:col-span-2">
                    <x-field label="Owner Address">
                        <x-textarea name="address" rows="2">{{ old('address', $admin->address) }}</x-textarea>
                    </x-field>
                </div>
            </div>
        </x-card>

        <x-card title="Company Information" subtitle="Used on the customer login and support pages.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-field label="Company Name">
                    <x-input name="company_name" value="{{ old('company_name', Setting::get('company_name', Setting::get('site_name', ''))) }}" />
                </x-field>
                <x-field label="Company Logo URL" hint="Used in the top-left navbar and customer login page.">
                    <x-input type="url" name="logo_url" value="{{ old('logo_url', Setting::get('logo_url', '')) }}" placeholder="https://example.com/logo.png" />
                </x-field>
                <x-field label="Or Upload Company Logo" hint="Upload overrides the logo URL. JPG, PNG, WebP; maximum 2 MB.">
                    <input type="file" name="company_logo" accept="image/*" class="block w-full text-sm file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-content">
                </x-field>
                <x-field label="Support Number">
                    <x-input name="support_number" value="{{ old('support_number', Setting::get('support_number', Setting::get('contact_phone', ''))) }}" />
                </x-field>
                <div class="md:col-span-2">
                    <x-field label="Company Address">
                        <x-textarea name="company_address" rows="2">{{ old('company_address', Setting::get('company_address', '')) }}</x-textarea>
                    </x-field>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-btn type="submit">Save Profile</x-btn>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.profile.password') }}">
        @csrf
        @method('PUT')
        <x-card title="Change Password" subtitle="Use your current password to confirm this change.">
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <x-field label="Current Password">
                    <x-input type="password" name="current_password" required />
                </x-field>
                <x-field label="New Password">
                    <x-input type="password" name="password" required minlength="6" />
                </x-field>
                <x-field label="Confirm Password">
                    <x-input type="password" name="password_confirmation" required minlength="6" />
                </x-field>
            </div>
            <div class="mt-5 flex justify-end border-t border-base-300 pt-4">
                <x-btn type="submit" variant="error">Update Password</x-btn>
            </div>
        </x-card>
    </form>
</div>
@endsection
