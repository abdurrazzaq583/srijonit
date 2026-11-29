<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.07);
        }
        .glass-input {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }
        select.glass-input {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1rem;
            padding-right: 2.5rem;
        }
        select.glass-input option { background: #1e293b; color: white; }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -5px #6366f1;
        }
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            transition: all 0.3s ease;
        }
        .btn-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px -5px #ef4444;
        }
        .package-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.07);
            transition: all 0.25s ease;
        }
        .package-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(99, 102, 241, 0.3);
            transform: translateY(-2px);
        }
        .package-card.selected {
            background: rgba(99, 102, 241, 0.1);
            border-color: rgba(99, 102, 241, 0.5);
        }
        .spinner {
            border: 3px solid rgba(255, 255, 255, 0.2);
            border-top: 3px solid white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            animation: spin 0.8s linear infinite;
            display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .table-scroll::-webkit-scrollbar { height: 4px; }
        .table-scroll::-webkit-scrollbar-track { background: rgba(255,255,255,0.03); border-radius: 4px; }
        .table-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }
        .fade-in { animation: fadeIn 0.4s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="min-h-screen" style="background: linear-gradient(135deg, #0f172a 0%, #1a1040 50%, #0f172a 100%);">
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute w-[600px] h-[600px] rounded-full blur-3xl opacity-[0.04] bg-indigo-500 -top-[300px] -left-[200px]"></div>
        <div class="absolute w-[500px] h-[500px] rounded-full blur-3xl opacity-[0.04] bg-purple-500 -bottom-[250px] -right-[150px]"></div>
    </div>

    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    {{-- Header --}}
    <header class="glass border-b border-white/5 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.394 9.393c5.857-5.858 15.355-5.858 21.213 0" />
                    </svg>
                </div>
                <span class="text-white font-bold text-lg">WiFi Portal</span>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-400 hidden sm:inline">{{ $client->username ?? '' }}</span>
                <form action="{{ route('client.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-400 hover:text-white hover:bg-white/10 transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-6 relative z-10">

        {{-- Stats Row --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="glass rounded-2xl p-4">
                <p class="text-xs text-gray-500 mb-1.5">Status</p>
                @php
                    $isActive = isset($client) && $client->is_active;
                @endphp
                @if($isActive)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-500/15 text-green-400 text-xs font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-500/15 text-red-400 text-xs font-medium">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                        Inactive
                    </span>
                @endif
            </div>

            <div class="glass rounded-2xl p-4">
                <p class="text-xs text-gray-500 mb-1.5">Balance</p>
                <p class="text-xl font-bold text-white">৳{{ number_format($client->balance ?? 0, 2) }}</p>
            </div>

            <div class="glass rounded-2xl p-4">
                <p class="text-xs text-gray-500 mb-1.5">Expires</p>
                <p class="text-sm font-semibold text-white">{{ $client->expire_date ? \Carbon\Carbon::parse($client->expire_date)->format('d M Y') : 'N/A' }}</p>
            </div>

            <div class="glass rounded-2xl p-4">
                <p class="text-xs text-gray-500 mb-1.5">Package</p>
                <p class="text-sm font-semibold text-white">{{ $client->package->name ?? 'None' }}</p>
            </div>
        </div>

        {{-- Recharge Section --}}
        <div class="glass rounded-2xl p-5">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                </svg>
                Recharge
            </h2>
            <form id="rechargeForm" onsubmit="submitRecharge(event)">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1.5 ml-1">Amount (৳)</label>
                        <input type="number" name="amount" id="recharge-amount" required min="1" step="0.01"
                            class="glass-input w-full px-4 py-2.5 rounded-xl text-white text-sm placeholder-gray-500 focus:outline-none"
                            placeholder="Enter amount">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1.5 ml-1">Method</label>
                        <select name="method" id="recharge-method" required class="glass-input w-full px-4 py-2.5 rounded-xl text-white text-sm focus:outline-none">
                            <option value="" disabled selected>Select method</option>
                            <option value="bkash">bKash</option>
                            <option value="rocket">Rocket</option>
                            <option value="nagad">Nagad</option>
                            <option value="dgepay">DGE Pay</option>
                            <option value="eps">EPS</option>
                            <option value="paystation">PayStation</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1.5 ml-1">Phone Number</label>
                        <input type="text" name="phone" id="recharge-phone" required
                            class="glass-input w-full px-4 py-2.5 rounded-xl text-white text-sm placeholder-gray-500 focus:outline-none"
                            placeholder="01XXXXXXXXX">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" id="rechargeBtn"
                            class="btn-primary w-full py-2.5 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2">
                            <span id="rechargeText">Recharge</span>
                            <div id="rechargeSpinner" class="spinner"></div>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Buy Package --}}
        <div class="glass rounded-2xl p-5">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                Buy Package
            </h2>

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-400 text-sm text-center">
                    {{ session('error') }}
                </div>
            @endif

            @if(isset($packages) && count($packages) > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">
                    @foreach($packages as $pkg)
                        <div class="package-card rounded-xl p-4 cursor-pointer" onclick="selectPackage({{ $pkg->id }}, {{ $pkg->price }}, this)" data-id="{{ $pkg->id }}">
                            <div class="flex items-start justify-between mb-2">
                                <h3 class="text-white font-semibold text-sm">{{ $pkg->name }}</h3>
                                <span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-400 text-xs font-medium">{{ $pkg->duration_days }}d</span>
                            </div>
                            <p class="text-xl font-bold text-white mb-1">৳{{ number_format($pkg->price, 2) }}</p>
                            <div class="text-xs text-gray-500 space-y-0.5">
                                @if(!empty($pkg->speed_up))
                                    <p>Speed: {{ $pkg->speed_up }} Mbps</p>
                                @endif
                                @if(!empty($pkg->data_limit))
                                    <p>Data: {{ $pkg->data_limit }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <form id="purchaseForm" onsubmit="submitPurchase(event)">
                    @csrf
                    <input type="hidden" name="package_id" id="selected-package-id">
                    <div class="flex flex-col sm:flex-row items-start sm:items-end gap-3">
                        <div class="flex-1 w-full">
                            <label class="block text-xs text-gray-400 mb-1.5 ml-1">Payment Method</label>
                            <select name="method" id="purchase-method" required class="glass-input w-full px-4 py-2.5 rounded-xl text-white text-sm focus:outline-none">
                                <option value="" disabled selected>Select method</option>
                                <option value="balance">Balance</option>
                                <option value="bkash">bKash</option>
                                <option value="rocket">Rocket</option>
                                <option value="nagad">Nagad</option>
                                <option value="dgepay">DGE Pay</option>
                                <option value="eps">EPS</option>
                                <option value="paystation">PayStation</option>
                            </select>
                        </div>
                        <div class="flex-1 w-full sm:flex-none">
                            <button type="submit" id="purchaseBtn"
                                class="btn-primary w-full sm:w-auto px-8 py-2.5 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2">
                                <span id="purchaseText">Buy Now</span>
                                <div id="purchaseSpinner" class="spinner"></div>
                            </button>
                        </div>
                    </div>
                </form>
            @else
                <div class="text-center py-8">
                    <svg class="w-12 h-12 mx-auto text-gray-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                    <p class="text-gray-500 text-sm">No packages available</p>
                </div>
            @endif
        </div>

        {{-- Transaction History --}}
        <div class="glass rounded-2xl p-5">
            <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Transactions
            </h2>

            @if(isset($transactions) && count($transactions) > 0)
                <div class="overflow-x-auto table-scroll rounded-xl">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-white/5">
                                <th class="text-xs font-medium text-gray-500 pb-3 pr-4">Date</th>
                                <th class="text-xs font-medium text-gray-500 pb-3 pr-4">Type</th>
                                <th class="text-xs font-medium text-gray-500 pb-3 pr-4">Amount</th>
                                <th class="text-xs font-medium text-gray-500 pb-3 pr-4">Method</th>
                                <th class="text-xs font-medium text-gray-500 pb-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $tx)
                                <tr class="border-b border-white/5 last:border-0">
                                    <td class="py-3 pr-4 text-xs text-gray-400">{{ \Carbon\Carbon::parse($tx->created_at)->format('d M, H:i') }}</td>
                                    <td class="py-3 pr-4">
                                        <span class="text-xs font-medium {{ $tx->type === 'recharge' ? 'text-green-400' : 'text-indigo-400' }}">
                                            {{ ucfirst($tx->type ?? 'unknown') }}
                                        </span>
                                    </td>
                                    <td class="py-3 pr-4 text-sm font-semibold text-white">
                                        @if(($tx->type ?? '') === 'recharge') +@endif৳{{ number_format(abs($tx->amount ?? 0), 2) }}
                                    </td>
                                    <td class="py-3 pr-4 text-xs text-gray-400">{{ $tx->method ?? '-' }}</td>
                                    <td class="py-3">
                                        @php $status = $tx->status ?? 'pending'; @endphp
                                        @if($status === 'approved' || $status === 'completed')
                                            <span class="px-2 py-0.5 rounded-full bg-green-500/15 text-green-400 text-xs">Approved</span>
                                        @elseif($status === 'rejected')
                                            <span class="px-2 py-0.5 rounded-full bg-red-500/15 text-red-400 text-xs">Rejected</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-yellow-500/15 text-yellow-400 text-xs">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8">
                    <svg class="w-12 h-12 mx-auto text-gray-600 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <p class="text-gray-500 text-sm">No transactions yet</p>
                </div>
            @endif
        </div>
    </main>

    <script>
        // Toast notification
        function showToast(message, type) {
            var container = document.getElementById('toast-container');
            var colors = type === 'success'
                ? 'bg-green-500/20 border-green-500/30 text-green-400'
                : 'bg-red-500/20 border-red-500/30 text-red-400';
            var toast = document.createElement('div');
            toast.className = 'px-4 py-3 rounded-xl border backdrop-blur-lg text-sm font-medium shadow-xl fade-in ' + colors;
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(function() { toast.remove(); }, 3000);
        }

        // Recharge
        function submitRecharge(e) {
            e.preventDefault();
            var btn = document.getElementById('rechargeBtn');
            var text = document.getElementById('rechargeText');
            var spinner = document.getElementById('rechargeSpinner');
            btn.disabled = true;
            text.textContent = 'Submitting...';
            spinner.style.display = 'block';

            var formData = new FormData(document.getElementById('rechargeForm'));

            fetch('{{ route("client.recharge.post") }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }
                showToast(data.message || 'Recharge submitted!', data.success ? 'success' : 'error');
                if (data.success) {
                    document.getElementById('rechargeForm').reset();
                    setTimeout(function() { location.reload(); }, 1500);
                }
            })
            .catch(function() { showToast('Network error', 'error'); })
            .finally(function() {
                btn.disabled = false;
                text.textContent = 'Recharge';
                spinner.style.display = 'none';
            });
        }

        // Select package
        function selectPackage(id, price, el) {
            document.querySelectorAll('.package-card').forEach(function(c) { c.classList.remove('selected'); });
            el.classList.add('selected');
            document.getElementById('selected-package-id').value = id;
        }

        // Purchase package
        function submitPurchase(e) {
            e.preventDefault();
            var packageId = document.getElementById('selected-package-id').value;
            if (!packageId) { showToast('Please select a package first', 'error'); return; }

            var btn = document.getElementById('purchaseBtn');
            var text = document.getElementById('purchaseText');
            var spinner = document.getElementById('purchaseSpinner');
            btn.disabled = true;
            text.textContent = 'Processing...';
            spinner.style.display = 'block';

            var formData = new FormData(document.getElementById('purchaseForm'));

            fetch('{{ route("client.purchase.post") }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }
                showToast(data.message || 'Purchase submitted!', data.success ? 'success' : 'error');
                if (data.success) {
                    setTimeout(function() { location.reload(); }, 1500);
                }
            })
            .catch(function() { showToast('Network error', 'error'); })
            .finally(function() {
                btn.disabled = false;
                text.textContent = 'Buy Now';
                spinner.style.display = 'none';
            });
        }
    </script>
</body>
</html>
