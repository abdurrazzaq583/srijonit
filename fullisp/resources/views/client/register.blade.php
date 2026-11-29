<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Client Registration</title>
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

        .bg-orbs {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        .bg-orb {
            position: absolute;
            width: 384px;
            height: 384px;
            border-radius: 50%;
            filter: blur(64px);
            opacity: 0.10;
        }
        .bg-orb--indigo {
            background: #6366f1;
            top: -192px;
            left: -192px;
        }
        .bg-orb--purple {
            background: #8b5cf6;
            bottom: -192px;
            right: -192px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .glass {
            background: rgba(255, 255, 255, 0.06);
            -webkit-backdrop-filter: blur(20px);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 32px 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 24px;
        }
        .logo-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: linear-gradient(135deg, #6366f1, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.4);
        }
        .logo-icon svg {
            width: 32px;
            height: 32px;
            color: #fff;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header h1 {
            font-size: 24px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }
        .header p {
            font-size: 14px;
            color: #9ca3af;
        }

        .alert-error {
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
            font-size: 14px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 14px;
        }
        .form-row {
            display: flex;
            gap: 12px;
        }
        .form-row > .form-group {
            flex: 1;
            min-width: 0;
        }

        label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #9ca3af;
            margin-bottom: 6px;
            margin-left: 4px;
        }

        .glass-input {
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            color: #fff;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            outline: none;
            transition: all 0.2s ease;
            -webkit-appearance: none;
            appearance: none;
            font-family: inherit;
        }
        .glass-input::placeholder {
            color: #6b7280;
        }
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.10);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        select.glass-input {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
        }
        select.glass-input option {
            background: #1e293b;
            color: #fff;
        }

        .btn-gradient {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 14px 24px;
            margin-top: 8px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            color: #fff;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        .btn-gradient:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -5px rgba(99, 102, 241, 0.6);
        }
        .btn-gradient:active {
            transform: translateY(0);
        }
        .btn-gradient svg {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2.5;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .footer-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #6b7280;
            text-decoration: none;
            transition: color 0.2s;
        }
        .footer-link:hover {
            color: #d1d5db;
        }
        .footer-link span {
            font-weight: 500;
            color: #818cf8;
        }

        @media (max-width: 400px) {
            .glass {
                padding: 24px 16px;
                border-radius: 20px;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="bg-orbs">
        <div class="bg-orb bg-orb--indigo"></div>
        <div class="bg-orb bg-orb--purple"></div>
    </div>

    <div class="container">
        <div class="glass">
            <div class="logo-wrap">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                    </svg>
                </div>
            </div>

            <div class="header">
                <h1>Create Account</h1>
                <p>Register for WiFi access</p>
            </div>

            @if($errors->any())
                <div class="alert-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('client.register.post') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required value="{{ old('full_name') }}"
                        class="glass-input" placeholder="Your full name" autocomplete="name">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required value="{{ old('username') }}"
                            class="glass-input" placeholder="Choose username" autocomplete="username">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required
                            class="glass-input" placeholder="Choose password" autocomplete="new-password">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" required value="{{ old('phone') }}"
                            class="glass-input" placeholder="01XXXXXXXXX" inputmode="numeric" autocomplete="tel">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="glass-input" placeholder="you@email.com" autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="package_id">Package</label>
                    <select id="package_id" name="package_id" class="glass-input">
                        <option value="" disabled {{ old('package_id') ? '' : 'selected' }}>Select a package</option>
                        @if(isset($packages))
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" {{ old('package_id') == $pkg->id ? 'selected' : '' }}>
                                    {{ $pkg->name }} — ৳{{ number_format($pkg->price, 2) }} / {{ $pkg->duration_days }} days
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <button type="submit" class="btn-gradient">
                    Create Account
                    <svg viewBox="0 0 24 24">
                        <path d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </button>
            </form>

            <a href="{{ route('client.login') }}" class="footer-link">
                Already have an account? <span>Sign In</span>
            </a>
        </div>
    </div>
</body>
</html>
