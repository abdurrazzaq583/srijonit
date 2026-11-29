<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Accounts Unlocked</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh; padding: 16px;
            background: linear-gradient(135deg, #0f172a 0%, #052e16 50%, #0f172a 100%);
            color: #fff; -webkit-font-smoothing: antialiased;
            display: flex; align-items: center; justify-content: center;
        }
        .container { max-width: 480px; width: 100%; margin: 0 auto; text-align: center; }
        .check-circle {
            width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 20px;
            background: rgba(16,185,129,0.2); border: 1px solid rgba(16,185,129,0.4);
            display: flex; align-items: center; justify-content: center;
        }
        .check-circle svg { width: 40px; height: 40px; color: #34d399; }
        h1 { font-size: 24px; font-weight: 700; margin-bottom: 8px; }
        .subtitle { color: #9ca3af; font-size: 14px; margin-bottom: 24px; }
        .info-card {
            border-radius: 16px; border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05); padding: 20px; text-align: left; margin-bottom: 24px;
        }
        .info-label { font-size: 12px; color: #9ca3af; margin-bottom: 2px; }
        .info-value { color: #fff; font-weight: 600; }
        .info-sub { color: #9ca3af; font-size: 12px; margin-bottom: 12px; }
        .info-mac { color: #34d399; font-family: monospace; font-weight: 600; letter-spacing: 0.05em; }
        .btns { display: flex; flex-direction: column; gap: 12px; }
        .btn-green {
            width: 100%; padding: 12px; border-radius: 12px; font-size: 14px; font-weight: 600;
            color: #fff; border: none; cursor: pointer; transition: all 0.3s ease;
            background: linear-gradient(135deg, #22c55e, #16a34a);
        }
        .btn-green:hover { transform: translateY(-1px); box-shadow: 0 8px 25px -5px rgba(34,197,94,0.5); }
        .btn-green:active { transform: translateY(0); }
        .btn-outline {
            width: 100%; padding: 12px; border-radius: 12px; font-size: 14px;
            color: #d1d5db; border: 1px solid rgba(255,255,255,0.1); background: transparent;
            cursor: pointer; transition: all 0.2s ease; text-decoration: none; text-align: center; display: block;
        }
        .btn-outline:hover { background: rgba(255,255,255,0.05); }
    </style>
</head>
<body>
    <div class="container">
        <div class="check-circle">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </div>

        <h1>Accounts unlocked successfully</h1>
        <p class="subtitle">All previous device sessions and bindings were removed. You can now log in from a new device.</p>

        <div class="info-card">
            <div class="info-label">Phone</div>
            <div class="info-value">{{ $phone }}</div>
            <div class="info-sub">{{ $count }} account(s) cleared</div>
            <div class="info-label">Users</div>
            <div class="info-mac">{{ implode(', ', $usernames) }}</div>
        </div>

        <div class="btns">
            <button onclick="window.location.reload()" class="btn-green">Connect and log in again</button>
            <form method="POST" action="{{ route('mac-unlock.reset') }}">
                @csrf
                <button type="submit" class="btn-outline">Unlock another phone</button>
            </form>
        </div>
    </div>
</body>
</html>
