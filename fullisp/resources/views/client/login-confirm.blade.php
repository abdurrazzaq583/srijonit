<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>আপনার তথ্য</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans Bengali', 'Hind Siliguri', sans-serif; background: #f3f4f6; color: #111827; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .w-full { width: 100%; }
        .max-w-md { max-width: 480px; margin: 0 auto; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .space-y-4 > * + * { margin-top: 16px; }
        .space-y-3 > * + * { margin-top: 12px; }
        .space-y-2 > * + * { margin-top: 8px; }
        .mb-1 { margin-bottom: 4px; } .mb-2 { margin-bottom: 8px; }
        .mt-1 { margin-top: 4px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-xs { font-size: 12px; } .text-sm { font-size: 14px; } .text-lg { font-size: 18px; } .text-xl { font-size: 20px; }
        .font-bold { font-weight: 700; } .font-semibold { font-weight: 600; }
        .text-gray-400 { color: #9ca3af; } .text-gray-500 { color: #6b7280; } .text-gray-600 { color: #4b5563; }
        .text-white { color: #fff; }
        .opacity-90 { opacity: .9; }
        .rounded-2xl { border-radius: 18px; }
        .p-4 { padding: 16px; } .p-5 { padding: 20px; } .p-3 { padding: 12px; }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -4px rgba(0,0,0,.1); }
        .bg-blue-600 { background: #2563eb; } .bg-green-600 { background: #16a34a; } .bg-white { background: #fff; } .bg-gray-100 { background: #f3f4f6; }
        .bg-yellow-50 { background: #fef9c3; } .bg-amber-50 { background: #fffbeb; }
        .bg-red-50 { background: #fef2f2; } .bg-emerald-100 { background: #d1fae5; }
        .bg-red-100 { background: #fee2e2; } .bg-amber-100 { background: #fef3c7; } .bg-gray-100 { background: #f3f4f6; }
        .border { border: 1px solid #fbbf24; }
        .border-red-300 { border-color: #fca5a5; } .border-amber-300 { border-color: #fcd34d; }
        .border-emerald-300 { border-color: #6ee7b7; } .border-gray-300 { border-color: #d1d5db; }
        .text-red-700 { color: #b91c1c; } .text-amber-700 { color: #b45309; } .text-amber-800 { color: #92400e; }
        .text-emerald-700 { color: #047857; } .text-emerald-800 { color: #065f46; }
        .text-blue-700 { color: #1d4ed8; } .text-blue-600 { color: #2563eb; }
        .text-red-600 { color: #dc2626; } .text-green-600 { color: #16a34a; }
        .border-t { border-top: 1px solid #e5e7eb; }
        .pt-3 { padding-top: 12px; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .block { display: block; }
        .rounded-full { border-radius: 9999px; }
        .rounded-xl { border-radius: 12px; }
        .outline-none:focus, input:focus, select:focus { outline: none; }
        .w-full { width: 100%; }
        .btn { display: block; width: 100%; text-align: center; border: 0; border-radius: 18px; font-weight: 700; font-size: 18px; color: #fff; cursor: pointer; }
        .btn:active { transform: scale(.98); }
        .py-4 { padding-top: 16px; padding-bottom: 16px; }
        .py-3 { padding-top: 12px; padding-bottom: 12px; }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0,0,0,.1); }

        input, select {
            width: 100%; padding: 12px; border-radius: 12px; background: #f3f4f6;
            border: 1px solid #d1d5db; font-size: 16px; color: #111827;
        }
        label { display: block; font-size: 14px; color: #6b7280; margin-bottom: 4px; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md mx-auto space-y-4">

        <!-- Header -->
        <div class="bg-blue-600 p-4 rounded-2xl text-center text-white shadow-lg">
            <h1 class="text-xl font-bold">আপনার অ্যাকাউন্ট তথ্য</h1>
        </div>

        @if($client)
            @php
                $packageName = $client->sellingPackage?->name ?? $client->package?->name ?? '—';
                $bill = (float) ($client->sellingPackage?->price ?? $client->package?->price ?? 0);
                $balance = (float) ($client->balance ?? 0);
                $due = max(0, $bill - $balance);
                if ($client->registered_by === 'admin') {
                    $hasValidPurchase = \App\Models\Transaction::where('client_id', $client->id)
                        ->where('status', 'completed')
                        ->where('type', 'package_purchase')
                        ->where(function ($q) use ($client) {
                            $q->where('selling_package_id', $client->selling_package_id)
                              ->orWhere('package_id', $client->package_id);
                        })
                        ->exists();
                    $isPaid = $hasValidPurchase || ($bill > 0 && $balance >= $bill) || ($bill == 0 && $client->status === 'active');
                } else {
                    $isPaid = true;
                }
                $isEnabled = (bool) $client->is_active && $client->status === 'active';
                $isExpired = $client->isExpired();
                $displayStatus = $isExpired ? 'expired' : $client->status;
                $statusMap = [
                    'active' => ['label' => 'সক্রিয় (Active)', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-300'],
                    'inactive' => ['label' => 'নিষ্ক্রিয় (Inactive)', 'class' => 'bg-gray-100 text-gray-600 border-gray-300'],
                    'expired' => ['label' => 'মেয়াদ শেষ (Expired)', 'class' => 'bg-amber-100 text-amber-700 border-amber-300'],
                    'disabled' => ['label' => 'নিষ্ক্রিয়/বন্ধ (Disabled)', 'class' => 'bg-red-100 text-red-700 border-red-300'],
                ];
                $statusBadge = $statusMap[$displayStatus] ?? $statusMap['inactive'];
                $valid = $isEnabled && ! $isExpired && $isPaid;
                $leftDays = $client->expire_at ? ceil(now()->diffInDays($client->expire_at, false)) : null;
            @endphp

            <!-- Details Card -->
            <div class="bg-white p-5 rounded-2xl shadow-lg space-y-3">

                <!-- Account Status -->
                <div class="flex items-center justify-between">
                    <span class="text-gray-500">অ্যাকাউন্ট স্ট্যাটাস</span>
                    <span class="px-3 py-1 rounded-full border text-sm font-bold {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">মোবাইল / ইউজারনেম</span>
                    <span class="font-bold">{{ $client->username }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">লগইন পাসওয়ার্ড</span>
                    <span class="font-bold">{{ $client->username }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">প্যাকেজ</span>
                    <span class="font-bold text-right">{{ $packageName }}</span>
                </div>

                <!-- Billing -->
                <div class="border-t pt-3 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-500">বিল (Bill)</span>
                        <span class="font-bold">৳{{ number_format($bill, 0) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">ব্যালেন্স (Bal)</span>
                        <span class="font-bold">৳{{ number_format($balance, 0) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">বকেয়া (Due)</span>
                        <span class="font-bold {{ $due > 0 ? 'text-red-600' : 'text-green-600' }}">৳{{ number_format($due, 0) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">পেমেন্ট স্ট্যাটাস</span>
                        <span class="px-2 py-0.5 rounded-full border text-xs font-bold {{ $isPaid ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-red-100 text-red-700 border-red-300' }}">
                            {{ $isPaid ? 'পেইড (Paid)' : 'আনপেইড (UNPAID)' }}
                        </span>
                    </div>
                </div>

                <!-- Expiry -->
                <div class="border-t pt-3 space-y-2">
                    @if($isExpired)
                        <div class="flex justify-between">
                            <span class="text-gray-500">মেয়াদ শেষ</span>
                            <span class="font-bold text-red-600">{{ $client->expire_at?->format('d-m-Y h:i A') ?? '—' }}</span>
                        </div>
                    @elseif($client->expire_at)
                        <div class="flex justify-between">
                            <span class="text-gray-500">মেয়াদ শেষ</span>
                            <span class="font-bold">{{ $client->expire_at->format('d-m-Y h:i A') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">বাকি দিন</span>
                            <span class="font-bold {{ $leftDays > 0 ? 'text-green-600' : 'text-red-600' }}">
                                @if($leftDays > 0) {{ $leftDays }} দিন @else ০ দিন @endif
                            </span>
                        </div>
                    @else
                        <div class="flex justify-between">
                            <span class="text-gray-500">মেয়াদ</span>
                            <span class="font-bold text-gray-600">কোনো মেয়াদ নেই (No Expiry)</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action -->
            @if($valid)
                <form action="{{ route('user-login.confirm') }}" method="POST">
                    @csrf
                    <input type="hidden" name="username" value="{{ $client->username }}">
                    <button type="submit" class="btn py-4 bg-green-600 box-shadow-lg">লগইন করুন ▶</button>
                </form>

                <!-- Renew -->
                <a href="{{ route('user-login.buy', $client->username) }}"
                   class="btn py-3 bg-blue-600 shadow-lg">
                    🔄 প্যাকেজ রিনিউ / নতুন প্যাকেজ কিনুন
                </a>
            @else
                <div class="bg-red-50 border border-red-300 text-red-700 p-4 rounded-2xl text-center">
                    <p class="font-bold">লগইন করা যাবে না</p>
                    <p class="text-sm mt-1">
                        @if(! $isPaid) আপনার বকেয়া পেমেন্ট আছে (৳{{ number_format($due, 0) }}). দয়া করে বিল পরিশোধ করুন। 
                        @elseif($isExpired) আপনার প্যাকেজের মেয়াদ শেষ হয়েছে। নতুন রিচার্জ করুন।
                        @elseif(! $isEnabled) আপনার অ্যাকাউন্ট নিষ্ক্রিয়/বন্ধ আছে। 
                        @endif
                        সমস্যায় সাপোর্টে যোগাযোগ করুন।
                    </p>
                </div>

                <!-- Payment / Buy options -->
                <div class="space-y-3">
                    @if(($type ?? '') === 'voucher' && $isExpired)
                        <div class="bg-amber-50 border border-amber-300 p-4 rounded-2xl text-center">
                            <p class="font-semibold text-amber-800">ভাউচারের মেয়াদ শেষ হয়েছে</p>
                            <p class="text-sm text-amber-700 mt-1">নতুন প্যাকেজ কিনে আবার ইন্টারনেট চালু করুন।</p>
                        </div>
                    @endif

                    @if(! $isPaid && $due > 0)
                        <form action="{{ route('user-login.pay') }}" method="POST" class="bg-white p-5 rounded-2xl shadow-lg space-y-3">
                            @csrf
                            <input type="hidden" name="username" value="{{ $client->username }}">
                            <h3 class="font-bold text-center">💳 বিল পরিশোধ করুন</h3>
                            <div>
                                <label>অর্থের পরিমাণ (৳)</label>
                                <input type="number" name="amount" value="{{ $due }}" min="1" step="0.01" required>
                            </div>
                            <div>
                                <label>পেমেন্ট মাধ্যম</label>
                                <select name="method" required>
                                    @if(isset($gateways) && count($gateways) > 0)
                                        @foreach($gateways as $g)
                                            <option value="{{ $g }}">{{ strtoupper($g) }}</option>
                                        @endforeach
                                    @else
                                        <option value="manual">ম্যানুয়াল / নগদ</option>
                                    @endif
                                </select>
                            </div>
                            <button type="submit" class="btn py-3 bg-blue-600">পেমেন্ট করুন</button>
                        </form>
                    @endif

                    <a href="{{ route('user-login.buy', $client->username) }}"
                       class="btn py-4 bg-blue-600 shadow-lg">
                        🛒 নতুন প্যাকেজ কিনুন
                    </a>
                </div>
            @endif
        @endif

        @if(isset($voucher))
            <div class="bg-white p-5 rounded-2xl shadow-lg space-y-2">
                <h3 class="font-bold text-center mb-2">ভাউচার তথ্য</h3>
                <div class="flex justify-between">
                    <span class="text-gray-500">ভাউচার</span>
                    <span class="font-bold">{{ $voucher->voucher_code }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">ভাউচার স্ট্যাটাস</span>
                    <span class="font-bold {{ $voucher->isUsed() ? 'text-red-600' : 'text-green-600' }}">
                        {{ $voucher->isUsed() ? 'ব্যবহৃত' : 'অব্যবহৃত' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">ভাউচার মেয়াদ</span>
                    <span class="font-bold">{{ $voucher->expires_at ? $voucher->expires_at->format('d-m-Y') : '—' }}</span>
                </div>
            </div>
        @endif

        <!-- Support -->
        <div class="bg-yellow-50 border border-yellow-300 p-4 rounded-2xl text-center text-sm">
            <p class="font-semibold">🔧 কোনো সমস্যায় যোগাযোগ করুন</p>
            <p class="text-blue-700 font-bold text-lg mt-1">{{ $supportNumber }}</p>
        </div>

        <a href="{{ route('user-login.show') }}" class="block text-center text-blue-600 text-sm">◀ ফিরে যান</a>
    </div>

</body>
</html>