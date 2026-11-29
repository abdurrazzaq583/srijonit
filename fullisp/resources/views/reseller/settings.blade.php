@extends('layouts.reseller')
@section('title', 'Settings - Reseller Panel')

@section('content')
<div class="max-w-lg mx-auto">
    <h1 class="text-2xl font-bold text-white mb-6">Settings</h1>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-500/10 border border-emerald-500/30 rounded-xl"><p class="text-sm text-emerald-400">{{ session('success') }}</p></div>
        @endif
        @if(session('error'))
        <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ session('error') }}</p></div>
        @endif

        <form method="POST" action="{{ route('reseller.settings.update') }}" class="space-y-4">
            @csrf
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
            <hr class="border-gray-700/50">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Current Password</label>
                <input type="password" name="current_password" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white" placeholder="Required to change password">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">New Password</label>
                <input type="password" name="password" minlength="6" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
            </div>
            <button type="submit" class="w-full py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Update Settings</button>
        </form>
    </div>
</div>
@endsection
