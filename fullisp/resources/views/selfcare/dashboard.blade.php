@extends('selfcare.layout')

@section('title', 'Self Care Dashboard')

@php
    $f = $state['flags'];
    $brand = $state['brand'];
    $client = $state['user'];
    $bill = $state['billing'];
    $traffic = $state['traffic'] ?? null;
    $router = $state['router'] ?? null;

    $daysLeft = $bill['days_left'];
    $expired = $daysLeft !== null && $daysLeft <= 0;
    $daysLabel = $daysLeft === null ? '—' : ($expired ? abs($daysLeft) : $daysLeft);

    $showRechargeCard = $f['show_recharge'];
    $showDaysCard = $f['show_days_left'];
    $singleCard = $showRechargeCard xor $showDaysCard;

    $tileCount = (int) $f['show_packages'] + (int) $f['show_news'] + (int) $f['show_history'] + (int) $f['show_ticket'];

    $uploadText = $traffic ? \App\Services\SelfCareService::formatBytes($traffic['upload']) : '—';
    $downloadText = $traffic ? \App\Services\SelfCareService::formatBytes($traffic['download']) : '—';

    $gatewayMeta = [
        'bkash' => ['bKash', 'text-pink-600', 'border-pink-200', 'bg-pink-50', 'বিকাশ পেমেন্ট'],
        'nagad' => ['Nagad', 'text-orange-600', 'border-orange-200', 'bg-orange-50', 'নগদ পেমেন্ট'],
        'rocket' => ['Rocket', 'text-purple-600', 'border-purple-200', 'bg-purple-50', 'রকেট পেমেন্ট'],
        'dgepay' => ['DGE Pay', 'text-sky-600', 'border-sky-200', 'bg-sky-50', 'অনলাইন পেমেন্ট'],
        'eps' => ['EPS', 'text-indigo-600', 'border-indigo-200', 'bg-indigo-50', 'ব্যাংক পেমেন্ট'],
        'paystation' => ['PayStation', 'text-emerald-600', 'border-emerald-200', 'bg-emerald-50', 'অনলাইন পেমেন্ট'],
        'demo' => ['Demo', 'text-slate-600', 'border-slate-200', 'bg-slate-50', 'ডেমো পেমেন্ট'],
    ];
@endphp

@section('header')
<header class="bg-gradient-to-b from-[#0d4a36] to-[#083626] text-white px-4 pt-3 pb-4 shadow-md shrink-0 z-30">
    <div class="flex items-start justify-between gap-3">
        @if ($f['show_brand'])
            <div class="flex items-start gap-2.5 max-w-[50%]">
                <div class="w-12 h-12 rounded-2xl bg-white p-1 border-2 border-emerald-400/80 shadow-md flex items-center justify-center shrink-0 overflow-hidden">
                    @if ($brand['logo'])
                        <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" class="max-h-full max-w-full object-contain">
                    @else
                        <svg class="w-full h-full" viewBox="0 0 24 24" fill="none">
                            <path d="M4 6h16M4 12h10M4 18h7" stroke="#083626" stroke-width="2.5" stroke-linecap="round"/>
                            <circle cx="19" cy="17" r="3" fill="#00a86b"/>
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <h3 class="font-extrabold text-sm leading-tight tracking-wide truncate">{{ $brand['name'] }}</h3>
                    <p class="text-[10px] text-emerald-200/90 font-medium leading-tight mt-0.5">{{ $brand['tagline'] }}</p>
                    @if ($brand['address'])
                        <p class="text-[9.5px] text-emerald-300/80 leading-tight mt-1 line-clamp-1">{{ $brand['address'] }}</p>
                    @endif
                </div>
            </div>
        @else
            <div></div>
        @endif

        <div class="flex items-start gap-2.5 {{ $f['show_brand'] ? 'max-w-[50%]' : 'max-w-full' }} justify-end text-right">
            @if ($f['show_user_info'])
                <div class="min-w-0">
                    <h2 class="font-bold text-sm leading-tight truncate">{{ $client['name'] }}</h2>
                    <p class="text-[10px] text-emerald-200 font-medium mt-0.5">
                        Customer ID: <span class="font-mono font-bold text-white">{{ $client['client_id'] }}</span>
                    </p>
                    <p class="text-[10px] text-emerald-300 font-medium mt-0.5">
                        User Name:
                        <span class="font-mono font-bold text-emerald-100 bg-emerald-900/70 px-1 py-0.5 rounded border border-emerald-700/50">{{ $client['username'] }}</span>
                    </p>
                </div>
            @endif

            @if ($f['show_avatar'])
                <div class="w-12 h-12 rounded-full border-2 border-emerald-300/90 overflow-hidden flex items-center justify-center shrink-0 shadow-md bg-emerald-950">
                    @if ($client['photo'])
                        <img src="{{ asset($client['photo']) }}" alt="" class="w-full h-full object-cover">
                    @else
                        <svg class="w-full h-full text-emerald-200" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($f['show_password'])
        <div x-data="{ reveal: false }" data-password="{{ $state['password'] ?? '' }}"
             class="mt-3 bg-emerald-950/60 rounded-xl px-3 py-1.5 flex items-center justify-between text-xs border border-emerald-700/40">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-emerald-300 font-medium shrink-0">WiFi / PPPoE Pass:</span>
                <span class="font-mono font-bold text-white tracking-widest truncate"
                      x-text="reveal ? $root.dataset.password : '••••'">••••</span>
            </div>
            <button type="button" @click="reveal = !reveal"
                    class="text-[11px] text-emerald-300 hover:text-white underline font-semibold shrink-0 ml-2"
                    x-text="reveal ? 'Hide' : 'Show'">Show</button>
        </div>
    @endif
