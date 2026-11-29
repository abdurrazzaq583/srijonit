@extends('layouts.admin')

@section('title', 'AI Intelligence - Hotspot Manager')

@section('content')
    <div class="p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white">AI Intelligence Settings</h1>
                <p class="text-sm text-gray-400 mt-1">
                    Detection limits for the hotspot and PPPoE watchdog, plus the optional assistant provider.
                    Every rule below applies to both services.
                </p>
            </div>
            <a href="{{ route('admin.ai.index') }}"
               class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                Open AI Dashboard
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

        <form action="{{ route('admin.settings.ai.update') }}" method="POST">
            @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-gray-800 rounded-xl border border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-white mb-1">Detection Thresholds</h2>
                <p class="text-xs text-gray-400 mb-5">
                    Changes take effect on the next AI pass. Defaults ship with the software and are shown for reference.
                </p>

                <div class="space-y-4">
                    @foreach($thresholds as $key => $threshold)
                        <div class="p-4 rounded-xl bg-gray-700/50 border border-gray-600">
                            <label for="threshold-{{ $key }}" class="block text-sm font-medium text-white mb-1">
                                {{ $threshold['label'] }}
                            </label>

                            @if($threshold['hint'])
                                <p class="text-xs text-gray-400 mb-3">{{ $threshold['hint'] }}</p>
                            @endif

                            <div class="flex items-center gap-3">
                                <input id="threshold-{{ $key }}"
                                       type="number"
                                       name="thresholds[{{ $key }}]"
                                       value="{{ old('thresholds.'.$key, $threshold['value']) }}"
                                       min="1"
                                       required
                                       class="w-32 px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                                <span class="text-xs text-gray-500">
                                    default {{ $threshold['default'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-1">Assistant Provider</h2>
                    <p class="text-xs text-gray-400 mb-5">
                        Any OpenAI-compatible chat endpoint works, including Ollama and LM Studio.
                    </p>

                    <div class="space-y-4">
                        <div>
                            <label for="ai-provider" class="block text-sm font-medium text-white mb-1">Provider</label>
                            <input id="ai-provider"
                                   type="text"
                                   name="provider"
                                   value="{{ old('provider', $provider['name']) }}"
                                   required
                                   class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Use <span class="font-mono">none</span> to stay fully offline.</p>
                        </div>

                        <div>
                            <label for="ai-model" class="block text-sm font-medium text-white mb-1">Model</label>
                            <input id="ai-model"
                                   type="text"
                                   name="model"
                                   value="{{ old('model', $provider['model']) }}"
                                   required
                                   class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="ai-base-url" class="block text-sm font-medium text-white mb-1">Base URL</label>
                            <input id="ai-base-url"
                                   type="url"
                                   name="base_url"
                                   value="{{ old('base_url', $provider['base_url']) }}"
                                   required
                                   class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                        </div>

                        <div class="flex items-center justify-between p-3 rounded-xl bg-gray-700/50 border border-gray-600">
                            <label for="ai-assistant-enabled" class="text-sm font-medium text-white">
                                Enable AI assistant
                            </label>
                            <input id="ai-assistant-enabled"
                                   type="checkbox"
                                   name="assistant_enabled"
                                   value="1"
                                   @checked(old('assistant_enabled', $provider['assistant_enabled']))
                                   class="w-4 h-4 rounded border-gray-600 bg-gray-900/50 text-blue-600 focus:ring-blue-500">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="ai-max-tokens" class="block text-sm font-medium text-white mb-1">Max tokens</label>
                                <input id="ai-max-tokens"
                                       type="number"
                                       name="max_tokens"
                                       value="{{ old('max_tokens', $provider['max_tokens']) }}"
                                       min="1"
                                       required
                                       class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="ai-timeout" class="block text-sm font-medium text-white mb-1">Timeout (s)</label>
                                <input id="ai-timeout"
                                       type="number"
                                       name="timeout"
                                       value="{{ old('timeout', $provider['timeout']) }}"
                                       min="1"
                                       required
                                       class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                            </div>
                        </div>

                        <div>
                            <p class="block text-sm font-medium text-white mb-2">Context caps</p>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach([
                                    'max_clients_in_context' => ['Clients', $provider['limits']['clients']],
                                    'max_routers_in_context' => ['Routers', $provider['limits']['routers']],
                                    'max_alerts_in_context' => ['Alerts', $provider['limits']['alerts']],
                                ] as $limitKey => [$limitLabel, $limitValue])
                                    <div>
                                        <label for="ai-{{ $limitKey }}" class="block text-xs text-gray-400 mb-1">
                                            {{ $limitLabel }}
                                        </label>
                                        <input id="ai-{{ $limitKey }}"
                                               type="number"
                                               name="{{ $limitKey }}"
                                               value="{{ old($limitKey, $limitValue) }}"
                                               min="1"
                                               required
                                               class="w-full px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-500 mt-2">
                                Limits how much platform data may enter one prompt, so a broad question cannot
                                turn into a full database dump leaving the network.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">Status</h2>

                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">Assistant</span>
                            @if($provider['configured'] && $provider['assistant_enabled'])
                                <span class="px-2 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-medium">Active</span>
                            @else
                                <span class="px-2 py-1 rounded-full bg-amber-500/10 text-amber-400 text-xs font-medium">Heuristic only</span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">Endpoint</span>
                            <span class="text-xs {{ $provider['local_endpoint'] ? 'text-blue-400' : 'text-gray-500' }}">
                                {{ $provider['local_endpoint'] ? 'local' : 'remote' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">API key</span>
                            <span class="text-xs {{ $provider['api_key_set'] ? 'text-emerald-400' : 'text-gray-500' }}">
                                {{ $provider['api_key_set'] ? 'set' : 'not set' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-400">API token</span>
                            <span class="text-xs {{ $provider['api_token_set'] ? 'text-emerald-400' : 'text-gray-500' }}">
                                {{ $provider['api_token_set'] ? 'set' : 'not set' }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 mt-5 leading-relaxed">
                        The API key and API token stay in <span class="font-mono">.env</span> and are never shown or
                        stored here. A local endpoint such as
                        <span class="font-mono">http://localhost:11434/v1</span> needs no key at all. Detection,
                        churn scoring and router health always run, with or without a model.
                    </p>
                </div>

                <div class="bg-gray-800 rounded-xl border border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-white mb-3">How alerts are filed</h2>
                    <ul class="text-xs text-gray-400 space-y-2 leading-relaxed">
                        <li><span class="text-white font-medium">hotspot</span> &mdash; raised against a subscriber on the WiFi captive portal.</li>
                        <li><span class="text-white font-medium">pppoe</span> &mdash; raised against a subscriber on a wired line.</li>
                        <li><span class="text-white font-medium">shared</span> &mdash; router health and bandwidth, plus subscribers running both services.</li>
                    </ul>
                    <p class="text-xs text-gray-500 mt-3">
                        Each alert screen shows only the scopes that belong to it, so a PPPoE subscriber is no longer
                        reported on the hotspot page.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium transition-colors">
                Save AI Settings
            </button>
        </div>
        </form>
    </div>
@endsection