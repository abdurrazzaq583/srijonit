<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Client Login</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            color: #fff;
            -webkit-font-smoothing: antialiased;
        }

        .bg-orb {
            position: absolute;
            width: 24rem;
            height: 24rem;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.1;
            pointer-events: none;
        }
        .bg-orb--indigo {
            background: #6366f1;
            top: -12rem;
            left: -12rem;
        }
        .bg-orb--purple {
            background: #a855f7;
            bottom: -12rem;
            right: -12rem;
        }

        .login-wrapper {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            position: relative;
        }

        .glass {
            background: rgba(255, 255, 255, 0.06);
            -webkit-backdrop-filter: blur(20px);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .icon-box {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: linear-gradient(135deg, #6366f1, #9333ea);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.4);
        }
        .icon-box svg {
            width: 32px;
            height: 32px;
            color: #fff;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
        }

        .title { font-size: 1.5rem; font-weight: 700; text-align: center; margin-bottom: 4px; }
        .subtitle { font-size: 0.875rem; color: #9ca3af; text-align: center; }

        .alert {
            padding: 12px;
            border-radius: 12px;
            font-size: 0.875rem;
            text-align: center;
            margin-bottom: 16px;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }
        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #4ade80;
        }

        .field-group { margin-bottom: 16px; }
        .field-group:last-child { margin-bottom: 0; }

        .field-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 500;
            color: #9ca3af;
            margin-bottom: 6px;
            margin-left: 4px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            width: 20px;
            height: 20px;
            color: #6b7280;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.5;
        }

        .glass-input {
            width: 100%;
            padding: 14px 16px 14px 44px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            font-size: 0.9375rem;
            font-family: inherit;
            outline: none;
            transition: background 0.2s, border-color 0.2s, box-shadow 0.2s;
            -webkit-appearance: none;
        }
        .glass-input::placeholder { color: #6b7280; }
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .btn-gradient {
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            border: none;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff;
            font-size: 0.9375rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.3s, box-shadow 0.3s;
            margin-top: 16px;
        }
        .btn-gradient:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -5px #6366f1;
        }
        .btn-gradient:active { transform: translateY(0); }
        .btn-gradient svg {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2.5;
        }

        .register-link {
            margin-top: 20px;
            text-align: center;
            font-size: 0.875rem;
            color: #6b7280;
        }
        .register-link a {
            color: #6b7280;
            text-decoration: none;
            transition: color 0.2s;
        }
        .register-link a:hover { color: #d1d5db; }
        .register-link strong {
            color: #a5b4fc;
            font-weight: 500;
        }

        @media (max-width: 360px) {
            .glass { padding: 24px 18px; }
            .icon-box { width: 56px; height: 56px; margin-bottom: 20px; }
            .icon-box svg { width: 28px; height: 28px; }
            .title { font-size: 1.3rem; }
        }
    </style>
</head>
<body>
    <div class="bg-orb bg-orb--indigo"></div>
    <div class="bg-orb bg-orb--purple"></div>

    <div class="login-wrapper">
        <div class="glass">
            <div class="icon-box">
                <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.858 15.355-5.858 21.213 0" />
                </svg>
            </div>

            <h1 class="title">Client Portal</h1>
            <p class="subtitle" style="margin-bottom: 24px;">Sign in to manage your account</p>

            @if($errors->any())
                <div class="alert alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('client.login.post') }}" method="POST">
                @csrf
                <div class="field-group">
                    <label class="field-label">Username</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        <input type="text" name="username" required value="{{ old('username') }}"
                            class="glass-input"
                            placeholder="Enter your username">
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">Password</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <input type="password" name="password" required
                            class="glass-input"
                            placeholder="Enter your password">
                    </div>
                </div>

                <button type="submit" class="btn-gradient">
                    Sign In
                    <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </button>
            </form>

            <div class="register-link">
                <a href="{{ route('client.register') }}">
                    Don't have an account? <strong>Register</strong>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
