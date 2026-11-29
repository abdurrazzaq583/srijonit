<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Choose Package - Hotspot Manager</title>
    <x-theme-head />
</head>
<body class="min-h-screen bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 flex items-center justify-center px-4 py-8">

    <button type="button" onclick="toggleTheme()" class="fixed top-4 right-4 z-50 p-2.5 rounded-lg bg-gray-800/60 backdrop-blur border border-gray-700/50 text-gray-400 hover:text-white transition-colors" title="Toggle light/dark theme">
        <svg class="w-5 h-5 theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M21.752 15.002A9.753 9.753 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/>
        </svg>
        <svg class="w-5 h-5 theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591 1.591M12 18.75V21m-4.773-4.227-1.591-1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>
        </svg>
    </button>

    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-4xl">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl shadow-2xl shadow-black/20 p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl mb-4 shadow-lg shadow-blue-500/25">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Choose Your Package</h1>
                <p class="text-gray-400 text-sm">Welcome, <span class="text-gray-200 font-medium">{{ $current->full_name ?? $current->username }}</span>. Pick how many users your panel should support to activate your account.</p>
            </div>

            @if (session('warning'))
                <div class="mb-6 rounded-xl border border-yellow-500/30 bg-yellow-500/10 px-4 py-3 text-sm text-yellow-300">
                    {{ session('warning') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.plan.store') }}">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($packages as $package)
                        <label class="group relative cursor-pointer">
                            <input type="radio" name="package_id" value="{{ $package->id }}" class="peer sr-only"
                                @checked((int) old('package_id', $current->package_id ?? 0) === $package->id)>
                            <div class="rounded-2xl border border-gray-700/50 bg-gray-900/40 p-5 transition-all duration-200 peer-checked:border-blue-500 peer-checked:bg-blue-500/10 peer-checked:shadow-lg peer-checked:shadow-blue-500/20 hover:border-gray-600">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-lg font-bold text-white">{{ $package->name }}</span>
                                    <span class="inline-flex items-center rounded-full bg-blue-500/20 px-2 py-0.5 text-[11px] font-semibold text-blue-300 opacity-0 transition-opacity peer-checked:opacity-100">Selected</span>
                                </div>
                                <div class="mb-4">
                                    <span class="text-3xl font-extrabold text-white">{{ number_format((float) $package->price) }}</span>
                                    <span class="text-sm text-gray-400"> TK<span class="text-gray-500">/mo</span></span>
                                </div>
                                <div class="space-y-1.5 text-sm text-gray-300">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                                        <span><span class="font-semibold text-white">{{ number_format($package->user_limit) }}</span> users</span>
                                    </div>
                                    @if ($package->description)
                                        <div class="flex items-center gap-2 text-gray-400">
                                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11.25 11.25l.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                                            <span class="text-xs">{{ $package->description }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>

                @error('package_id')
                    <p class="mt-4 text-sm text-red-400">{{ $message }}</p>
                @enderror

                <div class="mt-8 flex flex-col items-center gap-3">
                    <button type="submit" class="w-full sm:w-auto px-10 py-3 rounded-xl bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold shadow-lg shadow-blue-500/25 hover:from-blue-600 hover:to-purple-700 transition-all">
                        Activate Package
                    </button>
                </div>
            </form>

            <div class="mt-4 text-center">
                <form method="POST" action="{{ route('admin.logout') }}" class="m-0 inline">
                    @csrf
                    <button type="submit" class="text-sm text-gray-400 hover:text-gray-200 transition-colors">Not now — log out</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
