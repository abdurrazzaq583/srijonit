<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>WiFi Voucher Login</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            padding: 16px;
            background: linear-gradient(135deg, #0f172a 0%, #064e3b 50%, #0f172a 100%);
            color: #fff;
            -webkit-font-smoothing: antialiased;
        }
        .bg-orb { position: absolute; width: 384px; height: 384px; border-radius: 50%; filter: blur(96px); opacity: 0.1; pointer-events: none; }
        .bg-orb-emerald { background: #10b981; top: -192px; left: -192px; }
        .bg-orb-teal { background: #14b8a6; bottom: -192px; right: -192px; }
        .container { position: relative; max-width: 480px; margin: 0 auto; padding: 40px 0; }
        .header { text-align: center; margin-bottom: 24px; }
        .header-icon {
            width: 64px; height: 64px; border-radius: 20px; margin: 0 auto 16px;
            background: linear-gradient(135deg, #10b981, #14b8a6);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 12px 30px -8px rgba(16,185,129,0.5);
        }
        .header-icon svg { width: 30px; height: 30px; color: #fff; }
        .header h1 { font-size: 22px; font-weight: 700; }
        .header p { font-size: 13px; color: #9ca3af; margin-top: 4px; }
        .alert { padding: 14px; border-radius: 12px; font-size: 14px; text-align: center; margin-bottom: 16px; }
        .alert-error { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); color: #f87171; }
        .card {
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px; padding: 24px;
        }
        .label { display: block; font-size: 12px; color: #9ca3af; margin-bottom: 6px; }
        .input {
            width: 100%; padding: 13px 16px; border-radius: 12px; font-size: 14px; color: #fff;
            background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
            outline: none; transition: all 0.2s ease; -webkit-appearance: none;
        }
        .input::placeholder { color: #6b7280; }
        .input:focus { background: rgba(255,255,255,0.1); border-color: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.15); }
        .input-code { text-align: center; letter-spacing: 0.15em; text-transform: uppercase; }
        .field-group { margin-bottom: 16px; }
        .btn {
            width: 100%; padding: 14px; border-radius: 14px; font-size: 15px; font-weight: 600;
            color: #fff; border: none; cursor: pointer; transition: all 0.3s ease;
            background: linear-gradient(135deg, #10b981, #14b8a6);
            box-shadow: 0 8px 25px -8px rgba(16,185,129,0.5);
        }
        .btn:hover { transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .hint { text-align: center; font-size: 11px; color: #6b7280; margin-top: 16px; }
        @media (max-width: 480px) {
            .container { padding: 24px 0; }
        }
    </style>
</head>
<body>
    <div class="bg-orb bg-orb-emerald"></div>
    <div class="bg-orb bg-orb-teal"></div>

    <div class="container">
        <div class="header">
            <div class="header-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h5.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205 3 1m1.5.5-1.5-.5M6.75 7.364V3h-3v18m3-13.636 10.5-3.819"/></svg>
            </div>
            <h1>WiFi Voucher Login</h1>
            <p>Enter your mobile number and voucher code to connect</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if (isset($error))
            <div class="alert alert-error">{{ $error }}</div>
        @endif

        <div class="card">
            <form method="POST" action="{{ route('voucher-login.redeem') }}">
                @csrf
                <div class="field-group">
                    <label class="label">Mobile Number</label>
                    <input
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        maxlength="11"
                        inputmode="numeric"
                        pattern="01[3-9][0-9]{8}"
                        class="input"
                        placeholder="01XXXXXXXXX"
                    >
                </div>
                <div class="field-group">
                    <label class="label">Voucher Code</label>
                    <input
                        type="text"
                        name="voucher_code"
                        value="{{ old('voucher_code') }}"
                        required
                        maxlength="20"
                        class="input input-code"
                        placeholder="XXXX-XXXX-XXXX"
                    >
                </div>
                <button type="submit" class="btn">Connect to Internet</button>
            </form>
        </div>

        <p class="hint">Your username and password will be your mobile number.</p>
    </div>
</body>
</html>
