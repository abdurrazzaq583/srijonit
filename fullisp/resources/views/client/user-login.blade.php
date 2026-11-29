<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $settings['company_name'] ?? 'ISP Portal' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans Bengali', 'Hind Siliguri', sans-serif; background: #f3f4f6; color: #111827; min-height: 100vh; }
        .max-w-md { max-width: 480px; margin: 0 auto; }
        .w-full { width: 100%; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .mx-4 { margin-left: 16px; margin-right: 16px; }
        .mt-1 { margin-top: 4px; } .mt-2 { margin-top: 8px; } .mt-3 { margin-top: 12px; } .mt-4 { margin-top: 16px; } .mt-6 { margin-top: 24px; } .mt-8 { margin-top: 32px; }
        .mb-1 { margin-bottom: 4px; } .mb-2 { margin-bottom: 8px; } .mb-3 { margin-bottom: 12px; }
        .pb-6 { padding-bottom: 24px; }
        .p-4 { padding: 16px; } .p-5 { padding: 20px; } .p-6 { padding: 24px; }
        .pt-8 { padding-top: 32px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-xs { font-size: 12px; } .text-sm { font-size: 14px; } .text-base { font-size: 16px; } .text-lg { font-size: 18px; } .text-2xl { font-size: 24px; }
        .font-bold { font-weight: 700; } .font-extrabold { font-weight: 800; } .font-semibold { font-weight: 600; }
        .tracking-tight { letter-spacing: -0.01em; }
        .text-gray-400 { color: #9ca3af; } .text-gray-500 { color: #6b7280; } .text-gray-600 { color: #4b5563; } .text-gray-900 { color: #111827; }
        .text-white { color: #ffffff; } .text-blue-600 { color: #2563eb; }
        .placeholder-gray-400::placeholder { color: #9ca3af; }
        .opacity-80 { opacity: .8; } .opacity-90 { opacity: .9; }
        .relative { position: relative; }
        .absolute { position: absolute; }
        .fixed { position: fixed; }
        .inset-0 { top: 0; right: 0; bottom: 0; left: 0; }
        .bottom-2 { bottom: 8px; }
        .z-50 { z-index: 50; }
        .hidden { display: none !important; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .items-end { align-items: flex-end; }
        .items-stretch { align-items: stretch; }
        .justify-center { justify-content: center; }
        .justify-between { justify-content: space-between; }
        .gap-1 { gap: 4px; } .gap-1\.5 { gap: 6px; } .gap-2 { gap: 8px; } .gap-3 { gap: 12px; }
        .inline-flex { display: inline-flex; }
        .space-y-3 > * + * { margin-top: 12px; }

        .rounded-2xl { border-radius: 18px; }
        .rounded-xl { border-radius: 12px; }
        .rounded-lg { border-radius: 8px; }
        .rounded-full { border-radius: 9999px; }
        .overflow-hidden { overflow: hidden; }

        .shadow-md { box-shadow: 0 4px 6px -1px rgba(0,0,0,.1), 0 2px 4px -2px rgba(0,0,0,.1); }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -4px rgba(0,0,0,.1); }

        .bg-gray-100 { background: #f3f4f6; }
        .bg-white { background: #ffffff; }
        .bg-white\/15 { background: rgba(255,255,255,.15); }
        .bg-red-100 { background: #fee2e2; }
        .bg-emerald-100 { background: #d1fae5; }
        .border-red-300 { border-color: #fca5a5; }
        .border-emerald-300 { border-color: #6ee7b7; }
        .text-red-700 { color: #b91c1c; }
        .text-emerald-800 { color: #065f46; }
        .border { border: 1px solid #d1d5db; }
        .border-gray-300 { border-color: #d1d5db; }

        .bg-gradient-to-br { background: linear-gradient(135deg, #1d4ed8, #2563eb 50%, #3b82f6); }

        .h-16 { height: 64px; } .w-16 { width: 64px; }
        .h-44 { height: 176px; }
        .h-3\.5 { height: 14px; } .w-3\.5 { width: 14px; }
        .w-4 { width: 16px; } .h-4 { height: 16px; }
        .w-1\.5 { width: 6px; } .h-1\.5 { height: 6px; }
        .object-contain { object-fit: contain; } .object-cover { object-fit: cover; }
        .object-center { object-position: center; }
        .bg-white\/50 { background: rgba(255,255,255,.5); }

        .shrink-0 { flex-shrink: 0; }
        .leading-none { line-height: 1; }
        .flex-1 { flex: 1 1 0%; }
        .leading-relaxed { line-height: 1.625; }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .snap-x { scroll-snap-type: x mandatory; }
        .snap-mandatory { scroll-snap-type: x mandatory; }
        .snap-center { scroll-snap-align: center; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .fade-up { animation: fadeUp .4s ease-out; }

        .transition-transform { transition: transform .15s ease; }
        .active\:scale-95:active { transform: scale(.95); }

        input:focus { outline: none; }

        .btn-primary {
            display: block; width: 100%; padding: 16px; background: #2563eb; color: #fff;
            border: 0; border-radius: 12px; font-weight: 700; font-size: 18px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,.1); cursor: pointer;
        }
        .btn-primary:active { transform: scale(.95); }

        .modal-backdrop { background: rgba(0,0,0,.6); display: none; }
        .modal-backdrop.show { display: flex; }
        .modal-sheet { background: #fff; width: 100%; max-width: 480px; border-radius: 24px 24px 0 0; padding: 24px; }

        .p-1 { padding: 4px; } .p-3 { padding: 12px; } .p-5 { padding: 20px; }
        .px-4 { padding-left: 16px; padding-right: 16px; }
        .py-1\.5 { padding-top: 6px; padding-bottom: 6px; }
        .py-4 { padding-top: 16px; padding-bottom: 16px; }
        .mt-0\.5 { margin-top: 2px; }
        .left-0 { left: 0; } .right-0 { right: 0; }
        .overflow-x-auto { overflow-x: auto; }
        .flex-col { flex-direction: column; }
        .items-end { align-items: flex-end; }
        .shadow { box-shadow: 0 1px 3px rgba(0,0,0,.1), 0 1px 2px rgba(0,0,0,.06); }
        .bg-blue-600 { background: #2563eb; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen">

    <div class="w-full max-w-md mx-auto">

        <!-- ═══════════ Header (Logo + Company) ═══════════ -->
        <div class="bg-gradient-to-br from-blue-700 via-blue-600 to-blue-500 text-white p-5 pt-8 text-center relative">
            @if(! empty($settings['logo_url']))
                <img src="{{ $settings['logo_url'] }}" alt="Logo" class="h-16 w-16 object-contain rounded-full mx-auto mb-3 shadow-lg bg-white p-1"
                     onerror="this.style.display='none'">
            @endif
            <h1 class="text-2xl font-extrabold tracking-tight">{{ $settings['company_name'] ?? 'আমাদের ইন্টারনেট' }}</h1>
            @if(! empty($settings['subtitle']))
                <p class="text-sm mt-1 opacity-90">{{ $settings['subtitle'] }}</p>
            @endif
            @if(! empty($settings['company_address']))
                <p class="text-xs mt-2 opacity-80 flex items-center justify-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    {{ $settings['company_address'] }}
                </p>
            @endif
            <div class="mt-3 inline-flex items-center gap-2 bg-white/15 rounded-full px-4 py-1.5 text-sm font-semibold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                সাপোর্ট: {{ $settings['support_number'] ?? '' }}
            </div>
        </div>

        @if (session('error'))
            <div class="mx-4 mt-4 bg-red-100 border border-red-300 text-red-700 p-3 rounded-xl text-sm">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="mx-4 mt-4 bg-emerald-100 border border-emerald-300 text-emerald-800 p-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif

        <!-- ═══════════ Offer Carousel ═══════════ -->
        @if(count($carousel) > 0)
            <div class="mx-4 mt-4">
                <div class="relative rounded-2xl overflow-hidden shadow-lg">
                    <div id="carousel" class="flex overflow-x-auto no-scrollbar snap-x snap-mandatory">
                        @foreach($carousel as $i => $img)
                            <div class="w-full shrink-0 snap-center relative">
                                <img src="{{ $img }}" alt="Offer {{ $i+1 }}" class="w-full h-44 object-cover" onerror="this.closest('div').style.display='none'">
                            </div>
                        @endforeach
                    </div>
                    @if(count($carousel) > 1)
                        <div class="absolute bottom-2 right-0 left-0 flex justify-center gap-1.5">
                            @foreach($carousel as $i => $img)
                                <button onclick="goSlide({{ $i }})" class="dot w-1.5 h-1.5 rounded-full bg-white/50 {{ $i === 0 ? 'bg-white' : '' }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ═══════════ Login Box ═══════════ -->
        <div class="mx-4 mt-4 fade-up">
            <div class="bg-white p-4 rounded-2xl shadow-lg">
                <h2 class="font-bold text-center mb-1">মোবাইল, ইউজারনেম বা ভাউচার নম্বর দিন</h2>
                <form action="{{ route('user-login.process') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="text" name="input" value="{{ old('input') }}" required
                           placeholder="মোবাইল / ইউজারনেম / ভাউচার নম্বর"
                           class="w-full p-4 rounded-xl bg-gray-100 border border-gray-300 text-center text-base font-semibold placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none">
                    <button type="submit" class="w-full py-4 bg-blue-600 text-white rounded-xl font-bold text-lg shadow-md active:scale-95 transition-transform">
                        সাবমিট করুন
                    </button>
                </form>
            </div>
        </div>

        <!-- ═══════════ Packages ═══════════ -->
        @if(count($packages) > 0)
            <div class="mx-4 mt-6">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="text-lg font-extrabold">📦 আমাদের প্যাকেজ</h2>
                    <span class="text-xs text-gray-500">{{ count($packages) }} টি প্যাকেজ</span>
                </div>
                <div class="space-y-3">
                    @foreach($packages as $package)
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden flex items-stretch">
                            <div class="flex-1 p-4">
                                <h3 class="font-bold">{{ $package->name }}</h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    @if($package->duration_value)
                                        {{ $package->duration_value >= 1440 ? intdiv($package->duration_value, 1440).' দিন' : ($package->duration_value >= 60 ? intdiv($package->duration_value, 60).' ঘণ্টা' : $package->duration_value.' মিনিট') }}
                                    @else
                                        আনলিমিটেড
                                    @endif
                                    @if($package->basePackage?->user_profile)
                                        · {{ $package->basePackage->user_profile }}
                                    @endif
                                </p>
                            </div>
                            <div class="p-3 flex flex-col items-end justify-center gap-1">
                                <span class="font-extrabold text-lg text-blue-600">৳{{ number_format($package->price, 0) }}</span>
                                <button onclick="openBuy('{{ $package->name }}', '{{ number_format($package->price, 0) }}')"
                                        class="px-4 py-1.5 bg-blue-600 text-white rounded-lg text-sm font-semibold shadow active:scale-95 transition-transform">
                                    কিনুন
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-center text-xs text-gray-400 mt-2">প্যাকেজ কিনতে ক্লিক করুন — আপনার মোবাইল নম্বর দিয়ে লগইন করে কিনতে পারবেন।</p>
            </div>
        @endif

        <!-- ═══════════ Company Overview ═══════════ -->
        @if(! empty($settings['overview_title']) || ! empty($settings['overview_text']))
            <div class="mx-4 mt-6 bg-white rounded-2xl shadow-lg p-5">
                <h3 class="font-extrabold text-lg mb-2">{{ $settings['overview_title'] ?? 'আমাদের সম্পর্কে' }}</h3>
                <p class="text-sm text-gray-600 leading-relaxed">{{ $settings['overview_text'] }}</p>
            </div>
        @endif

        <!-- Footer -->
        <div class="text-center text-xs text-gray-400 mt-8 pb-6">
            <p>{{ $settings['company_name'] ?? '' }} © {{ date('Y') }}</p>
            <p class="mt-1">সাপোর্ট: {{ $settings['support_number'] ?? '' }}</p>
        </div>

    </div>

    <!-- ═══════════ Buy Modal ═══════════ -->
    <div id="buyModal" class="modal-backdrop fixed inset-0 z-50 items-end justify-center" onclick="if(event.target===this) closeBuy()">
        <div class="modal-sheet fade-up">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-extrabold text-lg">🛒 প্যাকেজ কিনুন</h3>
                <button onclick="closeBuy()" class="text-gray-400 text-2xl leading-none">&times;</button>
            </div>
            <p class="text-sm text-gray-600" id="buyPkgText"></p>
            <form action="{{ route('user-login.buy-lookup') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <input type="text" name="phone" placeholder="আপনার মোবাইল / ইউজারনেম"
                       class="w-full p-4 rounded-xl bg-gray-100 border border-gray-300 text-center font-semibold placeholder-gray-400 outline-none focus:border-blue-500">
                <button type="submit" class="w-full py-4 bg-blue-600 text-white rounded-xl font-bold text-lg shadow active:scale-95 transition-transform">
                    চালিয়ে যান →
                </button>
            </form>
            <p class="text-xs text-gray-400 text-center mt-2">আগে থেকে ইউজার না থাকলে ভাউচার/লগইন করে অ্যাকাউন্ট চালু করে কিনুন।</p>
        </div>
    </div>

    <script>
        function openBuy(name, price) {
            document.getElementById('buyPkgText').textContent = 'প্যাকেজ: ' + name + ' — ৳' + price;
            document.getElementById('buyModal').classList.add('show');
        }
        function closeBuy() {
            document.getElementById('buyModal').classList.remove('show');
        }

        // Carousel
        const track = document.getElementById('carousel');
        const slides = track ? Array.from(track.children) : [];
        const dots = Array.from(document.querySelectorAll('.dot'));
        let cur = 0;
        function goSlide(i) {
            if (!track || !slides[i]) return;
            cur = i;
            track.scrollTo({ left: slides[i].offsetLeft, behavior: 'smooth' });
            dots.forEach((d, di) => d.classList.toggle('bg-white', di === i));
        }
        if (slides.length > 1) setInterval(() => goSlide((cur + 1) % slides.length), 3500);
        if (track) {
            track.addEventListener('scroll', () => {
                let idx = Math.round(track.scrollLeft / track.clientWidth);
                dots.forEach((d, di) => d.classList.toggle('bg-white', di === idx));
            });
        }
    </script>
</body>
</html>