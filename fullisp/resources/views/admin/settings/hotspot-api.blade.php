@extends('layouts.admin')

@section('title', 'Hotspot API (Login by HTTP) - Hotspot Manager')

@section('content')
    <div class="p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white">Hotspot API &mdash; Login by HTTP</h1>
                <p class="text-sm text-gray-400 mt-1">
                    MikroTik-এর login page থেকে username/password এখানে POST হবে, billing Accept/Reject উত্তর দেবে।
                </p>
            </div>
            <a href="{{ route('admin.settings.index') }}"
               class="px-4 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white text-sm font-medium transition-colors">
                Back to Settings
            </a>
        </div>

        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-sm">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-400 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                {{-- Endpoint --}}
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-white">Endpoint</h2>
                        <span class="text-[10px] font-bold px-2 py-1 rounded-lg
                            {{ $enabled && $token !== ''
                                ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30'
                                : 'bg-amber-500/15 text-amber-400 border border-amber-500/30' }}">
                            {{ $enabled && $token !== '' ? 'ACTIVE' : 'NOT READY' }}
                        </span>
                    </div>

                    <label class="block text-xs text-gray-400 mb-1.5">Auth URL (POST)</label>
                    <div class="flex gap-2 mb-4">
                        <input type="text" readonly value="{{ $endpoint }}"
                               id="endpointUrl"
                               class="flex-1 bg-gray-900/60 border border-gray-600 rounded-lg px-3 py-2 text-emerald-300 font-mono text-xs focus:outline-none">
                        <button type="button" onclick="copyValue('endpointUrl', this)"
                                class="px-3 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white text-xs">Copy</button>
                    </div>

                    <label class="block text-xs text-gray-400 mb-1.5">Router key (token)</label>
                    <div class="flex gap-2">
                        <input type="password" readonly value="{{ $token }}" id="tokenValue"
                               class="flex-1 bg-gray-900/60 border border-gray-600 rounded-lg px-3 py-2 text-amber-300 font-mono text-xs focus:outline-none">
                        <button type="button" onclick="toggleToken()"
                                class="px-3 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white text-xs">Show</button>
                        <button type="button" onclick="copyValue('tokenValue', this)"
                                class="px-3 py-2 rounded-lg bg-gray-700 hover:bg-gray-600 text-white text-xs">Copy</button>
                    </div>

                    @if($token === '')
                        <p class="text-xs text-amber-400 mt-2">
                            কোনো token সেট নেই, তাই endpoint বন্ধ (503)। নিচের “Rotate key” চাপলে একটা তৈরি হবে।
                        </p>
                    @else
                        <p class="text-xs text-gray-500 mt-2">
                            এই key login page-এ বসানো থাকে, তাই client এটি দেখতে পায়। এটি router চেনার key &mdash; admin password নয়।
                        </p>
                    @endif

                    <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-gray-700/40 border border-gray-600">
                            <div class="text-gray-400">Mode</div>
                            <div class="text-white font-semibold mt-0.5">{{ strtoupper($mode) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-gray-700/40 border border-gray-600">
                            <div class="text-gray-400">Default format</div>
                            <div class="text-white font-semibold mt-0.5">{{ strtoupper($format) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-gray-700/40 border border-gray-600">
                            <div class="text-gray-400">Rate limit</div>
                            <div class="text-white font-semibold mt-0.5">180 / min</div>
                        </div>
                    </div>
                </div>

                {{-- Settings --}}
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-1">Grant mode</h2>
                    <p class="text-xs text-gray-400 mb-5">
                        Billing “Accept” বলার পরে credential কোথায় লেখা হবে সেটাই ঠিক করে।
                    </p>

                    <form action="{{ route('admin.settings.hotspotApi.update') }}" method="POST">
                        @csrf

                        <label class="flex items-center justify-between p-4 rounded-xl bg-gray-700/50 border border-gray-600 cursor-pointer mb-4">
                            <div>
                                <div class="text-sm font-medium text-white">Enable Hotspot API</div>
                                <div class="text-xs text-gray-400">বন্ধ থাকলে endpoint সব request-এ 503 দেবে।</div>
                            </div>
                            <input type="checkbox" name="enabled" value="1" @checked($enabled)
                                   class="h-5 w-5 text-blue-500 rounded">
                        </label>

                        <div class="space-y-2 mb-5">
                            @foreach([
                                'auto' => ['Auto', 'Router RADIUS ব্যবহার করলে radcheck, নাহলে MikroTik API দিয়ে local user.'],
                                'radius' => ['RADIUS only', 'সবসময় radcheck/radgroupreply-এ লেখা হবে (use-radius=yes router-এর জন্য).'],
                                'api' => ['MikroTik API only', 'সবসময় router-এর local hotspot user বানানো হবে (API login লাগবে).'],
                            ] as $value => [$label, $hint])
                                <label class="flex items-start gap-3 p-3 rounded-xl bg-gray-700/40 border border-gray-600 cursor-pointer">
                                    <input type="radio" name="mode" value="{{ $value }}" @checked($mode === $value)
                                           class="mt-0.5 text-blue-500">
                                    <span>
                                        <span class="block text-sm text-white font-medium">{{ $label }}</span>
                                        <span class="block text-xs text-gray-400">{{ $hint }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                            Save Settings
                        </button>
                    </form>
                </div>

                {{-- Test --}}
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-1">Test a login</h2>
                    <p class="text-xs text-gray-400 mb-5">একজন client-এর username/password দিয়ে endpoint সরাসরি পরীক্ষা করুন।</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                        <input id="testUser" type="text" placeholder="username / voucher"
                               class="bg-gray-900/60 border border-gray-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-blue-500">
                        <input id="testPass" type="text" placeholder="password / PIN"
                               class="bg-gray-900/60 border border-gray-600 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-blue-500">
                    </div>
                    <button type="button" onclick="runTest()"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-medium">
                        Send test request
                    </button>

                    <pre id="testResult" class="mt-4 hidden p-4 rounded-xl bg-gray-900 border border-gray-700 text-xs font-mono text-gray-300 whitespace-pre-wrap"></pre>
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">Router key</h2>
                    <form action="{{ route('admin.settings.hotspotApi.token') }}" method="POST"
                          onsubmit="return confirm('নতুন key বানালে পুরোনো login.html আর কাজ করবে না। চালিয়ে যাবেন?');">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-sm font-medium">
                            Rotate key
                        </button>
                    </form>
                    <p class="text-xs text-gray-500 mt-3">
                        Rotate করার পর প্রতিটি router-এ login.html আবার আপলোড করতে হবে।
                    </p>
                </div>

                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">login.html</h2>
                    <a href="{{ route('admin.settings.hotspotApi.loginPage') }}"
                       class="block text-center w-full px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium">
                        Download login.html
                    </a>
                    <p class="text-xs text-gray-500 mt-3">
                        endpoint আর key বসানো আছে। RouterOS-এ Files &rarr; <code class="text-gray-400">hotspot/</code> এ আপলোড করুন।
                    </p>
                </div>

                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-sm font-semibold text-white mb-3">কীভাবে কাজ করে</h2>
                    <ol class="text-xs text-gray-400 space-y-2 list-decimal pl-4">
                        <li>Client login form-এ username/password দেয়।</li>
                        <li>Form billing-এর <code class="text-gray-300">/api/hotspot/auth</code>-এ POST হয়।</li>
                        <li>Billing DB-তে যাচাই করে Accept/Reject দেয়।</li>
                        <li>Accept হলে credential RADIUS-এ বা router-এ লেখা হয়।</li>
                        <li>Browser আবার router-এর login URL-এ ফেরত যায়, router login শেষ করে।</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- MikroTik steps --}}
        <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-white mb-1">MikroTik সাইড</h2>
            <p class="text-xs text-gray-400 mb-5">
                RouterOS-এ সরাসরি “external URL-এ credential পাঠাও” অপশন নেই। তাই দুটো পথ: (A) RADIUS &mdash; সবচেয়ে নির্ভরযোগ্য,
                (B) custom login.html &mdash; billing-এ POST করে ফেরত আসে। নিচে দুটোই দেওয়া।
            </p>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div>
                    <h3 class="text-sm font-semibold text-emerald-400 mb-2">A) RADIUS (recommended)</h3>
                    <pre class="p-4 rounded-xl bg-gray-900 border border-gray-700 text-[11px] leading-relaxed font-mono text-gray-300 overflow-x-auto">/radius
add service=hotspot address=&lt;RADIUS-IP&gt; secret=&lt;SECRET&gt; \
    authentication-port=1812 accounting-port=1813

/ip hotspot profile
set [find name=hsprof1] use-radius=yes login-by=http-pap,cookie

/ip hotspot walled-garden
add dst-host={{ parse_url($endpoint, PHP_URL_HOST) }} action=allow</pre>
                    <p class="text-xs text-gray-500 mt-2">
                        RADIUS চালু থাকলে mode <b>radius</b> বা <b>auto</b> রাখুন।
                    </p>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-indigo-400 mb-2">B) Custom login.html</h3>
                    <pre class="p-4 rounded-xl bg-gray-900 border border-gray-700 text-[11px] leading-relaxed font-mono text-gray-300 overflow-x-auto"># login.html আপলোড করার পর
/ip hotspot profile
set [find name=hsprof1] login-by=http-chap,cookie

/ip hotspot walled-garden
add dst-host={{ parse_url($endpoint, PHP_URL_HOST) }} action=allow</pre>
                    <p class="text-xs text-gray-500 mt-2">
                        এই mode-এ router-এর API login অবশ্যই দিন, নাহলে local user বসানো যাবে না।
                    </p>
                </div>
            </div>

            <div class="mt-5 p-4 rounded-xl bg-blue-500/10 border border-blue-500/30">
                <p class="text-xs text-blue-300">
                    <b>curl দিয়ে টেস্ট:</b>
                </p>
                <pre class="mt-2 p-3 rounded-lg bg-gray-900 border border-gray-700 text-[11px] font-mono text-gray-300 overflow-x-auto">curl -X POST "{{ $endpoint }}" \
  -d "token={{ $token }}" \
  -d "username=USER" -d "password=PASS" -d "format=text"</pre>
            </div>
        </div>
    </div>

    <script>
        function copyValue(id, button) {
            const el = document.getElementById(id);
            const text = el.value;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
            const original = button.textContent;
            button.textContent = 'Copied';
            setTimeout(() => button.textContent = original, 1200);
        }

        function toggleToken() {
            const el = document.getElementById('tokenValue');
            el.type = el.type === 'password' ? 'text' : 'password';
        }

        async function runTest() {
            const box = document.getElementById('testResult');
            const body = new URLSearchParams({
                token: @json($token),
                username: document.getElementById('testUser').value,
                password: document.getElementById('testPass').value,
                format: 'text',
            });

            box.classList.remove('hidden');
            box.textContent = 'Sending...';

            try {
                const response = await fetch(@json($endpoint), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                });
                const text = await response.text();
                box.textContent = 'HTTP ' + response.status + '\n\n' + text;
            } catch (error) {
                box.textContent = 'Request failed: ' + error.message;
            }
        }
    </script>
@endsection
