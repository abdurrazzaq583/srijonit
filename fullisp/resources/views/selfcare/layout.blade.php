<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Self Care') - {{ $appName ?? config('app.name') }}</title>
    <x-theme-head />
    <style>
        html, body { min-height: 100%; }
        body {
            background: radial-gradient(circle at 50% 20%, #11382b 0%, #061c14 100%);
            font-family: 'Plus Jakarta Sans', 'Hind Siliguri', system-ui, sans-serif;
        }
        .sc-frame {
            width: 100%;
            max-width: 420px;
            min-height: 100dvh;
            margin: 0 auto;
            background: #f4f7f5;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }
        @media (min-width: 640px) {
            body { padding: 1rem; }
            .sc-frame {
                min-height: auto;
                height: 890px;
                border-radius: 44px;
                box-shadow: 0 25px 70px rgba(0,0,0,.5), 0 0 0 10px #09241a;
                border: 1px solid #0d2b21;
            }
        }
        [data-theme='dark'] .sc-frame { background: #161b19; }
        .sc-main { flex: 1; overflow-y: auto; -ms-overflow-style: none; scrollbar-width: none; }
        .sc-main::-webkit-scrollbar { display: none; }
        .tap-scale:active { transform: scale(.96); transition: transform .1s ease; }
        .sc-card {
            background: var(--color-base-100);
            border: 1px solid var(--color-base-200);
            border-radius: 1.5rem;
            box-shadow: 0 8px 24px -6px rgba(0,0,0,.05);
        }
        [data-theme='dark'] .sc-card { box-shadow: 0 8px 24px -6px rgba(0,0,0,.35); }
        .sc-chip {
            display: inline-flex;
            align-items: center;
            gap: .25rem;
            border-radius: 9999px;
            padding: .125rem .625rem;
            font-size: .6875rem;
            font-weight: 700;
        }
    </style>
</head>
<body class="flex items-center justify-center text-slate-800">
    <div class="sc-frame">

        @hasSection('header')
            @yield('header')
        @else
            <header class="bg-gradient-to-b from-[#0d4a36] to-[#083626] text-white px-5 pt-5 pb-5 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-white p-1 flex items-center justify-center shrink-0 overflow-hidden">
                        @if (!empty($brandLogo))
                            <img src="{{ $brandLogo }}" alt="logo" class="max-h-full max-w-full object-contain">
                        @else
                            <svg class="w-full h-full text-[#083626]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2 2 7l10 5 10-5-10-5zm0 9L2 16l10 5 10-5-10-5z"/></svg>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-sm tracking-wide truncate">{{ $appName ?? config('app.name') }}</h3>
                        <p class="text-[10px] text-emerald-200/90 font-medium">Self Care Portal</p>
                    </div>
                </div>
            </header>
        @endif

        <div id="scFlash" class="px-4 pt-3 shrink-0 space-y-2">
            @if (session('success'))
                <div class="alert alert-success py-2 text-xs shadow-sm" x-data x-init="setTimeout(() => $el.remove(), 6000)">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-error py-2 text-xs shadow-sm" x-data x-init="setTimeout(() => $el.remove(), 6000)">
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error py-2 text-xs shadow-sm">
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif
        </div>

        @yield('screen')

        @stack('scripts')
    </div>
</body>
</html>
