<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Register - Hotspot Manager</title>
    <x-theme-head />
</head>
<body class="min-h-screen bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 flex items-center justify-center px-4 py-8">

    <button type="button" onclick="toggleTheme()" class="fixed top-4 right-4 z-50 p-2.5 rounded-lg bg-gray-800/60 backdrop-blur border border-gray-700/50 text-gray-400 hover:text-white transition-colors" title="Toggle light/dark theme">
        <svg class="w-5 h-5 theme-icon-moon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/>
        </svg>
        <svg class="w-5 h-5 theme-icon-sun" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/>
        </svg>
    </button>

    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-blue-500/5 rounded-full blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-lg" x-data="{ show: false }" x-init="$nextTick(() => show = true)">
        <div
            x-show="show"
            x-transition:enter="transition ease-out duration-500"
            x-transition:enter-start="opacity-0 translate-y-8 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl shadow-2xl shadow-black/20 p-8"
        >
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl mb-4 shadow-lg shadow-blue-500/25">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
                        <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
                        <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
                        <line x1="12" y1="20" x2="12.01" y2="20"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white">Register Your ISP</h1>
                <p class="text-gray-400 text-sm mt-1">Create a provider account to manage your hotspot</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-500/10 border border-red-500/30 rounded-xl">
                    <p class="text-sm text-red-400 mb-1">Please fix the following:</p>
                    <ul class="list-disc list-inside text-sm text-red-400 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.register.submit') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-gray-300 mb-1.5">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required autofocus placeholder="Your name"
                            class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                    </div>
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-300 mb-1.5">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" required placeholder="Login username"
                            class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="you@isp.com"
                        class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-300 mb-1.5">Phone</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required placeholder="Contact number"
                        class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                </div>

                <div>
                    <label for="address" class="block text-sm font-medium text-gray-300 mb-1.5">Address</label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}" required placeholder="Service area / office address"
                        class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                </div>

                @php
                    use App\Services\RegionService;
                    $regions = app(RegionService::class);
                    $divisions = $regions->divisions();
                    $oldDivision = old('division');
                    $oldDistrict = old('district');
                    $oldThana = old('thana');
                @endphp

                <div class="space-y-4">
                    <div>
                        <label for="division" class="block text-sm font-medium text-gray-300 mb-1.5">Division</label>
                        <select id="division" name="division" required
                            class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                            <option value="" class="bg-gray-900 text-gray-400">Select Division</option>
                            @foreach ($divisions as $d)
                                <option value="{{ $d['name'] }}" data-id="{{ $d['id'] }}" @selected($oldDivision === $d['name'])>
                                    {{ $d['bn_name'] }} ({{ $d['name'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="district" class="block text-sm font-medium text-gray-300 mb-1.5">District</label>
                            <select id="district" name="district" required
                                class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                                <option value="" class="bg-gray-900 text-gray-400">Select District</option>
                            </select>
                        </div>
                        <div>
                            <label for="thana" class="block text-sm font-medium text-gray-300 mb-1.5">Thana / Upazila</label>
                            <select id="thana" name="thana"
                                class="w-full px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                                <option value="" class="bg-gray-900 text-gray-400">Select Thana / Upazila</option>
                            </select>
                        </div>
                    </div>
                </div>

                @php $oldServices = collect(old('services', []))->map(fn ($s) => (string) $s)->all(); @endphp
                <div x-data="{ services: {{ json_encode($oldServices) }} }" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1.5">Services <span class="text-gray-500 font-normal">(choose one, two or all three)</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach (config('saas.services', []) as $key => $label)
                                <label class="flex items-center gap-3 px-4 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl cursor-pointer hover:border-blue-500/50 transition-colors">
                                    <input type="checkbox" name="services[]" value="{{ $key }}"
                                        x-model="services"
                                        @checked(in_array($key, $oldServices, true))
                                        class="w-4 h-4 rounded border-gray-600 bg-gray-900 text-blue-500 focus:ring-blue-500/50 focus:ring-offset-0">
                                    <span class="text-sm text-gray-300">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-sm font-medium text-gray-300 mb-1.5">Password</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required placeholder="At least 6 characters"
                            class="w-full px-4 pr-12 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                        <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-500 hover:text-gray-300">
                            <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak>
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div x-data="{ showPassword: false }">
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-300 mb-1.5">Confirm Password</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required placeholder="Repeat password"
                            class="w-full px-4 pr-12 py-3 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all duration-200">
                        <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-500 hover:text-gray-300">
                            <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak>
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/25 transition-all duration-200 transform hover:scale-[1.02] active:scale-[0.98]"
                >
                    Create Account
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 mt-6">
                Already have an account?
                <a href="{{ route('admin.login') }}" class="text-blue-400 hover:text-blue-300 font-medium">Sign in</a>
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const divisionSelect = document.getElementById('division');
            const districtSelect = document.getElementById('district');
            const thanaSelect = document.getElementById('thana');
            const districtsUrl = @json(route('admin.regions.districts'));
            const upazilasUrl = @json(route('admin.regions.upazilas'));
            const oldDistrict = @json($oldDistrict);
            const oldThana = @json($oldThana);

            function renderOptions(select, items, selectedValue) {
                select.innerHTML = '<option value="" class="bg-gray-900 text-gray-400">Select</option>';
                items.forEach(function (item) {
                    const opt = document.createElement('option');
                    opt.value = item.name;
                    opt.dataset.id = item.id;
                    opt.textContent = item.bn_name + ' (' + item.name + ')';
                    if (selectedValue && selectedValue === item.name) {
                        opt.selected = true;
                    }
                    select.appendChild(opt);
                });
            }

            async function loadDistricts(divisionId, selectedValue) {
                if (!divisionId) {
                    districtSelect.innerHTML = '<option value="" class="bg-gray-900 text-gray-400">Select District</option>';
                    thanaSelect.innerHTML = '<option value="" class="bg-gray-900 text-gray-400">Select Thana / Upazila</option>';
                    return;
                }
                const res = await fetch(districtsUrl + '?division_id=' + encodeURIComponent(divisionId));
                const list = await res.json();
                renderOptions(districtSelect, list, selectedValue);
                thanaSelect.innerHTML = '<option value="" class="bg-gray-900 text-gray-400">Select Thana / Upazila</option>';
            }

            async function loadUpazilas(districtId, selectedValue) {
                if (!districtId) {
                    thanaSelect.innerHTML = '<option value="" class="bg-gray-900 text-gray-400">Select Thana / Upazila</option>';
                    return;
                }
                const res = await fetch(upazilasUrl + '?district_id=' + encodeURIComponent(districtId));
                const list = await res.json();
                renderOptions(thanaSelect, list, selectedValue);
            }

            divisionSelect.addEventListener('change', function () {
                const selected = divisionSelect.selectedOptions[0];
                loadDistricts(selected ? selected.dataset.id : null, null);
            });

            districtSelect.addEventListener('change', function () {
                const selected = districtSelect.selectedOptions[0];
                loadUpazilas(selected ? selected.dataset.id : null, null);
            });

            if (divisionSelect.value) {
                const selected = divisionSelect.selectedOptions[0];
                loadDistricts(selected ? selected.dataset.id : null, oldDistrict).then(function () {
                    if (districtSelect.value) {
                        const dsel = districtSelect.selectedOptions[0];
                        loadUpazilas(dsel ? dsel.dataset.id : null, oldThana);
                    }
                });
            }
        });
    </script>
</body>
</html>
