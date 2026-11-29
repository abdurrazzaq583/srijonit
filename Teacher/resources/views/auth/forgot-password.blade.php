@extends('layouts.auth')

@section('title', __('app.ui.forgot_title') . ' - ' . __('app.brand.first') . __('app.brand.second'))

@section('content')
  <div class="mb-5">
    <div class="w-12 h-12 bg-brand-50 text-brand-600 rounded-2xl flex items-center justify-center mb-3">
      <i data-lucide="key-round" class="w-6 h-6"></i>
    </div>
    <h1 class="text-xl font-normal text-slate-900">{{ __('app.ui.forgot_title') }}</h1>
    <p class="text-xs text-slate-500 mt-1">{{ __('app.ui.forgot_subtitle') }}</p>
  </div>

  <form method="POST" action="{{ route('password.email') }}" class="space-y-3.5">
    @csrf

    <div>
      <label for="email" class="block text-xs font-normal text-slate-700 mb-1">{{ __('app.ui.email') }}</label>
      <div class="relative">
        <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               placeholder="you@example.com"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-normal py-3 rounded-xl text-sm tap-effect transition flex items-center justify-center gap-2 shadow-sm shadow-brand-500/25">
      <i data-lucide="send" class="w-4 h-4"></i> {{ __('app.ui.send_reset_link') }}
    </button>
  </form>

  <p class="text-center text-xs text-slate-500 mt-5">
    <a href="{{ route('login') }}" class="font-normal text-brand-600 hover:underline">{{ __('app.ui.back_to_login') }}</a>
  </p>
@endsection
