@extends('layouts.public')

@section('title', __('app.ui.title_dashboard'))

@section('content')
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-sm">
    <div class="max-w-5xl mx-auto px-4 py-2.5 flex items-center justify-between gap-2">
      <a href="{{ url('/') }}" class="flex items-center gap-2.5">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-700 to-brand-500 flex items-center justify-center text-white shadow-md shadow-brand-500/20">
          <i data-lucide="graduation-cap" class="w-6 h-6"></i>
        </div>
        <div>
          <span class="font-normal text-lg text-slate-900 tracking-tight leading-none">{{ __('app.brand.first') }}<span class="text-brand-600">{{ __('app.brand.second') }}</span></span>
          <p class="text-[11px] text-slate-500 leading-none mt-0.5 font-medium">{{ __('app.ui.dash_label') }}</p>
        </div>
      </a>
      <div class="flex items-center gap-2">
        @include('partials.lang-switch')
        <a href="{{ url('/') }}" class="tap-effect hidden sm:flex items-center gap-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
          <i data-lucide="home" class="w-4 h-4"></i><span>{{ __('app.ui.home') }}</span>
        </a>
        @if($user->isSuperAdmin())
          <a href="{{ route('admin.dashboard') }}" class="tap-effect flex items-center gap-1 text-slate-600 hover:text-slate-900 hover:bg-slate-100 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
            <i data-lucide="settings" class="w-4 h-4"></i><span>{{ __('app.ui.admin') }}</span>
          </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="tap-effect flex items-center gap-1 text-rose-600 hover:bg-rose-50 px-2.5 py-1.5 rounded-xl text-xs font-normal transition">
            <i data-lucide="log-out" class="w-4 h-4"></i><span>{{ __('app.ui.logout') }}</span>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="max-w-5xl mx-auto w-full px-3 sm:px-4 py-5 flex-1 space-y-4">
    @if (session('status'))
      <div class="flex items-start gap-2 p-3 bg-brand-50 border border-brand-200 rounded-xl text-xs text-brand-800">
        <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-brand-600"></i><span>{{ session('status') }}</span>
      </div>
    @endif

    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <span class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-700 to-brand-500 text-white text-xl font-normal flex items-center justify-center shadow-md shadow-brand-500/20">{{ mb_substr($user->name, 0, 1) }}</span>
          <div>
            <h1 class="text-lg font-normal text-slate-900">{{ $user->name }}</h1>
            <p class="text-xs text-slate-500">{{ $user->email }}</p>
            <span class="mt-1 inline-block text-[10px] font-normal px-2 py-0.5 rounded-full {{ $user->isSuperAdmin() ? 'bg-rose-50 text-rose-700' : 'bg-brand-50 text-brand-700' }}">{{ $user->roleLabel() }}</span>
          </div>
        </div>
        <div class="flex items-center gap-3 w-full sm:w-auto">
          <div class="flex-1 sm:flex-none bg-amber-50 border border-amber-200 rounded-2xl px-4 py-2.5 text-center">
            <p class="text-[11px] text-amber-700 font-normal">{{ __('app.ui.coin_balance') }}</p>
            <p class="text-xl font-normal text-amber-800 flex items-center justify-center gap-1"><i data-lucide="coins" class="w-4 h-4 text-amber-600"></i>{{ $user->credits }}</p>
          </div>
          <a href="{{ url('/') }}" class="flex-1 sm:flex-none bg-brand-600 hover:bg-brand-700 text-white font-normal px-4 py-3 rounded-2xl text-xs tap-effect transition text-center">
            {{ __('app.ui.browse_tuition') }}
          </a>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <p class="text-xs text-slate-500 font-normal flex items-center gap-1"><i data-lucide="file-text" class="w-4 h-4 text-brand-600"></i> {{ __('app.ui.my_posts') }}</p>
        <p class="text-2xl font-normal text-slate-900 mt-1">{{ $jobs->count() }}</p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <p class="text-xs text-slate-500 font-normal flex items-center gap-1"><i data-lucide="send" class="w-4 h-4 text-brand-600"></i> {{ __('app.ui.my_applications') }}</p>
        <p class="text-2xl font-normal text-slate-900 mt-1">{{ $applications->count() }}</p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 col-span-2 sm:col-span-1">
        <p class="text-xs text-slate-500 font-normal flex items-center gap-1"><i data-lucide="calendar" class="w-4 h-4 text-brand-600"></i> {{ __('app.ui.member_since') }}</p>
        <p class="text-sm font-normal text-slate-900 mt-2">{{ optional($user->created_at)->format('d M, Y') }}</p>
      </div>
    </div>

    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5">
      <h2 class="font-normal text-sm text-slate-800 flex items-center gap-2 mb-3"><i data-lucide="clipboard-list" class="w-4 h-4 text-brand-600"></i> {{ __('app.ui.my_circulars') }}</h2>
      @if($jobs->isEmpty())
        <p class="text-xs text-slate-400 py-4 text-center bg-slate-50 rounded-xl">{{ __('app.ui.no_posts') }}</p>
      @else
        <div class="space-y-2">
          @foreach($jobs as $job)
            <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl">
              <div class="min-w-0">
                <p class="text-xs font-normal text-slate-800 truncate">{{ $job->title }}</p>
                <p class="text-[11px] text-slate-500 truncate">{{ $job->specific_location }} · {{ $job->salary }}</p>
              </div>
              <span class="shrink-0 text-[10px] font-normal px-2 py-0.5 rounded-full {{ $job->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-200 text-slate-600' }}">{{ $job->is_active ? __('app.ui.active') : __('app.ui.inactive') }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5">
      <h2 class="font-normal text-sm text-slate-800 flex items-center gap-2 mb-3"><i data-lucide="send" class="w-4 h-4 text-brand-600"></i> {{ __('app.ui.my_sent_applications') }}</h2>
      @if($applications->isEmpty())
        <p class="text-xs text-slate-400 py-4 text-center bg-slate-50 rounded-xl">{{ __('app.ui.no_applications') }}</p>
      @else
        <div class="space-y-2">
          @foreach($applications as $application)
            <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl">
              <div class="min-w-0">
                <p class="text-xs font-normal text-slate-800 truncate">{{ optional($application->tuitionJob)->title ?? __('app.ui.deleted_circular') }}</p>
                <p class="text-[11px] text-slate-500">{{ optional($application->created_at)->diffForHumans() }}</p>
              </div>
              @php
                $badge = ['pending' => 'bg-amber-50 text-amber-700', 'approved' => 'bg-brand-50 text-brand-700', 'rejected' => 'bg-rose-50 text-rose-700'][$application->status] ?? 'bg-slate-200 text-slate-600';
              @endphp
              <span class="shrink-0 text-[10px] font-normal px-2 py-0.5 rounded-full {{ $badge }}">{{ __('app.ui.status_' . $application->status) }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </section>
  </main>

  @push('scripts')
    <script>if (window.lucide) window.lucide.createIcons();</script>
  @endpush
@endsection
