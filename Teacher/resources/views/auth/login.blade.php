@extends('layouts.auth')

@section('title', __('app.ui.login') . ' - ' . __('app.brand.first') . __('app.brand.second'))

@section('content')
  <div class="mb-5">
    <h1 class="text-xl font-normal text-slate-900">{{ __('app.ui.login_title') }}</h1>
    <p class="text-xs text-slate-500 mt-1">{{ __('app.ui.login_subtitle') }}</p>
  </div>

  <form method="POST" action="{{ route('login') }}" class="space-y-3.5">
    @csrf

    <div>
      <label for="email" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.email') }}</label>
      <div class="relative">
        <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
               placeholder="you@example.com"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="password" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.password') }}</label>
      <div class="relative">
        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="password" name="password" type="password" required autocomplete="current-password"
               placeholder="••••••••"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div class="flex items-center justify-between">
      <label class="inline-flex items-center gap-2 text-xs text-slate-600 font-medium cursor-pointer">
        <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
        {{ __('app.ui.remember') }}
      </label>
      <a href="{{ route('password.request') }}" class="text-xs font-normal text-brand-600 hover:underline">{{ __('app.ui.forgot') }}</a>
    </div>

    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-normal py-3 rounded-xl text-sm tap-effect transition flex items-center justify-center gap-2 shadow-sm shadow-brand-500/25">
      <i data-lucide="log-in" class="w-4 h-4"></i> {{ __('app.ui.login') }}
    </button>
  </form>

  <p class="text-center text-xs text-slate-500 mt-5">
    {{ __('app.ui.no_account') }}
    <a href="{{ route('register') }}" class="font-normal text-brand-600 hover:underline">{{ __('app.ui.signup_link') }}</a>
  </p>
@endsection
