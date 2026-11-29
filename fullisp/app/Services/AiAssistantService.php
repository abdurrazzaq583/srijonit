<?php

namespace App\Services;

use App\Models\AiAlert;
use App\Models\Client;
use App\Models\Router;
use App\Services\Ai\AiSettings;
use App\Services\Ai\LlmClient;

/**
 * Answers operator questions about the platform in plain language.
 *
 * The model never queries the database itself. Everything it is allowed to
 * know is assembled here from an explicit field allow-list, which keeps router
 * credentials, client passwords and API keys out of the prompt, and lets the
 * same question be answered by the heuristics alone when no provider is set up.
 */
class AiAssistantService
{
    public function __construct(
        private readonly AiIntelligenceService $intelligence,
        private readonly LlmClient $llm,
        private readonly AiSettings $settings,
    ) {}

    public function isEnabled(): bool
    {
        return $this->settings->assistantEnabled() && $this->llm->isConfigured();
    }

    /**
     * @return array{answer:string,source:string,model:?string,facts:array}
     */
    public function ask(string $question, ?Router $router = null): array
    {
        $facts = $this->groundedContext($router);

        if (! $this->isEnabled()) {
            return [
                'answer' => $this->fallbackAnswer($facts),
                'source' => 'heuristic',
                'model' => null,
                'facts' => $facts,
            ];
        }

        $response = $this->llm->chat([
            [
                'role' => 'system',
                'content' => $this->systemPrompt(),
            ],
            [
                'role' => 'user',
                'content' => "Platform data:\n".json_encode($facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                    ."\n\nQuestion: ".$question,
            ],
        ]);

        if (! $response['ok']) {
            return [
                'answer' => $this->fallbackAnswer($facts),
                'source' => 'heuristic',
                'model' => null,
                'facts' => $facts,
            ];
        }

        return [
            'answer' => $response['content'],
            'source' => 'llm',
            'model' => $response['model'] ?? null,
            'facts' => $facts,
        ];
    }

    /**
     * The only data the model is ever shown. Fields are listed one by one
     * rather than dumped from the models so a new sensitive column cannot
     * silently start leaking.
     */
    public function groundedContext(?Router $router = null): array
    {
        $limits = $this->settings->contextLimits();
        $clientLimit = $limits['clients'];
        $routerLimit = $limits['routers'];
        $alertLimit = $limits['alerts'];

        $routers = Router::query()
            ->when($router, fn ($q) => $q->whereKey($router->id))
            ->orderBy('status')
            ->limit($routerLimit)
            ->get()
            ->map(fn (Router $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'ip_address' => $r->ip_address,
                'status' => $r->status,
                'total_active_users' => $r->total_active_users,
                'last_sync' => optional($r->last_sync)->toDateTimeString(),
            ])
            ->all();

        $clients = Client::query()
            ->with('subscriptions')
            ->orderByDesc('id')
            ->limit($clientLimit)
            ->get()
            ->map(function (Client $c) {
                $services = $c->subscriptions
                    ->map(fn ($s) => [
                        'service_type' => $s->service_type,
                        'status' => $s->status,
                        'is_active' => (bool) $s->is_active,
                        'expires_at' => optional($s->expires_at)->toDateTimeString(),
                    ])
                    ->all();

                return [
                    'id' => $c->id,
                    'username' => $c->username,
                    'status' => $c->status,
                    'is_active' => (bool) $c->is_active,
                    'registered_by' => $c->registered_by,
                    'expires_at' => optional($c->expire_at)->toDateTimeString(),
                    'expired' => $c->isExpired(),
                    'mode' => $this->clientMode($services),
                    'services' => $services,
                ];
            })
            ->all();

        $alerts = AiAlert::query()
            ->orderByDesc('id')
            ->limit($alertLimit)
            ->get()
            ->map(fn (AiAlert $a) => [
                'id' => $a->id,
                'severity' => $a->severity,
                'type' => $a->type,
                'title' => $a->title,
                'message' => $a->message,
                'status' => $a->status,
                'reference' => $a->reference,
                'scope' => $a->scope ?: 'shared',
                'client_id' => $a->client_id,
                'router_id' => $a->router_id,
                'created_at' => optional($a->created_at)->toDateTimeString(),
            ])
            ->all();

        return [
            'summary' => $this->intelligence->healthCheck(),
            'service_modes' => [
                'note' => 'Subscribers and alerts are labelled by service: hotspot, pppoe, shared (both) or unknown.',
                'subscribers' => collect($clients)->countBy('mode')->all(),
                'alerts' => collect($alerts)->countBy('scope')->all(),
            ],
            'routers' => $routers,
            'clients' => $clients,
            'alerts' => $alerts,
        ];
    }

    /**
     * @param  array<int, array{service_type:?string}>  $services
     */
    private function clientMode(array $services): string
    {
        $types = collect($services)
            ->pluck('service_type')
            ->filter()
            ->unique()
            ->values();

        if ($types->count() === 1) {
            return $types->first();
        }

        return $types->count() > 1 ? 'shared' : 'unknown';
    }

    private function systemPrompt(): string
    {
        return implode(' ', [
            'You are the operations assistant for an ISP billing platform that runs two services:',
            'hotspot (WiFi captive portal) and pppoe (wired dial-up).',
            'Answer using only the platform data supplied in the user message.',
            'Every subscriber has a mode (hotspot, pppoe or shared) and every alert has a scope',
            '(hotspot, pppoe or shared); keep the two apart and say which one a question or alert refers to.',
            'If the data does not contain the answer, say so plainly instead of guessing.',
            'Never invent customer records, router addresses or figures.',
            'You cannot run commands or change anything: describe what an operator should do,',
            'but make clear that the action still has to be performed by a human.',
            'Keep answers short and concrete, in the same language as the question.',
        ]);
    }

    /**
     * Deterministic answer used when no provider is configured or the call
     * fails, so the assistant is never simply dead.
     */
    private function fallbackAnswer(array $facts): string
    {
        $summary = $facts['summary'] ?? [];

        $online = collect($facts['routers'] ?? [])->where('status', 'online')->count();
        $totalRouters = count($facts['routers'] ?? []);
        $active = collect($facts['clients'] ?? [])->where('is_active', true)->count();
        $expired = collect($facts['clients'] ?? [])->where('expired', true)->count();
        $alerts = count($facts['alerts'] ?? []);

        $lines = [
            "Routers online: {$online}/{$totalRouters}.",
            "Active subscribers in view: {$active}.",
            "Expired subscribers in view: {$expired}.",
            "Open AI alerts: {$alerts}.",
        ];

        if (is_array($summary) && $summary !== []) {
            $lines[] = 'Health check: '.json_encode($summary, JSON_UNESCAPED_SLASHES);
        }

        $lines[] = 'No AI provider is configured, so this is the raw platform summary.';

        return implode("\n", $lines);
    }
}
