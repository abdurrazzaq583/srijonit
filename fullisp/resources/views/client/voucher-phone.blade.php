<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ভাউচার ব্যবহার</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans Bengali', 'Hind Siliguri', sans-serif; background: #111827; color: #fff; min-height: 100vh; padding: 16px; }
        .max-w-md { max-width: 480px; margin: 0 auto; }
        .bg-gray-800 { background: #1f2937; }
        .border-gray-700 { border: 1px solid #374151; }
        .p-6 { padding: 24px; }
        .rounded-2xl { border-radius: 18px; }
        .mb-2 { margin-bottom: 8px; } .mb-6 { margin-bottom: 24px; } .mt-4 { margin-top: 16px; }
        .text-xl { font-size: 20px; }
        .font-bold { font-weight: 700; }
        .text-center { text-align: center; }
        .text-sm { font-size: 14px; }
        .text-xs { font-size: 12px; }
        .text-gray-400 { color: #9ca3af; } .text-gray-500 { color: #6b7280; }
        label { display: block; font-size: 14px; margin-bottom: 4px; color: #9ca3af; }
        input {
            width: 100%; padding: 12px; border-radius: 12px; background: #111827;
            border: 1px solid #4b5563; color: #fff; font-size: 16px;
        }
        input:focus { outline: none; border-color: #10b981; }
        .space-y-4 > * + * { margin-top: 16px; }
        .btn { display: block; width: 100%; text-align: center; border: 0; border-radius: 12px; font-weight: 700; font-size: 18px; color: #fff; background: #16a34a; padding: 16px; cursor: pointer; }
        .btn:active { transform: scale(.97); }
    </style>
</head>
<body class="bg-gray-900 text-white p-4">
    <div class="max-w-md mx-auto bg-gray-800 p-6 rounded-2xl border border-gray-700">
        <h2 class="text-xl font-bold mb-2 text-center">ভাউচার ব্যবহার</h2>
        <p class="text-sm text-center text-gray-400 mb-6">ভাউচারটি সক্রিয় করতে আপনার মোবাইল নম্বর দিন</p>

        <form action="{{ route('user-login.voucher-phone') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="voucher_code" value="{{ $voucher->voucher_code }}">
            <div>
                <label>মোবাইল নম্বর</label>
                <input type="text" name="phone" placeholder="01XXXXXXXXX" required>
            </div>
            <button type="submit" class="btn">সক্রিয় করুন</button>
        </form>

        <p class="text-xs text-center text-gray-500 mt-4">সাপোর্ট: {{ $supportNumber }}</p>
    </div>
</body>
</html>
