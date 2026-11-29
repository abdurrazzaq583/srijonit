@extends('selfcare.layout')

@section('title', 'Self Care')

@section('screen')
<div class="sc-main px-6 py-10 flex flex-col items-center justify-center text-center">
    <div class="w-14 h-14 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mb-4">
        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 11-12.728 0M12 9v4m0 4h.01"/>
        </svg>
    </div>
    <h1 class="font-bold text-sm text-slate-700">Self Care Portal is currently disabled</h1>
    <p class="text-xs text-slate-500 mt-2 max-w-xs">
        Your ISP has temporarily turned off the self-care app. Please contact support for your account details.
    </p>
    @if (\App\Support\SelfCareSettings::supportPhone())
        <a href="tel:{{ \App\Support\SelfCareSettings::supportPhone() }}" class="btn btn-primary btn-sm mt-5 rounded-xl">
            Call {{ \App\Support\SelfCareSettings::supportPhone() }}
        </a>
    @endif
</div>
@endsection
