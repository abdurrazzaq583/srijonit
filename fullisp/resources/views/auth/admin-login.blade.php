<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - Hotspot Manager</title>
    <x-theme-head />
</head>
<body class="flex min-h-dvh items-center justify-center bg-base-200 px-4">

    <div class="fixed right-4 top-4 z-50">
        <x-theme-toggle />
    </div>

    <div class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -left-40 -top-40 h-96 w-96 rounded-full bg-primary/15 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 h-96 w-96 rounded-full bg-secondary/15 blur-3xl"></div>
        <div class="absolute left-1/2 top-1/2 h-[600px] w-[600px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary/5 blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-md" x-data="{ show: false }" x-init="$nextTick(() => show = true)">
        <section
            x-show="show"
            x-transition:enter="transition ease-out duration-500"
            x-transition:enter-start="opacity-0 translate-y-8 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            class="card border border-base-300/70 bg-base-100/90 p-8 shadow-2xl backdrop-blur-xl"
        >
            <div class="mb-8 text-center">
                <div class="mb-4 inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-primary text-primary-content shadow-lg">
                    <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.55a11 11 0 0 1 14.08 0"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M1.42 9a16 16 0 0 1 21.16 0"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
                        <line x1="12" y1="20" x2="12.01" y2="20"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold">Hotspot Manager</h1>
                <p class="mt-1 text-sm text-base-content/60">Sign in to your admin account</p>
            </div>

            @if ($errors->any())
                <div class="mb-6">
                    <x-alert type="error" soft>{{ $errors->first() }}</x-alert>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
                @csrf

                <x-field label="Username or Email">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                            <svg class="h-5 w-5 text-base-content/40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <x-input type="text" name="username" value="{{ old('username') }}" required autofocus placeholder="Enter your username" autocomplete="username" class="pl-11" />
                    </div>
                </x-field>

                <x-field label="Password">
                    <div class="relative" x-data="{ showPassword: false }">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                            <svg class="h-5 w-5 text-base-content/40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <x-input type="password" x-bind:type="showPassword ? 'text' : 'password'" name="password" required placeholder="Enter your password" autocomplete="current-password" class="pl-11 pr-12" />
                        <button type="button" @click="showPassword = !showPassword" class="btn btn-ghost btn-xs absolute inset-y-0 right-0 my-auto mr-1.5" aria-label="Show password">
                            <svg x-show="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </div>
                </x-field>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="label cursor-pointer gap-2 p-0">
                        <input type="checkbox" name="remember" class="checkbox checkbox-sm" />
                        <span class="label-text">Remember me</span>
                    </label>
                    <a href="{{ route('admin.forgot-password') }}" class="link link-primary text-sm font-medium">Forgot password?</a>
                </div>

                <x-btn type="submit" block class="mt-2 h-11 font-semibold">Sign In</x-btn>
            </form>
        </section>

        <p class="mt-6 text-center text-sm text-base-content/60">
            New ISP?
            <a href="{{ route('admin.register') }}" class="link link-primary font-medium">Register your provider account</a>
        </p>

        <p class="mt-4 text-center text-xs text-base-content/40">MikroTik Hotspot Management System</p>
    </div>
</body>
</html>
