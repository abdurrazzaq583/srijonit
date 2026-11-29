<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>প্যাকেজ কিনুন</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans Bengali', 'Hind Siliguri', sans-serif; background: #f3f4f6; color: #111827; min-height: 100vh; padding: 16px; }
        .w-full { width: 100%; }
        .max-w-md { max-width: 480px; margin: 0 auto; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .space-y-4 > * + * { margin-top: 16px; }
        .space-y-3 > * + * { margin-top: 12px; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-xs { font-size: 12px; } .text-sm { font-size: 14px; } .text-lg { font-size: 18px; } .text-xl { font-size: 20px; }
        .font-bold { font-weight: 700; } .font-extrabold { font-weight: 800; } .font-semibold { font-weight: 600; }
        .opacity-90 { opacity: .9; }
        .rounded-2xl { border-radius: 18px; } .rounded-xl { border-radius: 12px; }
        .p-4 { padding: 16px; } .p-5 { padding: 20px; } .px-4 { padding-left: 16px; padding-right: 16px; } .pb-4 { padding-bottom: 16px; }
        .mb-1 { margin-bottom: 4px; } .mt-1 { margin-top: 4px; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .inline-flex { display: inline-flex; }
        .gap-2 { gap: 8px; }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0,0,0,.1); }
        .bg-white { background: #fff; }
        .bg-gray-100 { background: #f3f4f6; }
        .bg-blue-600 { background: #2563eb; }
        .bg-emerald-100 { background: #d1fae5; }
        .bg-red-100 { background: #fee2e2; }
        .border-emerald-300 { border-color: #6ee7b7; }
        .border-red-300 { border-color: #fca5a5; }
        .text-emerald-800 { color: #065f46; }
        .text-red-700 { color: #b91c1c; }
        .text-gray-400 { color: #9ca3af; } .text-gray-500 { color: #6b7280; } .text-gray-600 { color: #4b5563; }
        .text-blue-600 { color: #2563eb; }
        .border { border: 1px solid #e5e7eb; }
        .border-gray-300 { border-color: #d1d5db; }
        .overflow-hidden { overflow: hidden; }
        .cursor-pointer { cursor: pointer; }
        .outline-none:focus, input:focus, select:focus { outline: none; }
        .text-sm { font-size: 14px; }
        label { display: block; font-size: 14px; color: #6b7280; margin-bottom: 4px; }
        input, select {
            width: 100%; padding: 12px; border-radius: 12px; background: #f3f4f6;
            border: 1px solid #d1d5db; font-size: 16px;
        }

        .btn { display: block; width: 100%; text-align: center; border: 0; border-radius: 18px; font-weight: 700; font-size: 18px; color: #fff; cursor: pointer; }
        .btn:active { transform: scale(.98); }
        .py-4 { padding-top: 16px; padding-bottom: 16px; }
        .py-3 { padding-top: 12px; padding-bottom: 12px; }
        .package-card.selected { box-shadow: 0 0 0 4px #3b82f6, 0 10px 15px -3px rgba(0,0,0,.1); }
        .radio-row { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .radio-row input { width: 18px; height: 18px; flex-shrink: 0; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen p-4">

    <div class="w-full max-w-md mx-auto space-y-4">

        <!-- Header -->
        <div class="bg-blue-600 p-4 rounded-2xl text-center text-white shadow-lg">
            <h1 class="text-xl font-bold">নতুন প্যাকেজ কিনুন</h1>
            <p class="text-sm mt-1 opacity-90">{{ $client->username }}</p>
        </div>

        @if (session('success'))
            <div class="bg-emerald-100 border border-emerald-300 text-emerald-800 p-4 rounded-xl text-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 border border-red-300 text-red-700 p-4 rounded-xl text-sm">{{ session('error') }}</div>
        @endif

        <!-- Package List -->
        <div class="space-y-3">
            @forelse ($packages as $package)
                @php
                    $selected = $package->price == $client->balance ? 'selected' : '';
                @endphp
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden package-card {{ $selected }}">
                    <div class="p-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-bold text-lg">{{ $package->name }}</h3>
                            <span class="text-xl font-extrabold text-blue-600">৳{{ number_format($package->price, 0) }}</span>
                        </div>
                        <p class="text-sm text-gray-500 mt-1">
                            @if($package->duration_value)
                                মেয়াদ: {{ $package->duration_value >= 1440 ? intdiv($package->duration_value, 1440).' দিন' : ($package->duration_value >= 60 ? intdiv($package->duration_value, 60).' ঘণ্টা' : $package->duration_value.' মিনিট') }}
                            @else
                                মেয়াদ: আনলিমিটেড
                            @endif
                        </p>
                        @if($package->description)
                            <p class="text-xs text-gray-400 mt-1">{{ $package->description }}</p>
                        @endif
                    </div>
                    <div class="px-4 pb-4">
                        <label class="radio-row">
                            <input type="radio" name="selected_package" value="{{ $package->id }}" class="package-radio">
                            <span class="text-sm font-semibold">এই প্যাকেজটি বাছাই করুন</span>
                        </label>
                    </div>
                </div>
            @empty
                <div class="bg-white p-6 rounded-2xl shadow text-center text-gray-500">
                    এখনো কোনো প্যাকেজ নেই। সাপোর্টে যোগাযোগ করুন।
                </div>
            @endforelse
        </div>

        <!-- Payment Form -->
        <form action="{{ route('user-login.pay') }}" method="POST" class="bg-white p-5 rounded-2xl shadow-lg space-y-4">
            @csrf
            <input type="hidden" name="username" value="{{ $client->username }}">
            <input type="hidden" name="selling_package_id" id="selling_package_id" value="{{ old('selling_package_id') }}">

            <div>
                <label>প্যাকেজ</label>
                <input type="text" id="package_display" readonly placeholder="আগে একটি প্যাকেজ বাছাই করুন"
                       class="text-gray-600">
            </div>

            <div>
                <label>পেমেন্ট মাধ্যম</label>
                <select name="method" required>
                    @foreach($gateways as $g)
                        <option value="{{ $g }}">{{ strtoupper($g) }}</option>
                    @endforeach
                    @if($client->balance > 0)
                        <option value="balance">ব্যালেন্স থেকে (৳{{ number_format($client->balance, 0) }})</option>
                    @endif
                </select>
                @if($demoMode)
                    <p class="text-xs text-amber-600 mt-1">ডেমো মোড: পেমেন্ট গেটওয়ে কনফিগার না থাকলে সরাসরি সফল দেখানো হবে।</p>
                @endif
            </div>

            <div>
                <label>মোবাইল নম্বর (বিকাশ/রকেট)</label>
                <input type="text" name="phone" placeholder="01XXXXXXXXX" value="{{ $client->phone }}">
            </div>

            <button type="submit" class="btn py-4 bg-blue-600 shadow-lg">
                পেমেন্ট করুন
            </button>
        </form>
        <a href="{{ route('user-login.details', $client->username) }}" class="block text-center text-blue-600 text-sm">◀ ফিরে যান</a>
    </div>

    <script>
        document.querySelectorAll('.package-radio').forEach(radio => {
            radio.addEventListener('change', function () {
                document.getElementById('selling_package_id').value = this.value;
                const name = this.closest('.package-card').querySelector('h3').textContent;
                const price = this.closest('.package-card').querySelector('.text-blue-600').textContent;
                document.getElementById('package_display').value = name + ' — ' + price;
                document.querySelectorAll('.package-card').forEach(c => c.classList.remove('selected'));
                this.closest('.package-card').classList.add('selected');
            });
        });
    </script>
</body>
</html>