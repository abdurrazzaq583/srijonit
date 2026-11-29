@extends('layouts.admin')

@php use App\Models\Setting; @endphp

@section('title', 'Self Registration - Hotspot Manager')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Self Registration</h1>
        <p class="text-gray-400 mt-1">Customer-facing signup page with phone OTP &amp; online payment</p>
    </div>

    {{-- Public link --}}
    <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-700/50">
            <h2 class="text-lg font-semibold text-white">Your Public Link</h2>
            <p class="text-sm text-gray-400 mt-0.5">Share this link &mdash; customers open it on their phone to sign up and buy a package</p>
        </div>
        <div class="p-6 space-y-4">
            <div class="flex flex-col sm:flex-row gap-3">
                <input id="landing-link" type="text" value="{{ $landing->publicUrl() }}" readonly
                    class="flex-1 rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white font-mono text-sm">
                <div class="flex gap-2">
                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('landing-link').value)"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                        Copy
                    </button>
                    <a href="{{ $landing->publicUrl() }}" target="_blank"
                        class="px-4 py-2.5 rounded-xl bg-gray-700 hover:bg-gray-600 text-white text-sm font-medium transition-colors">
                        Open
                    </a>
                </div>
            </div>

            <div class="flex items-center justify-between p-4 rounded-xl border border-gray-700/50 bg-gray-900/30">
                <div class="text-sm">
                    <p class="text-white font-medium">Page status: <span class="{{ $landing->status ? 'text-emerald-400' : 'text-red-400' }}">{{ $landing->status ? 'Active' : 'Disabled' }}</span></p>
                    <p class="text-xs text-gray-500 mt-0.5">When disabled, the link shows a 404 page.</p>
                </div>
                <form action="{{ route('admin.settings.landing.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="page_name" value="{{ $landing->page_name }}">
                    <input type="hidden" name="regenerate_slug" value="1">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-gray-300 text-xs font-medium transition-colors">
                        Regenerate link
                    </button>
                </form>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-sm">{{ session('success') }}</div>
    @endif

    <form action="{{ route('admin.settings.landing.update') }}" method="POST" enctype="multipart/form-data" x-data="{ requireOtp: {{ $landing->require_otp ? 'true' : 'false' }}, active: {{ $landing->status ? 'true' : 'false' }}, logoPreview: '{{ $landing->logoUrl() }}' }">
        @csrf

        <div class="space-y-6">
            {{-- Page branding --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Page Setup</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Branding and content shown on the public page</p>
                </div>
                <div class="p-6 space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Page Name</label>
                        <input type="text" name="page_name" value="{{ old('page_name', $landing->page_name) }}" required
                            class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1.5">Support Number</label>
                            <input type="text" name="support_phone" value="{{ old('support_phone', $landing->support_phone) }}"
                                placeholder="01XXXXXXXXX"
                                class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1.5">Guide Video Link</label>
                            <input type="url" name="guide_video_url" value="{{ old('guide_video_url', $landing->guide_video_url) }}"
                                placeholder="https://youtube.com/watch?v=..."
                                class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Guide Text</label>
                        <textarea name="guide_text" rows="3"
                            class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">{{ old('guide_text', $landing->guide_text) }}</textarea>
                        <p class="text-xs text-gray-500 mt-1">Short instructions shown above the packages (e.g. how to connect).</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Logo</label>
                        <div class="flex items-center gap-4">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Logo" class="w-16 h-16 rounded-xl object-cover border border-gray-700/50">
                            </template>
                            <input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/svg+xml"
                                @change="logoPreview = URL.createObjectURL($event.target.files[0])"
                                class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-gray-400 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-white file:cursor-pointer">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Verification --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Phone Verification</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Require customers to verify their mobile number with an OTP</p>
                </div>
                <div class="p-6">
                    <div class="flex items-center justify-between p-4 rounded-xl border border-gray-700/30 bg-gray-900/30">
                        <div>
                            <p class="text-sm font-medium text-white">Require OTP verification</p>
                            <p class="text-xs text-gray-500 mt-0.5">On: customers enter a 6-digit code sent to their phone. Off: phone number is enough.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="require_otp" value="0">
                            <input type="checkbox" name="require_otp" value="1" x-model="requireOtp" {{ $landing->require_otp ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div x-show="requireOtp" x-transition class="mt-5 space-y-4">
                        <div class="flex items-center gap-2 p-3 rounded-xl {{ $smsConfigured ? 'bg-emerald-500/10 border border-emerald-500/30' : 'bg-amber-500/10 border border-amber-500/30' }}">
                            <span class="text-sm {{ $smsConfigured ? 'text-emerald-400' : 'text-amber-400' }}">
                                {{ $smsConfigured ? 'SMS provider configured - OTPs are sent by SMS.' : 'Demo mode: SMS provider not configured, so the OTP is shown on screen. Add a provider below to send real SMS.' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">SMS API URL</label>
                                <input type="url" name="sms_provider_url" value="{{ old('sms_provider_url', Setting::get('sms_provider_url')) }}"
                                    placeholder="https://provider.com/api/sms/send"
                                    class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1.5">SMS API Key</label>
                                <input type="password" name="sms_provider_api_key" value="{{ old('sms_provider_api_key', Setting::get('sms_provider_api_key')) }}"
                                    placeholder="Provider API key"
                                    class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1.5">SMS Sender ID (optional)</label>
                            <input type="text" name="sms_sender_id" value="{{ old('sms_sender_id', Setting::get('sms_sender_id')) }}"
                                placeholder="e.g. WIFIISP"
                                class="w-full rounded-xl border border-gray-600/50 bg-gray-900/50 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Status --}}
            <div class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-700/50">
                    <h2 class="text-lg font-semibold text-white">Availability</h2>
                </div>
                <div class="p-6">
                    <div class="flex items-center justify-between p-4 rounded-xl border border-gray-700/30 bg-gray-900/30">
                        <div>
                            <p class="text-sm font-medium text-white">Enable this registration page</p>
                            <p class="text-xs text-gray-500 mt-0.5">Disabled pages return 404 to visitors.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="status" value="0">
                            <input type="checkbox" name="status" value="1" x-model="active" {{ $landing->status ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 text-white font-semibold text-sm transition-all">
                Save Self Registration Page
            </button>
        </div>
    </form>
</div>
@endsection
