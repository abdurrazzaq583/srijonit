<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $pageConfig['title'] ?? 'Welcome to WiFi' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'hotspot-bg': '{{ $pageConfig["bg_color"] ?? "#0f172a" }}',
                        'hotspot-primary': '{{ $pageConfig["primary_color"] ?? "#3b82f6" }}',
                        'hotspot-secondary': '{{ $pageConfig["secondary_color"] ?? "#8b5cf6" }}',
                        'hotspot-text': '{{ $pageConfig["text_color"] ?? "#f8fafc" }}',
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .glass {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .glass-input {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
        }
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .gradient-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            transition: all 0.3s ease;
        }
        .gradient-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -5px var(--primary);
        }
        .gradient-btn:active {
            transform: translateY(0);
        }
        .tab-active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-bottom: 2px solid var(--primary);
        }
        .tab-inactive {
            color: rgba(255, 255, 255, 0.5);
            border-bottom: 2px solid transparent;
        }
        .tab-inactive:hover {
            color: rgba(255, 255, 255, 0.8);
        }
        .bg-mesh {
            background-color: var(--bg);
            background-image:
                radial-gradient(at 20% 20%, var(--primary-20) 0px, transparent 50%),
                radial-gradient(at 80% 10%, var(--secondary-20) 0px, transparent 50%),
                radial-gradient(at 50% 80%, var(--primary-10) 0px, transparent 50%);
        }
        .wifi-wave {
            animation: wave 2s ease-in-out infinite;
        }
        .wifi-wave:nth-child(2) { animation-delay: 0.3s; }
        .wifi-wave:nth-child(3) { animation-delay: 0.6s; }
        @keyframes wave {
            0%, 100% { opacity: 0.3; transform: scale(0.8); }
            50% { opacity: 1; transform: scale(1); }
        }
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .spinner {
            border: 3px solid rgba(255, 255, 255, 0.2);
            border-top: 3px solid white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 0.8s linear infinite;
            display: none;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .voucher-input {
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            text-align: center;
        }
        .voucher-input::placeholder {
            font-size: 0.9rem;
            letter-spacing: 0.1em;
            text-transform: none;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .slide-in { animation: slideIn 0.3s ease-out; }
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        {{ $pageConfig['custom_css'] ?? '' }}
    </style>
</head>
<body class="bg-mesh min-h-screen flex items-center justify-center p-4" style="--bg: {{ $pageConfig['bg_color'] ?? '#0f172a' }}; --primary: {{ $pageConfig['primary_color'] ?? '#3b82f6' }}; --secondary: {{ $pageConfig['secondary_color'] ?? '#8b5cf6' }}; --primary-20: {{ $pageConfig['primary_color'] ?? '#3b82f6' }}33; --secondary-20: {{ $pageConfig['secondary_color'] ?? '#8b5cf6' }}33; --primary-10: {{ $pageConfig['primary_color'] ?? '#3b82f6' }}1a;">

    <div class="w-full max-w-md">
        <div class="glass rounded-3xl p-8 shadow-2xl float-animation">
            {{-- Logo / WiFi Icon --}}
            <div class="flex justify-center mb-6">
                @if(!empty($pageConfig['logo']))
                    <img src="{{ $pageConfig['logo'] }}" alt="Logo" class="h-16 w-auto">
                @else
                    <div class="relative">
                        <div class="w-20 h-20 rounded-2xl flex items-center justify-center" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
                            <svg class="w-10 h-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.858 15.355-5.858 21.213 0" />
                            </svg>
                        </div>
                        <div class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-green-400 border-2 border-white/20 flex items-center justify-center">
                            <div class="w-2 h-2 rounded-full bg-white wifi-wave"></div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Title --}}
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-white mb-1">{{ $pageConfig['title'] ?? 'Welcome to WiFi' }}</h1>
                <p class="text-sm text-white/60">{{ $pageConfig['subtitle'] ?? 'Connect to Internet' }}</p>
            </div>

            {{-- Error Display --}}
            @if($error)
                <div id="router-error" class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm text-center error-shake">
                    {{ $error }}
                </div>
            @endif
            @if($errors->any())
                <div id="error-box" class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm text-center error-shake">
                    {{ $errors->first() }}
                </div>
            @endif
            <div id="ajax-error" class="hidden mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm text-center error-shake"></div>
            <div id="ajax-success" class="hidden mb-4 p-3 rounded-xl bg-green-500/15 border border-green-500/30 text-green-300 text-sm text-center slide-in"></div>

            {{-- Tabs --}}
            @if(!empty($pageConfig['show_voucher_field']))
            <div class="flex mb-6 rounded-xl overflow-hidden" style="background: rgba(255,255,255,0.05);">
                <button type="button" onclick="switchTab('login')" id="tab-login" class="flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-active">
                    Login
                </button>
                <button type="button" onclick="switchTab('voucher')" id="tab-voucher" class="flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-inactive">
                    Voucher
                </button>
            </div>
            @endif

            {{-- Login Tab --}}
            <div id="panel-login" class="{{ !empty($pageConfig['show_voucher_field']) ? '' : '' }}">
                {{-- Login method toggle: Username/Password or Phone/PIN --}}
                <div class="flex mb-5 rounded-xl overflow-hidden" style="background: rgba(255,255,255,0.05);">
                    <button type="button" onclick="switchLoginMethod('password')" id="m-password"
                        class="flex-1 py-2 text-xs font-medium transition-all duration-200 tab-active">
                        Username
                    </button>
                    <button type="button" onclick="switchLoginMethod('pin')" id="m-pin"
                        class="flex-1 py-2 text-xs font-medium transition-all duration-200 tab-inactive">
                        Phone / PIN
                    </button>
                </div>

                {{-- Username + Password --}}
                <form id="loginForm" action="{{ route('hotspot.login.submit') }}" method="POST">
                    @csrf
                    <input type="hidden" name="link_login" value="{{ $linkLogin }}">
                    <input type="hidden" name="dst" value="{{ $dst }}">
                    <input type="hidden" name="mac" value="{{ $mac }}">
                    <input type="hidden" name="ip" value="{{ $ip }}">
                    <input type="hidden" name="server" value="{{ $server ?? '' }}">
                    <div class="space-y-4" id="panel-password">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">Username</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                </div>
                                <input type="text" name="username" value="{{ old('username', $username) }}" required
                                    class="glass-input w-full pl-11 pr-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                    placeholder="Enter your username">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                </div>
                                <input type="password" name="password" required
                                    class="glass-input w-full pl-11 pr-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                    placeholder="Enter your password">
                            </div>
                        </div>
                        <button type="submit" id="loginBtn"
                            class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2">
                            <span id="loginText">Connect</span>
                            <div id="loginSpinner" class="spinner"></div>
                            <svg id="loginArrow" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </button>
                    </div>
                </form>

                {{-- Phone + PIN --}}
                <form id="pinForm" action="{{ route('hotspot.phone-login') }}" method="POST" class="hidden">
                    @csrf
                    <input type="hidden" name="link_login" value="{{ $linkLogin }}">
                    <input type="hidden" name="dst" value="{{ $dst }}">
                    <input type="hidden" name="mac" value="{{ $mac }}">
                    <input type="hidden" name="ip" value="{{ $ip }}">
                    <input type="hidden" name="server" value="{{ $server ?? '' }}">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">Phone Number</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                    </svg>
                                </div>
                                <input type="tel" name="phone" value="{{ old('phone') }}" required inputmode="numeric"
                                    pattern="01[0-9]{9}" maxlength="11"
                                    class="glass-input w-full pl-11 pr-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                    placeholder="01XXXXXXXXX">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">PIN</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                </div>
                                <input type="password" name="pin" required maxlength="6" inputmode="numeric"
                                    class="glass-input w-full pl-11 pr-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                    placeholder="4-6 digit PIN">
                            </div>
                        </div>
                        <button type="submit" id="pinBtn"
                            class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2">
                            <span>Connect with PIN</span>
                        </button>
                    </div>
                </form>

                <div class="mt-4 text-center">
                    <a href="{{ route('hotspot.forgot') }}" class="text-xs text-white/50 hover:text-white/80 transition-colors">
                        Forgot PIN? <span style="color: var(--primary);">Reset</span>
                    </a>
                </div>
            </div>

            {{-- Voucher Tab --}}
            @if(!empty($pageConfig['show_voucher_field']))
            <div id="panel-voucher" class="hidden">
                <form id="voucherForm" onsubmit="redeemVoucher(event)">
                    @csrf
                    <input type="hidden" name="mac" value="{{ $mac }}">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1 text-center">Voucher Code</label>
                            <input type="text" name="voucher_code" id="voucher_code" required maxlength="16"
                                class="glass-input w-full px-4 py-4 rounded-xl text-white voucher-input focus:outline-none transition-all duration-200"
                                placeholder="XXXX-XXXX-XXXX">
                        </div>
                        <button type="submit" id="voucherBtn"
                            class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2">
                            <span id="voucherText">Redeem</span>
                            <div id="voucherSpinner" class="spinner"></div>
                            <svg id="voucherIcon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
            @endif

            {{-- Register Link --}}
            @if(!empty($pageConfig['show_register_button']))
            <div class="mt-5 text-center">
                <a href="{{ route('client.register') }}" class="text-sm text-white/50 hover:text-white/80 transition-colors">
                    Don't have an account? <span class="font-medium" style="color: var(--primary);">Register</span>
                </a>
            </div>
            @endif

            {{-- Footer --}}
            <div class="mt-6 text-center">
                <p class="text-xs text-white/30">{{ $pageConfig['footer_text'] ?? 'Powered by Hotspot Manager' }}</p>
            </div>
        </div>

        {{-- Floating particles --}}
        <div class="fixed inset-0 pointer-events-none overflow-hidden -z-10">
            <div class="absolute w-72 h-72 rounded-full opacity-10 blur-3xl" style="background: var(--primary); top: 10%; left: -10%;"></div>
            <div class="absolute w-96 h-96 rounded-full opacity-10 blur-3xl" style="background: var(--secondary); bottom: -10%; right: -15%;"></div>
            <div class="absolute w-48 h-48 rounded-full opacity-5 blur-3xl" style="background: var(--primary); top: 50%; right: 20%;"></div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchLoginMethod(method) {
            const pwBtn = document.getElementById('m-password');
            const pinBtn = document.getElementById('m-pin');
            const pwPanel = document.getElementById('panel-password');
            const pinForm = document.getElementById('pinForm');
            const active = 'flex-1 py-2 text-xs font-medium transition-all duration-200 tab-active';
            const idle = 'flex-1 py-2 text-xs font-medium transition-all duration-200 tab-inactive';

            if (method === 'pin') {
                pinBtn.className = active;
                pwBtn.className = idle;
                pwPanel.classList.add('hidden');
                pinForm.classList.remove('hidden');
            } else {
                pwBtn.className = active;
                pinBtn.className = idle;
                pinForm.classList.add('hidden');
                pwPanel.classList.remove('hidden');
            }
        }

        function switchTab(tab) {            const loginTab = document.getElementById('tab-login');
            const voucherTab = document.getElementById('tab-voucher');
            const loginPanel = document.getElementById('panel-login');
            const voucherPanel = document.getElementById('panel-voucher');

            if (tab === 'login') {
                loginTab.className = 'flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-active';
                voucherTab.className = 'flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-inactive';
                loginPanel.classList.remove('hidden');
                voucherPanel.classList.add('hidden');
            } else {
                voucherTab.className = 'flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-active';
                loginTab.className = 'flex-1 py-2.5 text-sm font-medium transition-all duration-200 tab-inactive';
                voucherPanel.classList.remove('hidden');
                loginPanel.classList.add('hidden');
            }
            clearMessages();
        }

        // Login form loading state
        document.getElementById('loginForm').addEventListener('submit', function() {
            var btn = document.getElementById('loginBtn');
            var text = document.getElementById('loginText');
            var spinner = document.getElementById('loginSpinner');
            var arrow = document.getElementById('loginArrow');
            btn.disabled = true;
            text.textContent = 'Connecting...';
            spinner.style.display = 'block';
            arrow.style.display = 'none';
        });

        // AJAX Voucher Redeem
        function redeemVoucher(e) {
            e.preventDefault();
            clearMessages();

            var form = document.getElementById('voucherForm');
            var btn = document.getElementById('voucherBtn');
            var text = document.getElementById('voucherText');
            var spinner = document.getElementById('voucherSpinner');
            var icon = document.getElementById('voucherIcon');
            var code = document.getElementById('voucher_code').value.trim();

            if (!code) {
                showError('Please enter a voucher code');
                return;
            }

            btn.disabled = true;
            text.textContent = 'Redeeming...';
            spinner.style.display = 'block';
            icon.style.display = 'none';

            var formData = new FormData(form);

            fetch('{{ route("hotspot.voucher") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                if (data.success) {
                    showSuccess(data.message || 'Voucher redeemed! You are now connected.');
                    setTimeout(function() { window.location.reload(); }, 3000);
                } else {
                    showError(data.message || 'Invalid voucher code');
                }
            })
            .catch(function() {
                showError('Network error. Please try again.');
            })
            .finally(function() {
                btn.disabled = false;
                text.textContent = 'Redeem';
                spinner.style.display = 'none';
                icon.style.display = 'block';
            });
        }

        function showError(msg) {
            var box = document.getElementById('ajax-error');
            box.textContent = msg;
            box.classList.remove('hidden');
        }

        function showSuccess(msg) {
            var box = document.getElementById('ajax-success');
            box.textContent = msg;
            box.classList.remove('hidden');
        }

        function clearMessages() {
            document.getElementById('ajax-error').classList.add('hidden');
            document.getElementById('ajax-success').classList.add('hidden');
        }
    </script>
</body>
</html>
