<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Reset PIN</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
        .bg-mesh {
            background-color: #0f172a;
            background-image:
                radial-gradient(at 20% 20%, rgba(59, 130, 246, 0.2) 0px, transparent 50%),
                radial-gradient(at 80% 10%, rgba(139, 92, 246, 0.2) 0px, transparent 50%),
                radial-gradient(at 50% 80%, rgba(59, 130, 246, 0.1) 0px, transparent 50%);
        }
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .slide-in { animation: slideIn 0.3s ease-out; }
        .wifi-wave {
            animation: wave 2s ease-in-out infinite;
        }
        .wifi-wave:nth-child(2) { animation-delay: 0.3s; }
        .wifi-wave:nth-child(3) { animation-delay: 0.6s; }
        @keyframes wave {
            0%, 100% { opacity: 0.3; transform: scale(0.8); }
            50% { opacity: 1; transform: scale(1); }
        }
    </style>
</head>
<body class="bg-mesh min-h-screen flex items-center justify-center p-4" style="--primary: #3b82f6; --secondary: #8b5cf6;">

    <div class="w-full max-w-md">
        <div class="glass rounded-3xl p-8 shadow-2xl">

            <div class="flex justify-center mb-6">
                <div class="relative">
                    <div class="w-20 h-20 rounded-2xl flex items-center justify-center" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
                        <svg class="w-10 h-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </div>
                    <div class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-green-400 border-2 border-white/20 flex items-center justify-center">
                        <div class="w-2 h-2 rounded-full bg-white wifi-wave"></div>
                    </div>
                </div>
            </div>

            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-white mb-1">Reset PIN</h1>
                <p class="text-sm text-white/60">Recover your WiFi account access</p>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm text-center error-shake">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-green-500/15 border border-green-500/30 text-green-300 text-sm text-center slide-in">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 text-sm text-center error-shake">
                    {{ $errors->first() }}
                </div>
            @endif

            @if($demoMode && session('hotspot_forgot_demo_otp'))
                <div class="mb-4 p-3 rounded-xl bg-yellow-500/15 border border-yellow-500/30 text-yellow-300 text-sm text-center">
                    Demo OTP: <strong class="tracking-widest">{{ session('hotspot_forgot_demo_otp') }}</strong>
                </div>
            @endif

            @if($step === 'phone')
                <form action="{{ route('hotspot.forgot.phone') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">Phone Number</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                    <svg class="w-5 h-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                    </svg>
                                </div>
                                <input type="tel" name="phone" required inputmode="numeric" pattern="01[0-9]{9}"
                                    class="glass-input w-full pl-11 pr-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                    placeholder="01XXXXXXXXX">
                            </div>
                        </div>
                        <button type="submit" class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm">
                            Send OTP
                        </button>
                    </div>
                </form>

            @elseif($step === 'otp')
                <form action="{{ route('hotspot.forgot.otp') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1 text-center">Enter the 6-digit OTP sent to {{ $phone }}</label>
                            <input type="text" name="code" required inputmode="numeric" maxlength="6"
                                class="glass-input w-full px-4 py-4 rounded-xl text-white text-center tracking-[0.3em] text-xl focus:outline-none transition-all duration-200"
                                placeholder="______">
                        </div>
                        <button type="submit" class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm">
                            Verify OTP
                        </button>
                    </div>
                </form>

            @else
                <form action="{{ route('hotspot.forgot.confirm') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">New PIN</label>
                            <input type="password" name="pin" required inputmode="numeric" maxlength="6"
                                class="glass-input w-full px-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                placeholder="4-6 digit PIN">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-white/70 mb-1.5 ml-1">Confirm PIN</label>
                            <input type="password" name="pin_confirmation" required inputmode="numeric" maxlength="6"
                                class="glass-input w-full px-4 py-3 rounded-xl text-white text-sm placeholder-white/30 focus:outline-none transition-all duration-200"
                                placeholder="Re-enter new PIN">
                        </div>
                        <button type="submit" class="gradient-btn w-full py-3 rounded-xl text-white font-semibold text-sm">
                            Save New PIN
                        </button>
                    </div>
                </form>
            @endif

            <div class="mt-5 text-center space-y-2">
                <a href="{{ route('hotspot.login') }}" class="block text-sm text-white/50 hover:text-white/80 transition-colors">
                    Back to <span style="color: var(--primary);">Login</span>
                </a>
                @if($phone)
                    <form action="{{ route('hotspot.forgot.reset') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs text-white/30 hover:text-white/60 transition-colors underline">Start over</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</body>
</html>