<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>{{ $landing->page_name }}</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%);color:#fff;padding:16px;-webkit-font-smoothing:antialiased}
        .bg-blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.08;pointer-events:none}
        .container{position:relative;max-width:480px;margin:0 auto;padding:24px 0}

        .header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;gap:8px}
        .header-left{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
        .header-logo{width:48px;height:48px;border-radius:16px;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(99,102,241,.3);flex-shrink:0;overflow:hidden}
        .header-logo img{width:100%;height:100%;object-fit:cover}
        .header-logo svg{width:24px;height:24px;color:#fff}
        .header-title{font-size:18px;font-weight:700;color:#fff;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .header-sub{font-size:11px;color:#9ca3af}
        .call-btn{display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:12px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.08);color:#d1d5db;font-size:13px;text-decoration:none;flex-shrink:0}
        .call-btn svg{width:16px;height:16px;color:#818cf8}

        .glass{background:rgba(255,255,255,.06);-webkit-backdrop-filter:blur(20px);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:24px;margin-bottom:20px}

        .flash-success{margin-bottom:16px;padding:12px;border-radius:12px;background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#4ade80;font-size:13px;text-align:center}
        .flash-error{margin-bottom:16px;padding:12px;border-radius:12px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#f87171;font-size:13px;text-align:center}

        .card-title{font-size:20px;font-weight:700;color:#fff;text-align:center;margin-bottom:6px}
        .card-sub{font-size:13px;color:#9ca3af;text-align:center;margin-bottom:24px}

        label.label{display:block;font-size:11px;font-weight:500;color:#9ca3af;margin-bottom:6px;margin-left:4px}
        .input{width:100%;padding:14px 16px;border-radius:12px;font-size:16px;color:#fff;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);-webkit-appearance:none;outline:none;transition:all .2s}
        .input:focus{background:rgba(255,255,255,.1);border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15)}

        .btn{display:block;width:100%;padding:14px;border-radius:14px;font-size:14px;font-weight:600;text-align:center;text-decoration:none;border:none;cursor:pointer;transition:all .2s;-webkit-tap-highlight-color:transparent}
        .btn-gradient{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;box-shadow:0 4px 16px rgba(99,102,241,.3)}
        .btn-gradient:active{transform:scale(.98)}
        .btn-danger{background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;box-shadow:0 4px 16px rgba(239,68,68,.3);margin-top:10px}

        .pkg-card{border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:16px;cursor:pointer;transition:all .2s;background:rgba(255,255,255,.06);margin-bottom:12px}
        .pkg-card.selected{border-color:#6366f1;background:rgba(99,102,241,.12);box-shadow:0 0 0 1px #6366f1}
        .pkg-name{font-size:15px;font-weight:600;color:#fff}
        .pkg-desc{font-size:12px;color:#9ca3af;margin-top:2px}
        .pkg-price{font-size:18px;font-weight:700;color:#818cf8;margin-top:8px}

        .pay-card{border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:12px;text-align:center;cursor:pointer;background:rgba(255,255,255,.06);margin-bottom:8px}
        .pay-card.selected{border-color:#6366f1;background:rgba(99,102,241,.12)}

        .detail-row{display:flex;justify-content:space-between;padding:12px 14px;border-radius:10px;background:rgba(255,255,255,.04);margin-bottom:8px;font-size:13px}
        .detail-label{color:#9ca3af}
        .detail-value{font-weight:600;color:#fff;font-family:monospace}

        .link-btn{display:block;text-align:center;font-size:13px;color:#818cf8;margin-top:16px;background:none;border:none;cursor:pointer;text-decoration:underline}
        .footer-help{text-align:center;font-size:11px;color:#4b5563;margin-top:24px}
        .footer-help a{color:#6366f1;text-decoration:none}
    </style>
</head>
<body>
    <div class="bg-blob" style="width:380px;height:380px;background:#6366f1;top:-190px;left:-190px"></div>
    <div class="bg-blob" style="width:380px;height:380px;background:#8b5cf6;bottom:-190px;right:-190px"></div>

    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="header-logo">
                    @if($landing->logoUrl())
                        <img src="{{ $landing->logoUrl() }}" alt="{{ $landing->page_name }}">
                    @else
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h5.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205 3 1m1.5.5-1.5-.5M6.75 7.364V3h-3v18m3-13.636 10.5-3.819"/></svg>
                    @endif
                </div>
                <div>
                    <div class="header-title">{{ $landing->page_name }}</div>
                    <div class="header-sub">High Speed WiFi Internet</div>
                </div>
            </div>
            @if($landing->support_phone)
                <a href="tel:{{ $landing->support_phone }}" class="call-btn">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                    Help
                </a>
            @endif
        </div>

        @if(session('success'))
            <div class="flash-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="flash-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="flash-error">{{ $errors->first() }}</div>
        @endif

        <div class="glass">
            {{-- STATE 1: UNIFIED SEARCH --}}
            @if($state === 'search' && !session('package_buy'))
                <div class="card-title">Welcome to WiFi</div>
                <div class="card-sub">Enter your Mobile Number, Username, or Voucher Code</div>

                <form action="{{ route('landing.search', $landing->slug) }}" method="POST">
                    @csrf
                    <div style="margin-bottom:16px">
                        <label class="label">Mobile / Username / Voucher</label>
                        <input type="text" name="query" class="input" placeholder="e.g. 01700000000, usr123, VOUCH123" value="{{ $searchQuery ?? '' }}" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-gradient">Continue</button>
                </form>
            @endif

            {{-- STATE 2: ACTIVE SESSION CONFLICT (Already logged in elsewhere) --}}
            @if($state === 'active_conflict')
                <div class="card-title" style="color:#fbbf24">Active on Another Device</div>
                <div class="card-sub">This account is currently active on another device or hotspot zone.</div>

                <div class="detail-row">
                    <span class="detail-label">Username</span>
                    <span class="detail-value">{{ $conflictClient->username }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value">{{ $conflictClient->phone ?? 'N/A' }}</span>
                </div>

                <form action="{{ route('landing.kickLogin', $landing->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger">Kick Other Device & Login Here</button>
                </form>

                <form action="{{ route('landing.sendOtp', $landing->slug) }}" method="POST" style="margin-top:10px">
                    @csrf
                    <button type="submit" class="btn" style="background:rgba(255,255,255,.08)">Reset Password with OTP</button>
                </form>

                <form action="{{ route('landing.reset', $landing->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="link-btn">← Back to Search</button>
                </form>
            @endif

            {{-- STATE 3: USER FOUND (Normal Login) --}}
            @if($state === 'user_found')
                <div class="card-title">Account Found</div>
                <div class="card-sub">Enter your password or PIN to connect</div>

                <div class="detail-row">
                    <span class="detail-label">Username</span>
                    <span class="detail-value">{{ $clientData->username }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Package Expiry</span>
                    <span class="detail-value">{{ $clientData->expire_at?->format('d M Y, h:i A') ?? 'Active' }}</span>
                </div>

                <form action="{{ route('landing.loginSubmit', $landing->slug) }}" method="POST">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $clientData->id }}">
                    <div style="margin-bottom:16px">
                        <label class="label">Password / PIN</label>
                        <input type="password" name="password" class="input" placeholder="Enter password or PIN" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-gradient">Login & Connect</button>
                </form>

                <form action="{{ route('landing.sendOtp', $landing->slug) }}" method="POST" style="margin-top:12px">
                    @csrf
                    <button type="submit" class="link-btn" style="color:#fbbf24">Forgot Password? (Get OTP)</button>
                </form>

                <form action="{{ route('landing.reset', $landing->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="link-btn">← Back to Search</button>
                </form>
            @endif

            {{-- STATE 4: OTP VERIFY & SET NEW PASSWORD --}}
            @if($state === 'otp_verify')
                <div class="card-title">Security Verification</div>
                <div class="card-sub">Enter the OTP sent to your phone & set new password</div>

                <form action="{{ route('landing.verifyOtp', $landing->slug) }}" method="POST">
                    @csrf
                    <div style="margin-bottom:14px">
                        <label class="label">6-Digit OTP Code</label>
                        <input type="text" name="code" class="input" placeholder="123456" maxlength="6" required autofocus style="text-align:center;letter-spacing:.3em">
                    </div>
                    <div style="margin-bottom:16px">
                        <label class="label">New Password / PIN (4-6 digits)</label>
                        <input type="password" name="new_password" class="input" placeholder="Enter new password" required>
                    </div>
                    <button type="submit" class="btn btn-gradient">Verify & Login</button>
                </form>

                <form action="{{ route('landing.reset', $landing->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="link-btn">Cancel</button>
                </form>
            @endif

            {{-- STATE 5: PACKAGE BUY (New User / Phone not found) --}}
            @if($state === 'search' && session('package_buy'))
                <div class="card-title">Choose Package</div>
                <div class="card-sub">Phone: {{ session('landing_phone') }}</div>

                <form action="{{ route('landing.purchase', $landing->slug) }}" method="POST" x-data="{ selectedPkg: {{ $preselected->id ?? ($packages->first()?->id ?? 0) }}, selectedGateway: '{{ $gateways[0] ?? 'demo' }}' }">
                    @csrf
                    <input type="hidden" name="phone" value="{{ session('landing_phone') }}">
                    <input type="hidden" name="selling_package_id" x-model="selectedPkg">
                    <input type="hidden" name="method" x-model="selectedGateway">

                    <div style="margin-bottom:16px">
                        <div class="section-label">Select Package</div>
                        @foreach($packages as $pkg)
                            <div class="pkg-card" :class="selectedPkg === {{ $pkg->id }} ? 'selected' : ''" @click="selectedPkg = {{ $pkg->id }}">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <div class="pkg-name">{{ $pkg->name }}</div>
                                    <div class="pkg-price">&#2547;{{ number_format($pkg->price, 2) }}</div>
                                </div>
                                <div class="pkg-desc">{{ $pkg->description ?: (($pkg->duration_value >= 1440 ? ($pkg->duration_value/1440).' Days' : $pkg->duration_value.' Mins') . ' High Speed Access') }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div style="margin-bottom:20px">
                        <div class="section-label">Payment Method</div>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px">
                            @foreach($gateways as $gw)
                                <div class="pay-card" :class="selectedGateway === '{{ $gw }}' ? 'selected' : ''" @click="selectedGateway = '{{ $gw }}'">
                                    <div style="font-weight:600;font-size:13px;text-transform:uppercase">{{ $gw === 'demo' ? 'Test Payment' : $gw }}</div>
                                    <div style="font-size:10px;color:#9ca3af">{{ $gw === 'demo' ? 'No real charge' : 'Instant' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gradient">Pay Now</button>
                </form>

                <form action="{{ route('landing.reset', $landing->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="link-btn">← Use Different Number</button>
                </form>
            @endif
        </div>

        @if($landing->support_phone)
            <div class="footer-help">Need assistance? <a href="tel:{{ $landing->support_phone }}">Call {{ $landing->support_phone }}</a></div>
        @endif
    </div>

    @if($demoMode && $state === 'search' && session('package_buy'))
        <div style="text-align:center;font-size:10px;color:#6b7280;margin-top:10px">Demo Mode Active &bull; Zero SMS cost</div>
    @endif
</body>
</html>