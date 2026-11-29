<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <title>{{ $package->name }} - {{ $companyName }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            color: #fff;
            padding: 16px;
            -webkit-font-smoothing: antialiased;
        }
        .bg-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.08;
            pointer-events: none;
        }
        .container { position: relative; max-width: 480px; margin: 0 auto; padding: 24px 0; }

        /* Header */
        .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
        .header-left { display: flex; align-items: center; gap: 12px; }
        .header-logo {
            width: 48px; height: 48px; border-radius: 16px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 12px rgba(99,102,241,0.3);
            flex-shrink: 0; overflow: hidden;
        }
        .header-logo img { width: 100%; height: 100%; object-fit: cover; }
        .header-logo svg { width: 24px; height: 24px; color: #fff; }
        .header-title { font-size: 18px; font-weight: 700; color: #fff; line-height: 1.2; }
        .header-sub { font-size: 11px; color: #9ca3af; }
        .call-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 12px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.08);
            color: #d1d5db; font-size: 13px; text-decoration: none;
            -webkit-backdrop-filter: blur(12px);
            flex-shrink: 0;
        }
        .call-btn svg { width: 16px; height: 16px; color: #818cf8; }

        /* Card */
        .card {
            background: rgba(255,255,255,0.06);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px; padding: 24px; margin-bottom: 20px;
        }
        .card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 20px; }
        .pkg-name { font-size: 22px; font-weight: 700; color: #fff; line-height: 1.2; }
        .badge {
            display: inline-block; padding: 2px 8px; border-radius: 6px;
            font-size: 10px; font-weight: 600; margin-top: 8px;
        }
        .badge-green { background: rgba(34,197,94,0.1); color: #4ade80; border: 1px solid rgba(34,197,94,0.2); }
        .badge-red { background: rgba(239,68,68,0.1); color: #f87171; border: 1px solid rgba(239,68,68,0.2); }
        .price { text-align: right; flex-shrink: 0; }
        .price-amount {
            font-size: 28px; font-weight: 800;
            background: linear-gradient(135deg, #818cf8, #c084fc);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .price-period { font-size: 11px; color: #9ca3af; margin-top: 4px; }

        /* Info Grid */
        .info-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px;
        }
        .info-box {
            padding: 14px; border-radius: 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
        }
        .info-label { font-size: 10px; color: #9ca3af; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 13px; font-weight: 600; color: #fff; }

        /* Description */
        .desc-title { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 8px; }
        .desc-text { font-size: 13px; color: #d1d5db; line-height: 1.6; }

        /* Status Messages */
        .msg {
            display: flex; align-items: center; gap: 10px;
            padding: 14px; border-radius: 16px; margin-bottom: 20px;
        }
        .msg svg { width: 20px; height: 20px; flex-shrink: 0; }
        .msg-green { background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.2); color: #4ade80; }
        .msg-amber { background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.2); color: #fbbf24; }
        .msg-red { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); color: #f87171; }
        .msg p { font-size: 13px; }

        /* Buttons */
        .btn {
            display: block; width: 100%; padding: 14px; border-radius: 14px;
            font-size: 14px; font-weight: 600; text-align: center;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-gradient {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff; border: none; cursor: pointer;
            box-shadow: 0 4px 16px rgba(99,102,241,0.3);
        }
        .btn-gradient:active { transform: scale(0.98); }
        .btn-glass {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.08);
            color: #fff;
            -webkit-backdrop-filter: blur(12px);
        }

        .footer { text-align: center; font-size: 11px; color: #4b5563; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="bg-blob" style="width:380px;height:380px;background:#6366f1;top:-190px;left:-190px;"></div>
    <div class="bg-blob" style="width:380px;height:380px;background:#8b5cf6;bottom:-190px;right:-190px;"></div>

    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="header-logo">
                    @if($companyLogo)
                        <img src="{{ $companyLogo }}" alt="{{ $companyName }}">
                    @else
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>
                        </svg>
                    @endif
                </div>
                <div>
                    <div class="header-title">{{ $companyName }}</div>
                    <div class="header-sub">Internet Package</div>
                </div>
            </div>
            @if($companyPhone)
                <a href="tel:{{ $companyPhone }}" class="call-btn">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25z"/>
                    </svg>
                    {{ $companyPhone }}
                </a>
            @endif
        </div>

        <div class="card">
            <div class="card-top">
                <div>
                    <div class="pkg-name">{{ $package->name }}</div>
                    @if($package->status)
                        <span class="badge badge-green">Available</span>
                    @else
                        <span class="badge badge-red">Unavailable</span>
                    @endif
                </div>
                <div class="price">
                    <div class="price-amount">৳{{ number_format($package->price, 0) }}</div>
                    <div class="price-period">{{ $package->duration_value ? 'per '.$package->getDurationText() : 'Unlimited' }}</div>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-box">
                    <div class="info-label">Speed</div>
                    <div class="info-value">{{ $package->basePackage->user_profile ?? ($package->basePackage->name ?? 'Standard') }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">Duration</div>
                    <div class="info-value">{{ $package->getDurationText() ?? 'Unlimited' }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">Devices</div>
                    <div class="info-value">{{ $package->device_limit ? $package->device_limit.' device'.($package->device_limit > 1 ? 's' : '') : '1 device' }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">Connection</div>
                    <div class="info-value">{{ $package->router->name ?? '—' }}</div>
                </div>
                @if($package->total_sold > 0)
                    <div class="info-box">
                        <div class="info-label">Subscribers</div>
                        <div class="info-value">{{ $package->total_sold }}+</div>
                    </div>
                @endif
            </div>

            @if($package->description)
                <div style="margin-bottom:0;">
                    <div class="desc-title">About this package</div>
                    <p class="desc-text">{{ $package->description }}</p>
                </div>
            @endif
        </div>

        @if($package->status)
            @if($buyUrl)
                <div class="msg msg-green">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                    </svg>
                    <p>This package is available for purchase.</p>
                </div>
            @else
                <div class="msg msg-amber">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                    <p>Online purchase is temporarily unavailable. Contact us to subscribe.</p>
                </div>
            @endif
        @else
            <div class="msg msg-red">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                <p>This package is currently unavailable. Please try another package.</p>
            </div>
        @endif

        @if($buyUrl)
            <a href="{{ $buyUrl }}" class="btn btn-gradient" style="margin-bottom:12px;">
                Buy This Package
            </a>
        @endif

        @if($companyPhone)
            <a href="tel:{{ $companyPhone }}" class="btn btn-glass">
                Call to Subscribe - {{ $companyPhone }}
            </a>
        @endif

        <div class="footer">{{ $companyName }} &copy; {{ date('Y') }}</div>
    </div>
</body>
</html>
