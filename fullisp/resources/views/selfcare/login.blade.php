@extends('selfcare.layout')

@section('title', 'Self Care Login')

@section('screen')
<div class="sc-main px-5 py-6 flex flex-col justify-center">

    <div class="text-center mb-7">
        <div class="w-16 h-16 mx-auto rounded-3xl bg-white shadow-md flex items-center justify-center overflow-hidden mb-3 border-2 border-emerald-400/70">
            @if (\App\Models\Setting::get('logo_url'))
                <img src="{{ \App\Models\Setting::get('logo_url') }}" alt="logo" class="max-h-full max-w-full object-contain p-1">
            @else
                <svg class="w-9 h-9 text-[#083626]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2 2 7l10 5 10-5-10-5zm0 9L2 16l10 5 10-5-10-5z"/></svg>
            @endif
        </div>
        <h1 class="font-extrabold text-lg text-[#0d4a36]">
            {{ \App\Models\Setting::get('company_name', \App\Models\Setting::get('site_name', config('app.name'))) }}
        </h1>
        <p class="text-xs text-slate-500 mt-1">PPPoE Self Care - আপনার সংযোগ পরিচালনা করুন</p>
    </div>

    <form method="POST" action="{{ route('selfcare.login.submit') }}" class="space-y-4">
        @csrf

        <label class="form-control">
            <div class="label py-1">
                <span class="label-text text-xs font-bold text-slate-600">Username</span>
            </div>
            <input type="text" name="username" value="{{ old('username') }}" required autofocus
                   autocomplete="username" placeholder="আপনার PPPoE username"
                   class="input input-bordered w-full bg-white text-sm">
            @error('username')<p class="text-xs text-error mt-1">{{ $message }}</p>@enderror
        </label>

        <label class="form-control">
            <div class="label py-1">
                <span class="label-text text-xs font-bold text-slate-600">Password</span>
            </div>
            <input type="password" name="password" required
                   autocomplete="current-password" placeholder="WiFi / PPPoE password"
                   class="input input-bordered w-full bg-white text-sm">
        </label>

        <button type="submit" class="btn btn-primary w-full rounded-xl font-bold shadow">
            Log In
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0-5 5m5-5H6"/>
            </svg>
        </button>
    </form>

    @if (\App\Support\SelfCareSettings::supportPhone())
        <p class="text-center text-xs text-slate-500 mt-6">
            সমস্যা হলে কল করুন:
            <a href="tel:{{ \App\Support\SelfCareSettings::supportPhone() }}" class="font-bold text-[#00875a]">
                {{ \App\Support\SelfCareSettings::supportPhone() }}
            </a>
        </p>
    @endif

    <p class="text-center text-[11px] text-slate-400 mt-2">
        Username ও PPPoE password দুটোই আপনার ISP থেকে পাওয়া যায়।
    </p>
</div>
@endsection
