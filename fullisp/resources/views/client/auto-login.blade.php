<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>WiFi Connected - {{ $pageName ?? 'Hotspot' }}</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%);color:#fff;display:flex;align-items:center;justify-content:center;padding:16px;-webkit-font-smoothing:antialiased}
        .wrap{max-width:420px;width:100%;text-align:center}
        .icon{width:80px;height:80px;border-radius:50%;background:rgba(34,197,94,.15);border:2px solid rgba(34,197,94,.4);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;box-shadow:0 0 40px rgba(34,197,94,.2);animation:popIn .5s cubic-bezier(.175,.885,.32,1.275)}
        .icon svg{width:40px;height:40px;color:#4ade80;stroke-dasharray:50;stroke-dashoffset:50;animation:drawCheck .6s .3s ease forwards}
        @keyframes popIn{0%{transform:scale(0);opacity:0}100%{transform:scale(1);opacity:1}}
        @keyframes drawCheck{to{stroke-dashoffset:0}}
        @keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,.4)}50%{box-shadow:0 0 0 12px rgba(34,197,94,0)}}
        @keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        @keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}
        @keyframes confettiFall{0%{transform:translateY(0) rotate(0deg);opacity:1}100%{transform:translateY(100vh) rotate(720deg);opacity:0}}
        .badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#4ade80;font-size:12px;font-weight:600;margin-bottom:16px;animation:pulse 2s infinite}
        .badge .dot{width:6px;height:6px;border-radius:50%;background:#4ade80}
        h2{font-size:22px;font-weight:700;margin-bottom:8px;animation:slideUp .5s .2s ease both}
        .sub{font-size:13px;color:#9ca3af;margin-bottom:24px;animation:slideUp .5s .3s ease both}
        .glass{background:rgba(255,255,255,.06);-webkit-backdrop-filter:blur(20px);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:24px}
        .detail{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-radius:12px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06);margin-bottom:8px;animation:slideUp .5s .4s ease both}
        .detail-label{font-size:12px;color:#9ca3af}
        .detail-val{font-size:14px;font-weight:600;font-family:'SF Mono',Monaco,Menlo,monospace;display:flex;align-items:center;gap:8px}
        .copy{background:none;border:none;color:#6366f1;cursor:pointer;padding:2px;font-size:11px}
        .spinner-box{display:flex;align-items:center;justify-content:center;gap:8px;margin:16px 0;padding:10px;border-radius:12px;background:rgba(99,102,241,.1);border:1px solid rgba(99,102,241,.2);color:#818cf8;font-size:13px;animation:slideUp .5s .5s ease both}
        .spinner-sm{width:16px;height:16px;border:2px solid rgba(99,102,241,.3);border-top-color:#818cf8;border-radius:50%;animation:spin .8s linear infinite}
        .btn{display:block;width:100%;padding:16px;border-radius:14px;font-size:15px;font-weight:600;text-align:center;text-decoration:none;border:none;cursor:pointer;transition:all .2s;margin-top:12px;animation:slideUp .5s .6s ease both}
        .btn-green{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;box-shadow:0 4px 20px rgba(34,197,94,.3)}
        .btn-green:active{transform:scale(.97)}
        .help{font-size:11px;color:#6b7280;margin-top:12px;animation:slideUp .5s .7s ease both}
        .confetti{position:fixed;top:-10px;width:8px;height:8px;border-radius:2px;animation:confettiFall linear forwards;pointer-events:none;z-index:100}
    </style>
</head>
<body>
    <div class="wrap">
        <div class="icon">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
        </div>
        <div class="badge"><span class="dot"></span> Connected</div>
        <h2>Payment Successful!</h2>
        <p class="sub">Connecting you to WiFi, please wait...</p>

        <div class="glass">
            <div class="detail">
                <span class="detail-label">Username</span>
                <span class="detail-val">
                    {{ $username }}
                    <button class="copy" onclick="copyText('{{ $username }}')">Copy</button>
                </span>
            </div>
            @if($password)
            <div class="detail">
                <span class="detail-label">Password</span>
                <span class="detail-val">
                    {{ $password }}
                    <button class="copy" onclick="copyText('{{ $password }}')">Copy</button>
                </span>
            </div>
            @endif

            <div class="spinner-box" id="statusBox">
                <span class="spinner-sm"></span>
                <span id="statusText">Connecting in <strong id="countdownNum">3</strong>s...</span>
            </div>

            <button class="btn btn-green" id="connectBtn" onclick="submitNow()">Connect to Internet Now</button>
            <div class="help">Auto-connecting. Tap the button if it doesn't connect.</div>
        </div>
    </div>

    @if($loginUrl)
    <form id="hotspotLoginForm" name="login" method="POST" action="{{ $loginUrl }}" style="display:none">
        <input type="hidden" name="username" value="{{ $username }}">
        <input type="hidden" name="password" value="{{ $password }}">
        <input type="hidden" name="dst" value="{{ $dst ?? 'https://www.google.com' }}">
    </form>
    @endif

    <script>
        (function() {
            var colors = ['#22c55e','#6366f1','#8b5cf6','#f59e0b','#ec4899','#06b6d4'];
            for (var i = 0; i < 25; i++) {
                var el = document.createElement('div');
                el.className = 'confetti';
                el.style.left = Math.random() * 100 + 'vw';
                el.style.background = colors[Math.floor(Math.random() * colors.length)];
                el.style.animationDuration = (Math.random() * 2 + 2) + 's';
                el.style.animationDelay = Math.random() * 0.8 + 's';
                el.style.width = (Math.random() * 6 + 4) + 'px';
                el.style.height = (Math.random() * 6 + 4) + 'px';
                document.body.appendChild(el);
            }
        })();

        var countdown = 3;
        var timer;

        function startCountdown() {
            timer = setInterval(function() {
                countdown--;
                var el = document.getElementById('countdownNum');
                if (el) el.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(timer);
                    submitNow();
                }
            }, 1000);
        }

        function submitNow() {
            clearInterval(timer);
            var box = document.getElementById('statusBox');
            if (box) box.innerHTML = '<span class="spinner-sm"></span> <span>Authenticating...</span>';
            var form = document.getElementById('hotspotLoginForm');
            if (form) {
                form.style.display = 'block';
                form.submit();
            } else {
                if (box) box.innerHTML = '<span style="color:#f87171">Form not found. Please connect manually.</span>';
            }
        }

        function copyText(text) {
            if (navigator.clipboard) navigator.clipboard.writeText(text);
        }

        document.addEventListener('DOMContentLoaded', function() {
            startCountdown();
        });
    </script>
</body>
</html>
