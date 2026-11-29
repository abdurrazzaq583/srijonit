<?php

namespace App\Services\Ai;

use App\Models\Setting;

/**
 * Effective AI configuration.
 *
 * Everything an operator may reasonably change from the admin AI settings
 * screen resolves through here: a value stored in the settings table wins,
 * otherwise config/ai.php answers, and config/ai.php in turn reads the
 * environment. That keeps a fresh install working from .env alone while
 * letting a live ISP switch provider or model without a deploy.
 *
 * Credentials are deliberately absent from that chain. The API key and the
 * machine-facing API token stay environment-only so no secret is ever written
 * to the database or rendered into a form.
 */
class AiSettings
{
    /**
     * Keys the admin screen may change, with the type used to coerce the
     * string value the settings column stores.
     *
     * @var array<string, string>
     */
    public const EDITABLE = [
        'provider' => 'string',
        'model' => 'string',
        'base_url' => 'string',
        'assistant_enabled' => 'boolean',
        'max_tokens' => 'integer',
        'timeout' => 'integer',
        'max_clients_in_context' => 'integer',
        'max_routers_in_context' => 'integer',
        'max_alerts_in_context' => 'integer',
    ];

    /**
     * Effective value for one key: a value stored in the settings table wins,
     * otherwise config/ai.php answers, and config/ai.php in turn reads the
     * environment. The config value is the only fallback, so a deploy-time change
     * to config/ai.php or the environment still takes effect on an install that has
     * never saved that key.
     */
    public function get(string $key): mixed
    {
        $stored = Setting::get('ai_'.$key);

        if ($stored === null || $stored === '') {
            return config('ai.'.$key);
        }

        return match (self::EDITABLE[$key] ?? 'string') {
            'boolean' => filter_var($stored, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $stored,
            default => (string) $stored,
        };
    }

    public function provider(): string
    {
        $provider = trim((string) $this->get('provider'));

        return $provider === '' ? 'none' : $provider;
    }

    public function model(): string
    {
        $model = trim((string) $this->get('model'));

        return $model === '' ? 'gpt-4o-mini' : $model;
    }

    public function baseUrl(): string
    {
        return rtrim(trim((string) $this->get('base_url')), '/');
    }

    public function assistantEnabled(): bool
    {
        return (bool) $this->get('assistant_enabled');
    }

    public function maxTokens(): int
    {
        return max(1, (int) $this->get('max_tokens'));
    }

    public function timeout(): int
    {
        return max(1, (int) $this->get('timeout'));
    }

    /**
     * Caps on how much platform data may enter one prompt.
     */
    public function contextLimits(): array
    {
        return [
            'clients' => max(1, (int) $this->get('max_clients_in_context')),
            'routers' => max(1, (int) $this->get('max_routers_in_context')),
            'alerts' => max(1, (int) $this->get('max_alerts_in_context')),
        ];
    }

    /**
     * Environment-only. Never overridden by, or written to, the settings table.
     */
    public function apiKey(): string
    {
        return (string) config('ai.api_key', '');
    }

    /**
     * Environment-only. Guards the machine-facing routes in routes/api.php.
     */
    public function apiToken(): string
    {
        return (string) config('ai.api_token', '');
    }
}
