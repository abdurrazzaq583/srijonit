<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connected!</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .checkmark-circle {
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        .checkmark-path {
            stroke-dasharray: 50;
            stroke-dashoffset: 50;
            animation: drawCheck 0.6s 0.4s ease forwards;
        }
        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes drawCheck {
            to { stroke-dashoffset: 0; }
        }
        .fade-up {
            animation: fadeUp 0.6s 0.6s ease forwards;
            opacity: 0;
        }
        @keyframes fadeUp {
            to { opacity: 1; transform: translateY(0); }
            from { opacity: 0; transform: translateY(15px); }
        }
        .pulse-ring {
            animation: pulseRing 2s ease-out infinite;
        }
        @keyframes pulseRing {
            0% { transform: scale(1); opacity: 0.4; }
            100% { transform: scale(1.8); opacity: 0; }
        }
    </style>
</head>
<body class="bg-gray-950 min-h-screen flex items-center justify-center p-4">
    <div class="text-center max-w-sm">
        <div class="relative inline-block mb-8">
            <div class="absolute inset-0 rounded-full pulse-ring" style="background: linear-gradient(135deg, #22c55e, #10b981);"></div>
            <svg class="checkmark-circle relative w-28 h-28" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="45" fill="none" stroke="url(#grad)" stroke-width="4" opacity="0.2"/>
                <circle cx="50" cy="50" r="45" fill="none" stroke="url(#grad)" stroke-width="4"/>
                <path class="checkmark-path" d="M30 52 L44 66 L70 38" fill="none" stroke="#22c55e" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                <defs>
                    <linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" style="stop-color:#22c55e"/>
                        <stop offset="100%" style="stop-color:#10b981"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>

        <h1 class="text-3xl font-bold text-white mb-2 fade-up" style="animation-delay: 0.7s;">Connected!</h1>
        <p class="text-gray-400 mb-3 fade-up" style="animation-delay: 0.8s;">You are now connected to the internet.</p>

        @if(!empty($username))
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 border border-white/10 mb-6 fade-up" style="animation-delay: 0.9s;">
            <svg class="w-4 h-4 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
            <span class="text-sm text-gray-300">{{ $username }}</span>
        </div>
        @endif

        <p class="text-xs text-gray-600 fade-up" id="countdown" style="animation-delay: 1s;">This window will close automatically in <span class="font-medium text-gray-400">5</span> seconds</p>
    </div>

    <script>
        var seconds = 5;
        var el = document.getElementById('countdown');
        var timer = setInterval(function() {
            seconds--;
            if (seconds <= 0) {
                clearInterval(timer);
                window.close();
                document.body.innerHTML = '<div class="text-center text-gray-500"><p>This window can be closed manually.</p></div>';
                return;
            }
            el.innerHTML = 'This window will close automatically in <span class="font-medium text-gray-400">' + seconds + '</span> seconds';
        }, 1000);
    </script>
</body>
</html>
