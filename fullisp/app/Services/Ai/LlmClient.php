<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Minimal client for any OpenAI-compatible chat-completions endpoint.
 */
class LlmClient
{
    public function __construct(private readonly AiSettings $settings) {}

    public function isConfigured(): bool
    {
        $provider = strtolower($this->settings->provider());

        if ($provider === '' || $provider === 'none') {
            return false;
        }

        // Local runtimes such as Ollama need no credential at all.
        if ($this->isLocalEndpoint()) {
            return true;
        }

        return $this->settings->apiKey() !== '';
    }

    public function isLocalEndpoint(): bool
    {
        $host = parse_url($this->settings->baseUrl(), PHP_URL_HOST) ?: '';

        return in_array($host, ['127.0.0.1', 'localhost', '::1', 'host.docker.internal'], true);
    }

    /**
     * @param  array<int,array{role:string,content:string}>  $messages
     * @return array{ok:bool,content?:string,error?:string,model?:string}
     */
    public function chat(array $messages, ?int $maxTokens = null): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'No AI provider is configured.'];
        }

        $payload = [
            'model' => $this->settings->model(),
            'messages' => $messages,
            'max_tokens' => $maxTokens ?? $this->settings->maxTokens(),
            'temperature' => 0.2,
        ];

        $request = Http::timeout($this->settings->timeout())
            ->withHeader('Accept', 'application/json');

        if (! $this->isLocalEndpoint() && $this->settings->apiKey() !== '') {
            $request = $request->withToken($this->settings->apiKey());
        }

        try {
            $response = $request->post(
                $this->settings->baseUrl().'/chat/completions',
                $payload
            );
        } catch (ConnectionException $e) {
            Log::warning('AI provider unreachable: '.$e->getMessage());

            return ['ok' => false, 'error' => 'AI provider is unreachable.'];
        }

        if ($response->failed()) {
            Log::warning('AI provider returned '.$response->status().': '.$response->body());

            return ['ok' => false, 'error' => 'AI provider returned HTTP '.$response->status().'.'];
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            return ['ok' => false, 'error' => 'AI provider returned an empty response.'];
        }

        return [
            'ok' => true,
            'content' => trim($content),
            'model' => $response->json('model') ?? $payload['model'],
        ];
    }
}
