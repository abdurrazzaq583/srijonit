<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Device Change</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            padding: 16px;
            background: linear-gradient(135deg, #0f172a 0%, #431407 50%, #0f172a 100%);
            color: #fff;
            -webkit-font-smoothing: antialiased;
        }
        .bg-orb { position: absolute; width: 384px; height: 384px; border-radius: 50%; filter: blur(96px); opacity: 0.1; pointer-events: none; overflow: hidden; }
        .bg-orb-amber { background: #f59e0b; top: -192px; left: -192px; }
        .bg-orb-orange { background: #f97316; bottom: -192px; right: -192px; }
        .container { position: relative; max-width: 480px; margin: 0 auto; padding: 32px 0; }
        .header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .header-icon {
            width: 48px; height: 48px; border-radius: 16px; flex-shrink: 0;
            background: linear-gradient(135deg, #f59e0b, #f97316);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3);
        }
        .header-icon svg { width: 24px; height: 24px; color: #fff; }
        .header h1 { font-size: 20px; font-weight: 700; line-height: 1.3; }
        .header p { font-size: 12px; color: #9ca3af; }
        .alert { padding: 16px; border-radius: 12px; font-size: 14px; text-align: center; margin-bottom: 16px; }
        .alert-error { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); color: #f87171; }
        .alert-success { background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); color: #34d399; }
        .steps { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .step { display: flex; align-items: center; gap: 8px; }
        .step-circle {
            width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center;
            justify-content: center; font-size: 10px; font-weight: 700; flex-shrink: 0;
        }
        .step-done .step-circle { background: linear-gradient(135deg, #f59e0b, #f97316); color: #fff; }
        .step-pending .step-circle { background: rgba(255,255,255,0.1); color: #6b7280; }
        .step-label { font-size: 12px; }
        .step-done .step-label { color: #e5e7eb; }
        .step-pending .step-label { color: #4b5563; }
        .step-line { width: 32px; height: 1px; flex-shrink: 0; }
        .step-line-done { background: rgba(245,158,11,0.6); }
        .step-line-pending { background: rgba(255,255,255,0.1); }
        .card {
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px; padding: 24px;
        }
        .card h2 { font-size: 18px; font-weight: 600; margin-bottom: 4px; }
        .card-desc { font-size: 14px; color: #9ca3af; margin-bottom: 20px; }
        .label { display: block; font-size: 12px; color: #9ca3af; margin-bottom: 6px; }
        .input {
            width: 100%; padding: 12px 16px; border-radius: 12px; font-size: 14px; color: #fff;
            background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
            outline: none; transition: all 0.2s ease; -webkit-appearance: none;
        }
        .input::placeholder { color: #6b7280; }
        .input:focus { background: rgba(255,255,255,0.1); border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,0.15); }
        .input-code { text-align: center; letter-spacing: 0.2em; }
        .btn {
            width: 100%; padding: 12px; border-radius: 12px; font-size: 14px; font-weight: 600;
            color: #fff; border: none; cursor: pointer; transition: all 0.3s ease;
            background: linear-gradient(135deg, #f59e0b, #f97316);
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 8px 25px -5px #f59e0b; }
        .btn:active { transform: translateY(0); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-secondary {
            width: 100%; padding: 12px; border-radius: 12px; font-size: 14px; font-weight: 600;
            color: #9ca3af; background: transparent; border: 1px solid rgba(255,255,255,0.1);
            cursor: pointer; transition: all 0.2s ease; text-decoration: none; text-align: center; display: block;
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.05); }
        .demo-alert {
            margin-bottom: 16px; padding: 12px; border-radius: 12px; font-size: 14px; text-align: center;
            background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.3); color: #fbbf24;
        }
        .demo-alert span { font-weight: 700; letter-spacing: 0.15em; }
        .link-row { display: flex; align-items: center; justify-content: space-between; margin-top: 16px; font-size: 12px; }
        .link-row a { text-decoration: none; transition: color 0.2s; }
        .link-gray { color: #6b7280; }
        .link-gray:hover { color: #d1d5db; }
        .link-amber { color: #fbbf24; }
        .link-amber:hover { color: #fcd34d; }
        .link-btn { background: none; border: none; cursor: pointer; padding: 0; font-size: 12px; font-family: inherit; transition: color 0.2s; }
        .link-btn-gray { color: #6b7280; }
        .link-btn-gray:hover { color: #d1d5db; }
        .link-btn-amber { color: #fbbf24; }
        .link-btn-amber:hover { color: #fcd34d; }
        .mac-info {
            margin-bottom: 16px; padding: 12px; border-radius: 12px; font-size: 14px;
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
        }
        .mac-info-label { color: #9ca3af; font-size: 12px; margin-bottom: 2px; }
        .mac-info-value { color: #fff; font-weight: 600; letter-spacing: 0.05em; }
        .mac-info-ip { color: #6b7280; font-size: 12px; margin-top: 4px; }
        .accounts { display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px; }
        .acct-card {
            display: block; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05); padding: 16px; cursor: pointer;
            transition: all 0.2s ease; position: relative;
        }
        .acct-card:has(input:checked) {
            border-color: #f59e0b; background: rgba(245,158,11,0.12);
            box-shadow: 0 0 0 1px #f59e0b, 0 10px 30px -10px rgba(245,158,11,0.5);
        }
        .acct-card-inner { display: flex; align-items: center; justify-content: space-between; }
        .acct-name { color: #fff; font-weight: 600; font-size: 14px; }
        .acct-user { color: #9ca3af; font-size: 12px; margin-top: 2px; }
        .acct-user span { color: #6b7280; margin-left: 4px; }
        .badge-active {
            font-size: 10px; font-weight: 700; padding: 4px 8px; border-radius: 8px;
            background: rgba(16,185,129,0.15); color: #34d399;
            border: 1px solid rgba(16,185,129,0.3); flex-shrink: 0;
        }
        .empty-msg { text-align: center; font-size: 14px; color: #6b7280; padding: 12px 0; }
        .hidden-radio { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    </style>
</head>
<body>
    <div class="bg-orb bg-orb-amber"></div>
    <div class="bg-orb bg-orb-orange"></div>

    <div class="container">
        <div class="header">
            <div class="header-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 0 0-5.78 1.128 2.25 2.25 0 0 1-2.4 2.245 4.5 4.5 0 0 0 8.4-2.245c0-.399-.078-.78-.22-1.128Zm0 0a15.998 15.998 0 0 0 3.388-1.62m-5.043-.025a15.994 15.994 0 0 1 1.622-3.395m3.42 3.42a15.995 15.995 0 0 0 4.764-4.648l3.876-5.814a1.151 1.151 0 0 0-1.597-1.597L14.146 6.32a15.996 15.996 0 0 0-4.649 4.763m3.42 3.42a6.776 6.776 0 0 0-3.42-3.42" />
                </svg>
            </div>
            <div>
                <h1>Device Change</h1>
                <p>Switch your internet to a new phone or laptop</p>
            </div>
        </div>

        @if($disabled)
            <div class="alert alert-error">Device change is currently disabled. Please contact support.</div>
        @else
            <div class="steps">
                @foreach(['Phone', $requiresOtp ? 'Verify' : 'Ready', 'Confirm'] as $i => $label)
                    @php $done = ($i === 0) || ($step === 'confirm' && $i < 2) || ($step === 'otp' && $i < 1); @endphp
                    <div class="step {{ $done ? 'step-done' : 'step-pending' }}">
                        <div class="step-circle">{{ $i + 1 }}</div>
                        <span class="step-label">{{ $label }}</span>
                    </div>
                    @if($i < 2)
                        <div class="step-line {{ $done ? 'step-line-done' : 'step-line-pending' }}"></div>
                    @endif
                @endforeach
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error') || $errors->any())
                <div class="alert alert-error">{{ session('error') ?? $errors->first() }}</div>
            @endif

            @if($step === 'phone')
                <div class="card">
                    <h2>Enter your phone number</h2>
                    <p class="card-desc">The number you registered your internet account with. We will verify it and unlock your new device.</p>

                    <form method="POST" action="{{ route('mac-unlock.phone') }}">
                        @csrf
                        <label class="label">Phone number</label>
                        <input type="text" name="phone" inputmode="numeric" placeholder="01XXXXXXXXX" class="input" required>
                        <button type="submit" class="btn" style="margin-top: 16px;">Continue</button>
                    </form>
                </div>
            @endif

            @if($step === 'otp')
                <div class="card">
                    <h2>Verify your phone</h2>
                    <p class="card-desc">We sent a 6-digit code to <span style="color: #fbbf24; font-weight: 600;">{{ $phone }}</span>.</p>

                    @if($demoMode)
                        <div class="demo-alert">Demo OTP: <span>{{ session('mac_unlock_demo_otp') }}</span></div>
                    @endif

                    <form method="POST" action="{{ route('mac-unlock.otp') }}">
                        @csrf
                        <input type="text" name="code" inputmode="numeric" maxlength="6" placeholder="6-digit code" class="input input-code" required>
                        <button type="submit" class="btn" style="margin-top: 16px;">Verify</button>
                    </form>

                    <div class="link-row">
                        <form method="POST" action="{{ route('mac-unlock.reset') }}">
                            @csrf
                            <button type="submit" class="link-btn link-btn-gray">Change number</button>
                        </form>
                        <form method="POST" action="{{ route('mac-unlock.phone') }}">
                            @csrf
                            <input type="hidden" name="phone" value="{{ $phone }}">
                            <button type="submit" class="link-btn link-btn-amber">Resend code</button>
                        </form>
                    </div>
                </div>
            @endif

            @if($step === 'confirm')
                <div class="card">
                    <h2>Confirm account unlock</h2>

                    @if($detectedMac)
                        <div class="mac-info">
                            <div class="mac-info-label">Current device detected</div>
                            <div class="mac-info-value">{{ $detectedMac }}</div>
                            @if($detectedIp)
                                <div class="mac-info-ip">IP: {{ $detectedIp }}</div>
                            @endif
                        </div>
                    @endif

                    <p class="card-desc">All previous device sessions, cookies, hosts, MAC/IP locks and IP bindings will be cleared for every account under this phone number. Your user accounts will remain active.</p>

                    <form method="POST" action="{{ route('mac-unlock.confirm') }}">
                        @csrf
                        <div class="accounts">
                            @forelse($clients as $client)
                                <div class="acct-card">
                                    <div class="acct-card-inner">
                                        <div>
                                            <div class="acct-name">{{ $client->full_name ?: $client->username }}</div>
                                            <div class="acct-user">
                                                {{ $client->username }}
                                                @if($client->mac_address)
                                                    <span>old MAC: {{ $client->mac_address }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="badge-active">ACTIVE</span>
                                    </div>
                                </div>
                            @empty
                                <div class="empty-msg">No active accounts found for this phone.</div>
                            @endforelse
                        </div>

                        <button type="submit" class="btn" {{ $clients->isEmpty() ? 'disabled' : '' }}>Clear Old Device Access</button>
                    </form>

                    <div class="link-row">
                        <form method="POST" action="{{ route('mac-unlock.reset') }}">
                            @csrf
                            <button type="submit" class="link-btn link-btn-gray">Change number</button>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    </div>
</body>
</html>