</header>
@endsection

@section('screen')
<div class="flex-1 flex flex-col min-h-0" x-data="selfcareApp()" x-init="startPolling()">

    <main class="sc-main px-4 py-3.5 space-y-3.5">

        @if ($client['disabled'])
            <div class="rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-600">
                Your connection is currently disabled. Please contact support.
            </div>
        @elseif ($bill['blocked'])
            <div class="rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-700">
                Your service is expired / blocked. Pay the due bill to reconnect.
            </div>
        @endif

        <div class="flex items-center justify-between text-[11px] text-slate-400">
            <span>Logged in as <span class="font-mono font-bold text-slate-500">{{ $client['username'] }}</span></span>
            <form method="POST" action="{{ route('selfcare.logout') }}">
                @csrf
                <button type="submit" class="font-bold text-rose-500 hover:text-rose-600">Logout</button>
            </form>
        </div>

        {{-- Section 1: quick action cards --}}
        @if ($showRechargeCard || $showDaysCard)
            <div class="grid gap-2.5 @if ($singleCard) grid-cols-1 @else grid-cols-2 @endif">
                @if ($showRechargeCard)
                    <button type="button" @click="modal = 'recharge'"
                            class="sc-card p-3 border border-base-200 flex items-center gap-2.5 cursor-pointer hover:border-emerald-300 transition tap-scale group text-left">
                        <span class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M21 18v1c0 1.1-.9 2-2 2H5c-1.11 0-2-.9-2-2V5c0-1.1.89-2 2-2h14c1.1 0 2 .9 2 2v1h-9c-1.11 0-2 .9-2 2v8c0 1.1.89 2 2 2h9zm-9-2h10V8H12v8zm4-2.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>
                        </span>
                        <span class="min-w-0 block">
                            <span class="text-xs font-bold leading-snug group-hover:text-emerald-700 transition block">Recharge / Pay</span>
                            <span class="text-[10px] text-slate-400 truncate mt-0.5 block">তাৎক্ষণিক অনলাইন বিল পরিশোধ করুন</span>
                        </span>
                    </button>
                @endif

                @if ($showDaysCard)
                    <button type="button" @click="modal = 'extend'"
                            class="sc-card p-3 border border-base-200 flex items-center gap-2.5 cursor-pointer hover:border-amber-300 transition tap-scale group text-left">
                        <span class="w-10 h-10 rounded-full {{ $expired ? 'bg-rose-50 border-rose-300' : 'bg-amber-50 border-amber-300' }} flex flex-col items-center justify-center shrink-0 leading-none shadow-sm">
                            <span class="text-sm font-extrabold {{ $expired ? 'text-rose-600' : 'text-amber-600' }}">{{ $daysLabel }}</span>
                            <span class="text-[8px] font-bold uppercase tracking-tighter {{ $expired ? 'text-rose-500' : 'text-amber-500' }}">{{ $expired ? 'Days Ago' : 'Days' }}</span>
                        </span>
                        <span class="min-w-0 block">
                            <span class="text-xs font-bold leading-snug group-hover:text-amber-700 transition block">
                                @if ($daysLeft === null)
                                    No Expiry Set
                                @elseif ($expired)
                                    Expired {{ $daysLabel }} Days Ago
                                @else
                                    {{ $daysLabel }} Days Left
                                @endif
                            </span>
                            <span class="text-[10px] text-slate-400 truncate mt-0.5 block">রিনিউ করতে বাকি</span>
                        </span>
                    </button>
                @endif
            </div>
        @endif

        {{-- Section 2: category tiles --}}
        @if ($tileCount > 0)
            <div class="grid gap-2
                @if ($tileCount === 1) grid-cols-1 @elseif ($tileCount === 2) grid-cols-2 @elseif ($tileCount === 3) grid-cols-3 @else grid-cols-4 @endif">
                @if ($f['show_packages'])
                    <button type="button" @click="modal = 'packages'"
                            class="sc-card p-2.5 border border-rose-300 flex flex-col items-center text-center hover:bg-rose-50/40 transition tap-scale">
                        <svg class="w-6 h-6 text-rose-500 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-tight">Internet<br>Packages</span>
                    </button>
                @endif

                @if ($f['show_news'])
                    <button type="button" @click="modal = 'news'"
                            class="sc-card p-2.5 border border-sky-300 flex flex-col items-center text-center hover:bg-sky-50/40 transition tap-scale">
                        <svg class="w-6 h-6 text-sky-600 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-tight">News &amp;<br>Event</span>
                    </button>
                @endif

                @if ($f['show_history'])
                    <button type="button" @click="modal = 'history'"
                            class="sc-card p-2.5 border border-emerald-300 flex flex-col items-center text-center hover:bg-emerald-50/40 transition tap-scale">
                        <svg class="w-6 h-6 text-emerald-600 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM12 9v4"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-tight">Payment<br>History</span>
                    </button>
                @endif

                @if ($f['show_ticket'])
                    <button type="button" @click="modal = 'ticket'"
                            class="sc-card p-2.5 border border-amber-300 flex flex-col items-center text-center hover:bg-amber-50/40 transition tap-scale">
                        <svg class="w-6 h-6 text-amber-500 mb-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                        <span class="text-[10px] font-bold leading-tight">Support &amp;<br>Ticket</span>
                    </button>
                @endif
            </div>
        @endif

        {{-- Section 3: subscription details --}}
        @if ($f['show_subscription'])
            <div class="sc-card p-4 space-y-3">
                <div class="flex items-center justify-between pb-1.5 border-b border-base-200">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $bill['blocked'] ? 'bg-rose-500' : 'bg-emerald-500' }} ring-4 {{ $bill['blocked'] ? 'ring-rose-50' : 'ring-emerald-50' }}"></span>
                        <span class="text-xs font-bold uppercase tracking-wide text-base-content/70">Subscription Details</span>
                    </div>
                    @if ($f['show_status'])
                        @if ($client['disabled'])
                            <span class="sc-chip bg-rose-50 text-rose-600 border border-rose-200">Disabled</span>
                        @elseif ($bill['blocked'])
                            <span class="sc-chip bg-rose-50 text-rose-600 border border-rose-200">Expired</span>
                        @else
                            <span class="sc-chip bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        @endif
                    @endif
                </div>

                @if ($f['show_package_row'])
                    <div class="flex items-center justify-between py-1 border-b border-base-200 gap-2">
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold text-base-content/50 block">Package</span>
                            <span class="text-xs font-bold block truncate">{{ $bill['package_name'] }}</span>
                            @if ($bill['rate_limit'])
                                <span class="text-[10px] text-base-content/50">Speed: {{ $bill['rate_limit'] }}</span>
                            @endif
                        </div>
                        @if ($f['show_change_package'])
                            <button type="button" @click="modal = 'packages'"
                                    class="text-xs font-bold px-3 py-1.5 rounded-full border border-emerald-600 text-emerald-600 hover:bg-emerald-50 transition tap-scale shrink-0">
                                Change Package
                            </button>
                        @endif
                    </div>
                @endif

                @if ($f['show_balance_row'])
                    <div class="flex items-center justify-between py-1 border-b border-base-200 gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold">Balance: <span class="text-emerald-600">{{ rtrim(rtrim(number_format($bill['credit'], 2), '0'), '.') }} Tk</span></span>
                                <span class="text-base-content/30">|</span>
                                <span class="text-xs font-bold">Due: <span class="text-rose-500 font-extrabold">{{ rtrim(rtrim(number_format($bill['due'], 2), '0'), '.') }} Tk</span></span>
                            </div>
                            <span class="text-[10px] text-base-content/50 block mt-0.5">
                                {{ $bill['due'] > 0 ? 'সব বকেয়া পরিশোধ করুন' : 'সব বকেয়া পরিশোধিত' }}
                            </span>
                        </div>
                        @if ($f['show_pay_now'])
                            <button type="button" @click="modal = 'recharge'"
                                    class="text-xs font-bold px-3.5 py-1.5 rounded-full border border-rose-500 text-rose-500 hover:bg-rose-50 transition flex items-center gap-1.5 tap-scale shrink-0">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                                Pay Now
                            </button>
                        @endif
                    </div>
                @endif

                @if ($f['show_expiry_row'])
                    <div class="flex items-center justify-between py-1 gap-2">
                        <div>
                            <span class="text-[11px] font-semibold text-base-content/50 block">Expiry Date</span>
                            <span class="text-xs font-bold block">
                                {{ $bill['expire_date'] ? \Illuminate\Support\Carbon::parse($bill['expire_date'])->format('d-M-Y') : '—' }}
                            </span>
                        </div>
                        @if ($f['show_extend'])
                            <button type="button" @click="modal = 'extend'"
                                    class="text-xs font-bold px-3 py-1.5 rounded-full border border-amber-500 text-amber-600 hover:bg-amber-50 transition flex items-center gap-1.5 tap-scale shrink-0">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                                Extend Time
                            </button>
                        @endif
                    </div>
                @endif

                @if (!empty($state['requests']))
                    <div class="pt-1.5 border-t border-base-200 space-y-1">
                        @foreach (array_slice($state['requests'], 0, 2) as $request)
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="text-base-content/60">{{ $request['type_label'] }}{{ $request['value'] ? ': '.$request['value'] : '' }}</span>
                                <span class="font-bold {{ $request['status'] === 'approved' ? 'text-emerald-600' : ($request['status'] === 'rejected' ? 'text-rose-500' : 'text-amber-600') }}">
                                    {{ $request['status_label'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        {{-- Section 4: traffic overview --}}
        @if ($f['show_traffic'])
            <div class="sc-card p-4 space-y-2.5">
                @if ($f['show_traffic_stats'])
                    <div class="flex items-center justify-between pb-2 border-b border-base-200 text-xs gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="w-6 h-6 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5 stroke-current stroke-2" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                            </span>
                            <div>
                                <span class="text-[10px] text-base-content/50 block leading-tight">Upload</span>
                                <span class="font-bold" x-text="upload">{{ $uploadText }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5 stroke-current stroke-2" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                            </span>
                            <div>
                                <span class="text-[10px] text-base-content/50 block leading-tight">Uptime</span>
                                <span class="font-bold" x-text="uptime">{{ $traffic['uptime'] ?? '—' }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-6 h-6 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5 stroke-current stroke-2" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                            </span>
                            <div>
                                <span class="text-[10px] text-base-content/50 block leading-tight">Download</span>
                                <span class="font-bold" x-text="download">{{ $downloadText }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($f['show_traffic_chart'])
                    <div class="h-40 w-full relative pt-1 overflow-hidden" x-ref="chart"
                         x-init="$el.innerHTML = buildChart(points)"></div>
                @endif

                @if ($f['show_traffic_live'])
                    <div class="flex items-center justify-between pt-1.5 border-t border-base-200 text-xs font-semibold">
                        <span class="text-sky-600">Download : <span class="font-bold" x-text="liveDown">{{ $traffic['live_down'] ?? '—' }}</span></span>
                        <span class="text-emerald-700">Upload : <span class="font-bold" x-text="liveUp">{{ $traffic['live_up'] ?? '—' }}</span></span>
                    </div>
                @endif
            </div>
        @endif

        {{-- Section 5: router connectivity --}}
        @if ($f['show_router'] && $router)
            <div class="sc-card p-4 space-y-2.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 stroke-current stroke-2" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/></svg>
                        <span class="text-xs font-bold uppercase tracking-wide">Router Connectivity</span>
                    </div>
                    <span class="sc-chip {{ $router['online'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-600 border border-rose-200' }}">
                        {{ $router['online'] ? 'Online' : 'Offline' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 bg-base-200/60 p-2.5 rounded-xl text-xs">
                    <div>
                        <span class="text-[10px] text-base-content/50 block font-semibold">Gateway IP</span>
                        <span class="font-mono font-bold">{{ $router['gateway'] }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-base-content/50 block font-semibold">Client IP</span>
                        <span class="font-mono font-bold">{{ $router['client_ip'] }}</span>
                    </div>
                </div>

                @if ($f['show_ping'])
                    <div class="flex items-center justify-between text-xs pt-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $router['online'] ? 'bg-emerald-500 animate-pulse' : 'bg-rose-400' }}"></span>
                            <span class="font-bold" x-text="pingLabel">— ms</span>
                        </div>
                        <button type="button" @click="ping()" :disabled="pingBusy"
                                class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-300 px-3 py-1 rounded-full hover:bg-emerald-100 transition tap-scale disabled:opacity-50">
                            <span x-text="pingBusy ? 'Testing...' : 'Ping Test'">Ping Test</span>
                        </button>
                    </div>
                @endif
            </div>
        @endif
    </main>

    {{-- Bottom navigation --}}
    @if ($f['show_nav'])
        <nav class="bg-base-100 border-t border-base-200 px-5 py-2.5 flex items-center justify-between text-[11px] font-semibold text-base-content/40 shrink-0 select-none">
            <button type="button" class="flex flex-col items-center text-emerald-700 tap-scale">
                <svg class="w-5 h-5 fill-current mb-0.5" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                <span>Dashboard</span>
            </button>

            @if ($f['show_nav_servers'])
                <button type="button" @click="modal = 'packages'" class="flex flex-col items-center hover:text-emerald-700 tap-scale">
                    <svg class="w-5 h-5 fill-current mb-0.5" viewBox="0 0 24 24"><path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM17 13l-5 5-5-5h3V9h4v4h3z"/></svg>
                    <span>Servers</span>
                </button>
            @endif

            @if ($f['show_nav_support'])
                <button type="button" @click="modal = 'ticket'" class="flex flex-col items-center hover:text-emerald-700 tap-scale">
                    <svg class="w-5 h-5 fill-current mb-0.5" viewBox="0 0 24 24"><path d="M20 6h-1v-2c0-.55-.45-1-1-1h-2c-.55 0-1 .45-1 1v2H9V4c0-.55-.45-1-1-1H6c-.55 0-1 .45-1 1v2H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2h2v2h-2V4zM6 4h2v2H6V4zm14 15H4V10h16v9z"/></svg>
                    <span>Support</span>
                </button>
            @endif

            @if ($f['show_nav_history'])
                <button type="button" @click="modal = 'history'" class="flex flex-col items-center hover:text-emerald-700 tap-scale">
                    <svg class="w-5 h-5 fill-current mb-0.5" viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg>
                    <span>History</span>
                </button>
            @endif
        </nav>
    @endif

    {{-- ======================= MODALS ======================= --}}

    {{-- Recharge / Pay --}}
    @if ($f['show_recharge'] || $f['show_pay_now'])
        <div x-show="modal === 'recharge'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-base-200 pb-2.5">
                    <h3 class="font-bold text-sm">পেমেন্ট গেটওয়ে নির্বাচন করুন</h3>
                    <button type="button" @click="modal = null" class="text-base-content/40 hover:text-base-content text-lg font-bold">&#10005;</button>
                </div>

                <div class="bg-emerald-50 rounded-2xl p-3 flex justify-between items-center text-xs">
                    <span class="text-slate-600 font-semibold">বিল পরিশোধ:</span>
                    <span class="text-base font-extrabold text-emerald-700">{{ rtrim(rtrim(number_format($bill['due'], 2), '0'), '.') }} Tk</span>
                </div>

                @if (empty($state['gateways']))
                    <p class="text-xs text-center text-rose-500 py-3">
                        অনলাইন পেমেন্ট এখন বন্ধ আছে।
                        @if (!empty($state['support_phone']))
                            সাপোর্টে কল করুন: {{ $state['support_phone'] }}
                        @endif
                    </p>
                @else
                    <form method="POST" action="{{ route('selfcare.recharge') }}">
                        @csrf
                        <div class="grid grid-cols-2 gap-2.5 mb-3">
                            @foreach ($state['gateways'] as $index => $gateway)
                                @php $meta = $gatewayMeta[$gateway] ?? [ucfirst($gateway), 'text-emerald-600', 'border-emerald-200', 'bg-emerald-50', '']; @endphp
                                <label class="cursor-pointer">
                                    <input type="radio" name="gateway" value="{{ $gateway }}" class="peer sr-only" {{ $index === 0 ? 'checked' : '' }} required>
                                    <span class="p-3 border rounded-2xl flex flex-col items-center transition peer-checked:border-emerald-500 peer-checked:bg-emerald-50/60 {{ $meta[2] }} bg-base-100">
                                        <span class="font-bold text-xs {{ $meta[1] }}">{{ $meta[0] }}</span>
                                        <span class="text-[10px] text-slate-400 mt-0.5">{{ $meta[4] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <input type="number" name="amount" step="0.01" min="1" max="{{ $bill['due'] }}"
                               value="{{ $bill['due'] }}" required
                               class="input input-bordered w-full text-xs mb-2" placeholder="Amount (Tk)">
                        <input type="text" name="phone" value="{{ $client['phone'] ?? '' }}"
                               class="input input-bordered w-full text-xs mb-3" placeholder="Your phone number">

                        <button type="submit" class="btn btn-primary w-full rounded-xl text-xs font-bold shadow">
                            Proceed to Payment
                        </button>
                    </form>
                @endif

                <button type="button" @click="modal = null"
                        class="w-full py-2.5 rounded-xl border border-base-300 text-xs font-semibold hover:bg-base-200 transition">
                    বাতিল করুন
                </button>
            </div>
        </div>
    @endif

    {{-- Extend time --}}
    @if ($f['show_days_left'] || $f['show_extend'])
        <div x-show="modal === 'extend'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-3.5">
                <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-600 border border-amber-200 mx-auto flex items-center justify-center">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                </div>
                <div class="text-center">
                    <h3 class="font-bold text-sm">ইন্টারনেট মেয়াদ বৃদ্ধি</h3>
                    <p class="text-xs text-base-content/60 mt-1">জরুরি প্রয়োজনে গ্রেস পিরিয়ড সক্রিয় করতে চান? ISP অনুমোদনের পর সক্রিয় হবে।</p>
                </div>

                <form method="POST" action="{{ route('selfcare.extend.request') }}">
                    @csrf
                    <select name="days" class="select select-bordered w-full text-xs mb-2">
                        <option value="3">৩ দিন (3 days)</option>
                        <option value="5">৫ দিন (5 days)</option>
                        <option value="7">৭ দিন (7 days)</option>
                        <option value="15">১৫ দিন (15 days)</option>
                    </select>
                    <input type="text" name="message" maxlength="500"
                           class="input input-bordered w-full text-xs mb-3" placeholder="কারণ (ঐচ্ছিক)">
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 py-2.5 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-xl shadow transition tap-scale">
                            হ্যাঁ, রিকোয়েস্ট পাঠান
                        </button>
                        <button type="button" @click="modal = null" class="px-4 py-2.5 bg-base-200 text-base-content font-bold text-xs rounded-xl">
                            বাতিল
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Internet packages --}}
    @if ($f['show_packages'] || $f['show_change_package'] || $f['show_nav_servers'])
        <div x-show="modal === 'packages'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-3.5">
                <div class="flex items-center justify-between border-b border-base-200 pb-2">
                    <h3 class="font-bold text-sm">প্যাকেজসমূহ</h3>
                    <button type="button" @click="modal = null" class="text-base-content/40 hover:text-base-content font-bold">&#10005;</button>
                </div>

                <div class="space-y-2 text-xs max-h-72 overflow-y-auto">
                    @if (empty($state['packages']))
                        <p class="text-center text-base-content/50 py-6">কোনো প্যাকেজ পাওয়া যায়নি।</p>
                    @endif
                    @foreach ($state['packages'] ?? [] as $package)
                        <div class="p-3 rounded-2xl flex justify-between items-center gap-2 {{ $package['current'] ? 'border border-emerald-500 bg-emerald-50/50' : 'border border-base-200 bg-base-200/50' }}">
                            <div class="min-w-0">
                                <span class="font-bold block truncate {{ $package['current'] ? 'text-emerald-800' : '' }}">
                                    {{ $package['name'] }}
                                    @if ($package['current'])<span class="text-[9px] uppercase">(Current)</span>@endif
                                </span>
                                <span class="text-[10px] text-base-content/50">{{ $package['rate_limit'] }}</span>
                            </div>
                            @if ($package['current'])
                                <span class="font-bold text-emerald-700 shrink-0">—</span>
                            @elseif ($f['show_change_package'])
                                <form method="POST" action="{{ route('selfcare.package.request') }}">
                                    @csrf
                                    <input type="hidden" name="profile" value="{{ $package['name'] }}">
                                    <button type="submit" class="text-[11px] font-bold px-2.5 py-1.5 rounded-full border border-emerald-600 text-emerald-700 hover:bg-emerald-50 transition shrink-0">
                                        {{ $package['price'] !== null ? number_format($package['price'], 0).' Tk' : 'Change' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <button type="button" @click="modal = null" class="w-full py-2.5 bg-base-200 text-base-content font-bold text-xs rounded-xl">বন্ধ করুন</button>
            </div>
        </div>
    @endif

    {{-- News & event --}}
    @if ($f['show_news'])
        <div x-show="modal === 'news'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-3 text-center">
                <div class="w-12 h-12 rounded-full bg-sky-50 text-sky-600 border border-sky-200 mx-auto flex items-center justify-center">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                </div>
                <h3 class="font-bold text-sm">{{ $state['notice']['title'] }}</h3>
                <p class="text-xs text-left bg-base-200/60 p-3 rounded-xl border border-base-200 whitespace-pre-line">{{ $state['notice']['body'] }}</p>
                <button type="button" @click="modal = null" class="w-full py-2.5 bg-emerald-600 text-white font-bold text-xs rounded-xl shadow">ঠিক আছে</button>
            </div>
        </div>
    @endif

    {{-- Payment history --}}
    @if ($f['show_history'] || $f['show_nav_history'])
        <div x-show="modal === 'history'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-3">
                <div class="flex items-center justify-between border-b border-base-200 pb-2">
                    <h3 class="font-bold text-sm">পেমেন্ট হিস্ট্রি</h3>
                    <button type="button" @click="modal = null" class="text-base-content/40 hover:text-base-content font-bold">&#10005;</button>
                </div>

                <div class="space-y-2 text-xs max-h-72 overflow-y-auto">
                    @if (empty($state['history']))
                        <p class="text-center text-base-content/50 py-6">এখনও কোনো পেমেন্ট নেই।</p>
                    @endif
                    @foreach ($state['history'] ?? [] as $entry)
                        <div class="p-2.5 bg-base-200/60 rounded-xl border border-base-200 flex justify-between items-center gap-2">
                            <div class="min-w-0">
                                <span class="font-bold block">{{ $entry['month'] }}</span>
                                <span class="text-[10px] text-base-content/50">{{ $entry['method'] }} &middot; {{ $entry['paid_at'] }}</span>
                            </div>
                            <span class="font-bold text-emerald-600 shrink-0">{{ rtrim(rtrim(number_format($entry['amount'], 2), '0'), '.') }} Tk</span>
                        </div>
                    @endforeach
                </div>

                <button type="button" @click="modal = null" class="w-full py-2.5 bg-base-200 text-base-content font-bold text-xs rounded-xl">বন্ধ করুন</button>
            </div>
        </div>
    @endif

    {{-- Support ticket --}}
    @if ($f['show_ticket'] || $f['show_nav_support'])
        <div x-show="modal === 'ticket'" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="w-full max-w-sm bg-base-100 text-base-content rounded-3xl p-5 shadow-2xl space-y-3">
                <div class="flex items-center justify-between border-b border-base-200 pb-2">
                    <h3 class="font-bold text-sm">সাপোর্ট টিকিট তৈরি করুন</h3>
                    <button type="button" @click="modal = null" class="text-base-content/40 hover:text-base-content font-bold">&#10005;</button>
                </div>

                <form method="POST" action="{{ route('selfcare.ticket') }}" class="space-y-2">
                    @csrf
                    <input type="text" name="subject" required maxlength="150"
                           class="input input-bordered w-full text-xs" placeholder="সমস্যার বিষয় (উদাঃ ধীরগতির ইন্টারনেট)">
                    <textarea name="message" rows="3" required maxlength="2000"
                              class="textarea textarea-bordered w-full text-xs" placeholder="বিস্তারিত লিখুন..."></textarea>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 py-2.5 bg-emerald-600 text-white font-bold text-xs rounded-xl shadow">সাবমিট করুন</button>
                        <button type="button" @click="modal = null" class="px-4 py-2.5 bg-base-200 text-base-content font-bold text-xs rounded-xl">বাতিল</button>
                    </div>
                </form>

                @if (!empty($state['tickets']))
                    <div class="pt-2 border-t border-base-200 space-y-2 max-h-40 overflow-y-auto">
                        @foreach ($state['tickets'] as $ticket)
                            <div class="p-2.5 bg-base-200/60 rounded-xl text-[11px]">
                                <div class="flex justify-between gap-2">
                                    <span class="font-bold truncate">{{ $ticket['subject'] }}</span>
                                    <span class="font-bold shrink-0 {{ $ticket['status'] === 'replied' ? 'text-emerald-600' : ($ticket['status'] === 'closed' ? 'text-base-content/40' : 'text-amber-600') }}">
                                        {{ ucfirst($ticket['status']) }}
                                    </span>
                                </div>
                                @if ($ticket['reply'])
                                    <p class="text-emerald-700 mt-1 bg-emerald-50 border border-emerald-100 rounded-lg p-2">{{ $ticket['reply'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function buildChart(points) {
        if (!points || !points.length) {
            return '<div class="h-40 flex items-center justify-center text-xs text-base-content/40">No traffic data yet</div>';
        }

        var width = Math.max(points.length, 1) * 10;
        var height = 140;
        var base = height - 4;
        var max = 1;
        points.forEach(function (p) { max = Math.max(max, p.down, p.up); });

        var stems = '';
        points.forEach(function (p, i) {
            var x = i * 10 + 5;
            var dh = Math.max(2, (p.down / max) * (height - 24));
            stems += '<line x1="' + x + '" y1="' + base + '" x2="' + x + '" y2="' + (base - dh) + '" stroke="#38bdf8" stroke-width="2.5" stroke-linecap="round"/>';
            stems += '<circle cx="' + x + '" cy="' + (base - dh) + '" r="2" fill="#0284c7"/>';
            if (p.up > 0) {
                var uh = Math.max(2, (p.up / max) * (height - 24));
                stems += '<line x1="' + (x + 3) + '" y1="' + base + '" x2="' + (x + 3) + '" y2="' + (base - uh) + '" stroke="#34d399" stroke-width="2.5" stroke-linecap="round"/>';
            }
        });

        return '<svg viewBox="0 0 ' + (width + 6) + ' ' + height + '" class="w-full h-40" preserveAspectRatio="none">' + stems + '</svg>';
    }

    function selfcareApp() {
        return {
            modal: null,
            points: @js($state['traffic']['chart'] ?? []),
            uptime: @js($state['traffic']['uptime'] ?? '—'),
            upload: @js(isset($state['traffic']) ? \App\Services\SelfCareService::formatBytes($state['traffic']['upload']) : '—'),
            download: @js(isset($state['traffic']) ? \App\Services\SelfCareService::formatBytes($state['traffic']['download']) : '—'),
            liveUp: @js($state['traffic']['live_up'] ?? '—'),
            liveDown: @js($state['traffic']['live_down'] ?? '—'),
            pingLabel: '— ms',
            pingBusy: false,
            timer: null,

            startPolling: function () {
                var self = this;
                if (this.timer) {
                    clearInterval(this.timer);
                }
                this.timer = setInterval(function () { self.refresh(); }, 30000);
            },

            refresh: function () {
                var self = this;
                fetch(@js(route('selfcare.state')), { headers: { 'Accept': 'application/json' } })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) {
                        if (!data) return;
                        if (data.traffic) {
                            self.uptime = data.traffic.uptime;
                            self.upload = formatBytes(data.traffic.upload);
                            self.download = formatBytes(data.traffic.download);
                            self.liveUp = data.traffic.live_up || '—';
                            self.liveDown = data.traffic.live_down || '—';
                            self.points = data.traffic.chart || [];
                            if (self.$refs.chart) {
                                self.$refs.chart.innerHTML = buildChart(self.points);
                            }
                        }
                    })
                    .catch(function () {});
            },

            ping: function () {
                var self = this;
                this.pingBusy = true;
                this.pingLabel = '... ms';
                var token = document.querySelector('meta[name="csrf-token"]').content;
                fetch(@js(route('selfcare.ping')), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        self.pingLabel = data.ok ? data.ms + ' ms' : 'Unreachable';
                    })
                    .catch(function () { self.pingLabel = 'Unreachable'; })
                    .finally(function () { self.pingBusy = false; });
            }
        };
    }

    function formatBytes(bytes) {
        var units = ['B', 'Kb', 'Mb', 'Gb', 'Tb'];
        var index = 0;
        var value = Number(bytes) || 0;
        while (value >= 1024 && index < units.length - 1) {
            value /= 1024;
            index++;
        }
        return (Math.round(value * 10) / 10) + ' ' + units[index];
    }
</script>
@endpush
