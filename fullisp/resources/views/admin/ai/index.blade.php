@extends('layouts.admin')

@section('title', 'AI Intelligence - Hotspot Manager')

@section('content')
<div class="p-6">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">AI Intelligence</h1>
            <p class="text-sm text-gray-500 mt-1">Hotspot watchdog, anomaly & churn detection, bandwidth prediction, router health.</p>
        </div>
        <form action="{{ route('admin.ai.run') }}" method="POST">
            @csrf
            <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-500">
                ▶ Run AI Pass Now
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="p-4 rounded-xl border border-gray-200 bg-white">
            <div class="text-xs text-gray-500">Open Alerts</div>
            <div class="text-2xl font-bold text-gray-900">{{ $alerts->where('status','open')->count() }}</div>
        </div>
        <div class="p-4 rounded-xl border border-gray-200 bg-white">
            <div class="text-xs text-gray-500">Critical / Warning</div>
            <div class="text-2xl font-bold text-amber-600">{{ $alerts->whereIn('severity',['critical','warning'])->count() }}</div>
        </div>
        <div class="p-4 rounded-xl border border-gray-200 bg-white">
            <div class="text-xs text-gray-500">Hotspot Active</div>
            <div class="text-2xl font-bold text-emerald-600">{{ $hsactive->count() }}</div>
        </div>
        <div class="p-4 rounded-xl border border-gray-200 bg-white">
            <div class="text-xs text-gray-500">Routers Tracked</div>
            <div class="text-2xl font-bold text-indigo-600">{{ $routers->count() }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-6">
        {{-- Alerts --}}
        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm text-gray-800 flex items-center justify-between">
                <span>AI Alerts</span>
                <div class="flex gap-1">
                    @foreach(['anomaly','churn','health','traffic'] as $t)
                        <a href="{{ route('admin.ai.index', ['type' => $t]) }}" class="px-2 py-1 rounded-md text-xs bg-gray-100 text-gray-600 hover:bg-blue-600 hover:text-white">{{ $t }}</a>
                    @endforeach
                </div>
            </div>
            <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                @forelse($alerts as $alert)
                    <div class="px-4 py-3 flex items-start gap-3">
                        <span class="mt-1 w-2 h-2 rounded-full flex-shrink-0 {{ $alert->severity === 'critical' ? 'bg-red-500' : ($alert->severity === 'warning' ? 'bg-amber-500' : 'bg-sky-500') }}"></span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-800">{{ $alert->title }}</div>
                            <div class="text-xs text-gray-500">{{ $alert->message }}</div>
                            <div class="text-[11px] text-gray-400 mt-1">
                                {{ $alert->type }} · {{ $alert->created_at->diffForHumans() }}
                                @if($alert->client) · {{ $alert->client->username }} @endif
                                @if($alert->router) · {{ $alert->router->name }} @endif
                            </div>
                        </div>
                        @if($alert->status === 'open')
                            <a href="{{ route('admin.ai.index', ['resolve' => $alert->id]) }}" class="text-xs text-blue-600 whitespace-nowrap hover:underline">Resolve</a>
                        @else
                            <span class="text-xs text-gray-400 whitespace-nowrap">Resolved</span>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-gray-400">No alerts yet. Run the AI pass to scan your network.</div>
                @endforelse
            </div>
        </div>

        {{-- Hotspot Active Sessions --}}
        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm text-gray-800">Live Hotspot Sessions</div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-gray-500 bg-gray-50">
                        <tr>
                            <th class="px-4 py-2">User</th>
                            <th class="px-2 py-2">Address</th>
                            <th class="px-2 py-2">MAC</th>
                            <th class="px-2 py-2">Uptime</th>
                            <th class="px-4 py-2 text-right">Traffic</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($hsactive as $s)
                            <tr>
                                <td class="px-4 py-2 font-medium text-gray-800">{{ $s->username }}</td>
                                <td class="px-2 py-2 text-gray-500 font-mono text-xs">{{ $s->ip_address }}</td>
                                <td class="px-2 py-2 text-gray-500 font-mono text-xs">{{ $s->mac_address }}</td>
                                <td class="px-2 py-2 text-gray-500 text-xs">{{ $s->uptime }}</td>
                                <td class="px-4 py-2 text-right text-gray-500 text-xs">{{ number_format(($s->bytes_in + $s->bytes_out) / 1048576, 1) }} MB</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No active hotspot sessions synced yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Bandwidth prediction / recommendation --}}
    <div class="rounded-xl border border-gray-200 bg-white overflow-hidden mb-6">
        <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm text-gray-800">AI Bandwidth Prediction (per user, last 15 min)</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-gray-500 bg-gray-50">
                    <tr>
                        <th class="px-4 py-2">User</th>
                        <th class="px-2 py-2 text-right">Rate (Mbps)</th>
                        <th class="px-2 py-2 text-right">Traffic</th>
                        <th class="px-4 py-2">AI Suggestion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rates as $rate)
                        @php $cl = \App\Models\Client::find($rate['client_id']); @endphp
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800">{{ $rate['username'] }}</td>
                            <td class="px-2 py-2 text-right font-semibold text-indigo-600">{{ number_format($rate['rate_mbps'], 1) }}</td>
                            <td class="px-2 py-2 text-right text-gray-500 text-xs">{{ number_format($rate['bytes'] / 1048576, 1) }} MB</td>
                            <td class="px-4 py-2 text-xs text-gray-600">{{ $cl && $cl->id ? '' : '' }}{{ $rate['username'] }} @ {{ number_format($rate['rate_mbps'], 1) }} Mbps</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No usage snapshots yet. They are captured when the AI pass runs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Router health --}}
    <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm text-gray-800">Router Health</div>
        <div class="grid md:grid-cols-3 gap-4 p-4">
            @forelse($routers as $router)
                <div class="p-4 rounded-lg border border-gray-200">
                    <div class="flex items-center justify-between">
                        <span class="font-medium text-gray-800">{{ $router->name }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $router->status === 'online' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $router->status }}</span>
                    </div>
                    <div class="mt-2 text-xs text-gray-500 space-y-1">
                        <div class="flex justify-between"><span>CPU</span><span>{{ $router->system_info['cpu-load'] ?? '—' }}%</span></div>
                        <div class="flex justify-between"><span>Uptime</span><span>{{ $router->system_info['uptime'] ?? '—' }}</span></div>
                        <div class="flex justify-between"><span>Last sync</span><span>{{ $router->last_sync?->diffForHumans() ?? '—' }}</span></div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 text-sm text-gray-400">No routers configured.</div>
            @endforelse
        </div>
    </div>

    {{-- Grounded assistant: answers only from the platform facts listed in
         AiAssistantService::groundedContext(), with a heuristic fallback when
         no LLM provider is configured. --}}
    <div class="rounded-xl border border-gray-200 bg-white overflow-hidden mb-6">
        <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm text-gray-800">
            Ask the assistant
            <span class="ml-2 text-xs font-normal text-gray-500">Read-only, grounded in current platform data</span>
        </div>

        <div class="p-4">
            @if ($answer = session('ai_answer'))
                <div class="mb-4 p-3 rounded-lg border border-blue-200 bg-blue-50">
                    <div class="text-xs text-blue-700 font-medium mb-1">
                        {{ $answer['source'] === 'llm' ? 'Answered by '.($answer['model'] ?? 'the model') : 'Heuristic summary (no model configured)' }}
                    </div>
                    <div class="text-sm text-gray-800 whitespace-pre-line">{{ $answer['answer'] }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.ai.ask') }}" class="space-y-3">
                @csrf
                <input type="text" name="question" required minlength="3" maxlength="500" value="{{ old('question') }}"
                       class="w-full px-4 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                       placeholder="e.g. Which routers are offline, and which clients have the highest usage?">

                <div class="flex flex-col sm:flex-row gap-3">
                    <select name="router_id" class="flex-1 px-4 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/40 bg-white">
                        <option value="">Whole platform</option>
                        @foreach ($routers as $router)
                            <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>
                        @endforeach
                    </select>
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-500">
                        Ask
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection