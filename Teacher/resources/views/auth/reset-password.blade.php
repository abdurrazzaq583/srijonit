@extends('layouts.auth')

@section('title', __('app.ui.reset_title') . ' - ' . __('app.brand.first') . __('app.brand.second'))

@section('content')
  <div class="mb-5">
    <div class="w-12 h-12 bg-brand-50 text-brand-600 rounded-2xl flex items-center justify-center mb-3">
      <i data-lucide="shield-check" class="w-6 h-6"></i>
    </div>
    <h1 class="text-xl font-normal text-slate-900">{{ __('app.ui.reset_title') }}</h1>
    <p class="text-xs text-slate-500 mt-1">{{ __('app.ui.reset_subtitle') }}</p>
  </div>

  <form method="POST" action="{{ route('password.store') }}" class="space-y-3.5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div>
      <label for="email" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.email') }}</label>
      <div class="relative">
        <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="password" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.new_password') }}</label>
      <div class="relative">
        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="password" name="password" type="password" required autocomplete="new-password"
               placeholder="{{ __('app.ui.password_placeholder') }}"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="password_confirmation" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.confirm_password') }}</label>
      <div class="relative">
        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
               placeholder="{{ __('app.ui.confirm_placeholder') }}"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-normal py-3 rounded-xl text-sm tap-effect transition flex items-center justify-center gap-2 shadow-sm shadow-brand-500/25">
      <i data-lucide="check" class="w-4 h-4"></i> {{ __('app.ui.change_password') }}
    </button>
  </form>
@endsection
