@php
    // A RouterOS login page: the router substitutes the $(...) variables before
    // serving it, so this file is uploaded to the hotspot html directory as-is.
    // The form posts to billing, and billing redirects back to
    // $(link-login-only) with the credentials the router must authenticate.
    $endpoint = $endpoint ?? url('/api/hotspot/auth');
    $token = $token ?? '';
    $brand = $brand ?? 'WiFi';
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $brand }} - Login</title>
    @verbatim
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;
            background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%);color:#fff;
            display:flex;align-items:center;justify-content:center;padding:16px}
        .wrap{max-width:400px;width:100%}
        .brand{text-align:center;margin-bottom:22px}
        .brand .logo{width:64px;height:64px;border-radius:18px;margin:0 auto 12px;
            background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;
            justify-content:center;font-size:28px;font-weight:700;box-shadow:0 8px 30px rgba(99,102,241,.35)}
        .brand h1{font-size:20px;font-weight:700}
        .brand p{font-size:12px;color:#9ca3af;margin-top:4px}
        .card{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);
            border-radius:20px;padding:22px;backdrop-filter:blur(18px)}
        label{display:block;font-size:12px;color:#cbd5e1;margin-bottom:6px;font-weight:600}
        input[type=text],input[type=password]{width:100%;padding:13px 14px;border-radius:12px;
            border:1px solid rgba(255,255,255,.14);background:rgba(15,23,42,.6);color:#fff;
            font-size:15px;outline:none;transition:border-color .15s}
        input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.2)}
        .field{margin-bottom:14px}
        .error{padding:10px 12px;border-radius:10px;margin-bottom:14px;font-size:12px;
            background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.35);color:#fca5a5}
        button{width:100%;padding:14px;border:none;border-radius:12px;font-size:15px;font-weight:700;
            color:#fff;cursor:pointer;background:linear-gradient(135deg,#6366f1,#8b5cf6);
            box-shadow:0 6px 22px rgba(99,102,241,.35);transition:transform .1s}
        button:active{transform:scale(.98)}
        button:disabled{opacity:.7;cursor:wait}
        .foot{text-align:center;font-size:11px;color:#64748b;margin-top:16px}
    </style>
    @endverbatim
</head>
<body>
<div class="wrap">
    <div class="brand">
        <div class="logo">{{ mb_substr($brand, 0, 1) }}</div>
        <h1>{{ $brand }}</h1>
        <p>ইন্টারনেট ব্যবহার করতে লগইন করুন</p>
    </div>

    <div class="card">
        <form id="loginForm" method="post" action="{{ $endpoint }}">
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="format" value="redirect">
            <input type="hidden" name="link-login-only" value="$(link-login-only)">
            <input type="hidden" name="link-orig" value="$(link-orig)">
            <input type="hidden" name="mac" value="$(mac)">
            <input type="hidden" name="ip" value="$(ip)">
            <input type="hidden" name="server" value="$(server-name)">

            <div id="errorBox" class="error" style="display:none"></div>

            <div class="field">
                <label for="username">ইউজারনেম / ভাউচার কোড</label>
                <input id="username" name="username" type="text" value="$(username)"
                       autocomplete="username" autocapitalize="none" required>
            </div>

            <div class="field">
                <label for="password">পাসওয়ার্ড / পিন</label>
                <input id="password" name="password" type="password" autocomplete="current-password">
            </div>

            <button id="submitBtn" type="submit">লগইন করুন</button>
        </form>

        <div class="foot">লগইন করতে না পারলে হেল্পলাইনে যোগাযোগ করুন।</div>
    </div>
</div>

@verbatim
<script>
    (function () {
        var form = document.getElementById('loginForm');
        var btn = document.getElementById('submitBtn');

        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.textContent = 'যাচাই করা হচ্ছে...';
        });

        // RouterOS passes a human-readable reason back as $(error); show it so
        // the client does not have to guess why the previous attempt failed.
        var routerError = '$(error)';
        if (routerError && routerError !== '' && routerError.indexOf('$(') !== 0) {
            var box = document.getElementById('errorBox');
            box.textContent = routerError;
            box.style.display = 'block';
        }
    })();
</script>
@endverbatim
</body>
</html>
