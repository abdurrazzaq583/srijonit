<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>{{ $transaction->status === 'completed' ? 'Payment Successful' : 'Payment Status' }} - {{ $landing->page_name }}</title>
    @if($transaction->status === 'pending')
        <meta http-equiv="refresh" content="5">
    @endif
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%);color:#fff;padding:16px;-webkit-font-smoothing:antialiased;overflow-x:hidden}
        .bg-blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.08;pointer-events:none}
        .container{position:relative;max-width:480px;margin:0 auto;padding:40px 0}

        .logo{width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(99,102,241,.3);margin:0 auto 12px;overflow:hidden}
        .logo img{width:100%;height:100%;object-fit:cover}
        .logo svg{width:28px;height:28px;color:#fff}
        .page-title{font-size:22px;font-weight:700;text-align:center;margin-bottom:24px}

        .glass{background:rgba(255,255,255,.06);-webkit-backdrop-filter:blur(20px);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:24px;text-align:center}

        .icon-circle{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;animation:popIn .5s cubic-bezier(.175,.885,.32,1.275)}
        .icon-circle svg{width:40px;height:40px}
        .icon-success{background:rgba(34,197,94,.15);border:2px solid rgba(34,197,94,.4);box-shadow:0 0 40px rgba(34,197,94,.2)}
        .icon-success svg{color:#4ade80;stroke-dasharray:50;stroke-dashoffset:50;animation:drawCheck .6s .3s ease forwards}
        .icon-pending{background:rgba(245,158,11,.15);border:2px solid rgba(245,158,11,.4);box-shadow:0 0 40px rgba(245,158,11,.2)}
        .icon-pending svg{color:#fbbf24;animation:spin 1s linear infinite}
        .icon-fail{background:rgba(239,68,68,.15);border:2px solid rgba(239,68,68,.4);box-shadow:0 0 40px rgba(239,68,68,.2)}
        .icon-fail svg{color:#f87171}

        @keyframes popIn{0%{transform:scale(0);opacity:0}100%{transform:scale(1);opacity:1}}
        @keyframes drawCheck{to{stroke-dashoffset:0}}
        @keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        @keyframes fadeOut{0%{opacity:1}100%{opacity:0;transform:translateY(-20px)}}
        @keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.4)}50%{box-shadow:0 0 0 12px rgba(34,197,94,0)}}

        .status-title{font-size:22px;font-weight:700;color:#fff;margin-bottom:6px;animation:slideUp .5s .2s ease both}
        .status-sub{font-size:13px;color:#9ca3af;margin-bottom:24px;animation:slideUp .5s .3s ease both}

        .confetti{position:fixed;top:-10px;width:8px;height:8px;border-radius:2px;animation:confettiFall linear forwards;pointer-events:none;z-index:100}
        @keyframes confettiFall{0%{transform:translateY(0) rotate(0deg);opacity:1}100%{transform:translateY(100vh) rotate(720deg);opacity:0}}

        .success-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#4ade80;font-size:12px;font-weight:600;margin-bottom:20px;animation:pulse 2s infinite}
        .success-badge .dot{width:6px;height:6px;border-radius:50%;background:#4ade80}

        .detail-row{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06);margin-bottom:8px;animation:slideUp .5s ease both}
        .detail-row:nth-child(1){animation-delay:.4s}
        .detail-row:nth-child(2){animation-delay:.5s}
        .detail-row:nth-child(3){animation-delay:.6s}
        .detail-row:nth-child(4){animation-delay:.7s}
        .detail-label{font-size:12px;color:#9ca3af}
        .detail-value{font-size:14px;font-weight:600;color:#fff;font-family:'SF Mono',Monaco,Menlo,monospace;display:flex;align-items:center;gap:8px}
        .copy-btn{background:none;border:none;color:#6366f1;cursor:pointer;padding:2px;font-size:11px}

        .btn{display:block;width:100%;padding:16px;border-radius:14px;font-size:15px;font-weight:600;text-align:center;text-decoration:none;border:none;cursor:pointer;transition:all .2s;-webkit-tap-highlight-color:transparent;animation:slideUp .5s .8s ease both}
        .btn-gradient{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;box-shadow:0 4px 20px rgba(34,197,94,.3)}
        .btn-gradient:active{transform:scale(.97)}
        .btn-secondary{background:rgba(255,255,255,.06);color:#fff;border:1px solid rgba(255,255,255,.1);box-shadow:none;margin-top:10px}
        .btn-secondary:active{transform:scale(.97)}

        .countdown{display:inline-flex;align-items:center;gap:8px;margin-bottom:16px;padding:8px 16px;border-radius:10px;background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.3);color:#818cf8;font-size:12px;font-weight:500;animation:slideUp .5s .9s ease both}
        .countdown .spinner{width:14px;height:14px;border:2px solid rgba(99,102,241,.3);border-top-color:#818cf8;border-radius:50%;animation:spin .8s linear infinite}

        .help-text{font-size:11px;color:#6b7280;margin-top:16px;animation:slideUp .5s 1s ease both}
        .help-text a{color:#818cf8;text-decoration:none}

        .pending-ref{font-size:11px;color:#4b5563;margin-top:16px}
        .pending-ref span{font-family:'SF Mono',Monaco,Menlo,monospace;color:#9ca3af}

        .toast{position:fixed;top:20px;left:50%;transform:translateX(-50%) translateY(-100px);z-index:200;padding:14px 24px;border-radius:16px;background:rgba(34,197,94,.95);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);color:#fff;font-size:14px;font-weight:600;display:flex;align-items:center;gap:10px;box-shadow:0 8px 32px rgba(34,197,94,.3);transition:transform .5s cubic-bezier(.175,.885,.32,1.275);white-space:nowrap}
        .toast.show{transform:translateX(-50%) translateY(0)}
        .toast svg{width:20px;height:20px;flex-shrink:0}

        .steps{display:flex;align-items:center;justify-content:center;gap:6px;margin:16px 0 20px;animation:slideUp .5s .6s ease both}
        .step{text-align:center;font-size:11px;color:#6b7280}
        .step.active{color:#4ade80}
        .step-dot{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 4px;font-size:11px;font-weight:700}
        .step-dot.done{background:rgba(34,197,94,.2);color:#4ade80;border:1px solid rgba(34,197,94,.3)}
        .step-dot.current{background:rgba(99,102,241,.2);color:#818cf8;border:1px solid rgba(99,102,241,.3);animation:pulse 2s infinite}
    </style>
</head>
<body>
    <div class="bg-blob" style="width:380px;height:380px;background:#22c55e;top:-190px;left:-190px"></div>
    <div class="bg-blob" style="width:380px;height:380px;background:#6366f1;bottom:-190px;right:-190px"></div>

    @if($transaction->status === 'completed' && $client)
        <div id="toast" class="toast">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
            Payment Successful!
        </div>
    @endif

    <div class="container">
        @if($landing->logoUrl())
            <div class="logo"><img src="{{ $landing->logoUrl() }}" alt="{{ $landing->page_name }}"></div>
        @else
            <div class="logo">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h5.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205 3 1m1.5.5-1.5-.5M6.75 7.364V3h-3v18m3-13.636 10.5-3.819"/></svg>
            </div>
        @endif
        <div class="page-title">{{ $landing->page_name }}</div>

        <div class="glass">
            @if($transaction->status === 'completed' && $client)
                <div class="icon-circle icon-success">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <div class="success-badge"><span class="dot"></span> Connected</div>
                <div class="status-title">Payment Successful!</div>
                <div class="status-sub">Your WiFi account is ready. Connecting you automatically...</div>

                <div class="steps">
                    <div class="step active">
                        <div class="step-dot done">
                            <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        </div>
                        Payment
                    </div>
                    <div class="step active">
                        <div class="step-dot current" id="step2">2</div>
                        Account
                    </div>
                    <div class="step" id="step3">
                        <div class="step-dot" id="step3dot">3</div>
                        Internet
                    </div>
                </div>

                <div style="text-align:left;margin-bottom:20px">
                    <div class="detail-row">
                        <span class="detail-label">Username</span>
                        <span class="detail-value">
                            {{ $credentials['username'] ?? $client->username }}
                            <button class="copy-btn" onclick="copyText('{{ $credentials['username'] ?? $client->username }}')">Copy</button>
                        </span>
                    </div>
                    @if(!empty($credentials['password'] ?? ''))
                    <div class="detail-row">
                        <span class="detail-label">Password</span>
                        <span class="detail-value">
                            {{ $credentials['password'] }}
                            <button class="copy-btn" onclick="copyText('{{ $credentials['password'] }}')">Copy</button>
                        </span>
                    </div>
                    @endif
                    <div class="detail-row">
                        <span class="detail-label">Package</span>
                        <span class="detail-value" style="font-family:inherit">{{ $transaction->sellingPackage?->name ?? '—' }}</span>
                    </div>
                        <div class="detail-row">
                            <span class="detail-label">Expires</span>
                            <span class="detail-value" style="font-family:inherit">{{ $client->expire_at?->format('d M Y, h:i A') ?? '—' }}</span>
                        </div>
                </div>

                @php
                    $loginUrl = $client->router?->login_url;
                    if (!$loginUrl && $client->router?->gateway) {
                        $loginUrl = 'http://' . $client->router->gateway . '/login';
                    }
                    if (!$loginUrl && $client->router?->ip_address) {
                        $loginUrl = 'http://' . $client->router->ip_address . '/login';
                    }
                    $rawPassword = $credentials['password'] ?? $client->password ?? '';
                    $hasPassword = !empty($rawPassword);
                @endphp

                @if($loginUrl && $hasPassword)
                    <form id="autoLoginForm" name="login" method="POST" action="{{ $loginUrl }}">
                        <input type="hidden" name="username" value="{{ $credentials['username'] ?? $client->username }}">
                        <input type="hidden" name="password" value="{{ $rawPassword }}">
                        <input type="hidden" name="dst" value="https://www.google.com">
                    </form>

                    <div class="countdown" id="countdownBox">
                        <span class="spinner"></span>
                        <span id="countdownText">Connecting in <strong id="countdownNum">3</strong>s...</span>
                    </div>

                    <button onclick="submitLogin()" class="btn btn-gradient" id="connectBtn">
                        Connect to Internet Now
                    </button>
                    <div class="help-text" style="margin-bottom:8px">You will be connected automatically. Or tap the button above.</div>

                    <script>
                        var countdown = 3;
                        var timer;
                        function startCountdown() {
                            timer = setInterval(function() {
                                countdown--;
                                var el = document.getElementById('countdownNum');
                                if (el) el.textContent = countdown;
                                if (countdown <= 0) {
                                    clearInterval(timer);
                                    submitLogin();
                                }
                            }, 1000);
                        }
                        function submitLogin() {
                            clearInterval(timer);
                            var box = document.getElementById('countdownBox');
                            if (box) { box.innerHTML = '<span class="spinner"></span> <span>Authenticating...</span>'; }
                            var step2 = document.getElementById('step2');
                            var step3 = document.getElementById('step3');
                            var step3dot = document.getElementById('step3dot');
                            if (step2) { step2.textContent = '\u2713'; step2.className = 'step-dot done'; }
                            if (step3) { step3.className = 'step active'; }
                            if (step3dot) { step3dot.className = 'step-dot current'; }
                            var form = document.getElementById('autoLoginForm');
                            if (form) form.submit();
                        }
                        function copyText(text) {
                            if (navigator.clipboard) navigator.clipboard.writeText(text);
                        }
                        document.addEventListener('DOMContentLoaded', function() {
                            startCountdown();
                        });
                    </script>
                @else
                    <a href="{{ route('client.login') }}" class="btn btn-gradient" style="text-decoration:none">Open Login Page</a>
                    <div class="help-text" style="margin-bottom:16px">Open the WiFi login page and enter your username &amp; password.</div>
                @endif

                @if($landing->support_phone)
                    <div class="help-text"><a href="tel:{{ $landing->support_phone }}">Need help? Call {{ $landing->support_phone }}</a></div>
                @endif

            @elseif($transaction->status === 'pending')
                <div class="icon-circle icon-pending">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182"/></svg>
                </div>
                <div class="status-title">Waiting for Payment</div>
                <div class="status-sub">
                    Payment for <span style="color:#fff;font-weight:500">{{ $transaction->sellingPackage?->name }}</span>
                    (&#2547;{{ number_format($transaction->amount, 2) }}) is being confirmed.
                </div>
                @if(!empty($provisioningError))
                    <div class="help-text" style="margin-bottom:12px;color:#fca5a5">Payment verified, but WiFi setup is retrying: {{ $provisioningError }}</div>
                @endif
                <div class="help-text" style="margin-bottom:20px">This page refreshes automatically. You can close it &mdash; your account activates as soon as the payment is confirmed.</div>

                <div class="pending-ref">Reference: <span>{{ $transaction->payment_ref }}</span></div>

                @if($demoMode)
                    <form action="{{ route('landing.demoConfirm', [$landing->slug, $transaction->payment_ref]) }}" method="POST" style="margin-top:20px">
                        @csrf
                        <button type="submit" class="btn btn-gradient">Simulate Successful Payment</button>
                    </form>
                    <div class="help-text" style="margin-top:8px">Demo mode &mdash; simulates the payment gateway webhook so you can test the full flow.</div>
                @endif

            @else
                <div class="icon-circle icon-fail">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="status-title">Payment Failed</div>
                <div class="status-sub">The payment was not completed. Please try again.</div>
                <a href="{{ route('landing.show', $landing->slug) }}" class="btn btn-gradient" style="text-decoration:none">Try Again</a>
            @endif
        </div>
    </div>

    @if($transaction->status === 'completed' && $client)
    <script>
        (function() {
            var colors = ['#22c55e','#6366f1','#8b5cf6','#f59e0b','#ec4899','#06b6d4'];
            for (var i = 0; i < 30; i++) {
                var el = document.createElement('div');
                el.className = 'confetti';
                el.style.left = Math.random() * 100 + 'vw';
                el.style.background = colors[Math.floor(Math.random() * colors.length)];
                el.style.animationDuration = (Math.random() * 2 + 2) + 's';
                el.style.animationDelay = Math.random() * 1 + 's';
                el.style.width = (Math.random() * 6 + 4) + 'px';
                el.style.height = (Math.random() * 6 + 4) + 'px';
                el.style.borderRadius = Math.random() > 0.5 ? '50%' : '2px';
                document.body.appendChild(el);
            }
            setTimeout(function() {
                var toast = document.getElementById('toast');
                if (toast) { toast.classList.add('show'); }
                setTimeout(function() {
                    if (toast) { toast.style.animation = 'fadeOut .5s forwards'; }
                }, 3000);
            }, 200);
        })();
    </script>
    @endif
</body>
</html>