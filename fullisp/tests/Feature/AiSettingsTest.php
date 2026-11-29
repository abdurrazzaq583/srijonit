<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use App\Services\Ai\AiSettings;
use App\Services\Ai\LlmClient;
use App\Services\AiIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function thresholds(array $overrides = []): array
    {
        return array_merge([
            'hotspot_device_limit' => 2,
            'pppoe_device_limit' => 1,
            'churn_score_threshold' => 50,
            'router_cpu_threshold' => 90,
            'router_stale_minutes' => 30,
            'dedupe_minutes' => 60,
            'bandwidth_burst_mbps' => 100,
            'window_minutes' => 15,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function provider(array $overrides = []): array
    {
        return array_merge([
            'provider' => 'none',
            'model' => 'gpt-4o-mini',
            'base_url' => 'https://api.openai.com/v1',
            'max_tokens' => 2000,
            'timeout' => 30,
            'max_clients_in_context' => 25,
            'max_routers_in_context' => 20,
            'max_alerts_in_context' => 20,
        ], $overrides);
    }

    public function test_the_settings_page_lists_every_threshold_with_its_default(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->get(route('admin.settings.ai'));

        $response->assertOk();

        foreach (array_keys(config('ai.thresholds')) as $key) {
            $response->assertSee('thresholds['.$key.']', false);
        }
    }

    public function test_the_settings_page_exposes_every_provider_field(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->get(route('admin.settings.ai'));

        $response->assertOk();

        foreach (array_keys(AiSettings::EDITABLE) as $key) {
            $response->assertSee('name="'.$key.'"', false);
        }
    }

    public function test_saved_thresholds_override_the_configured_default(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds([
                'hotspot_device_limit' => 4,
                'churn_score_threshold' => 30,
                'bandwidth_burst_mbps' => 250,
            ]),
            ...$this->provider(),
        ])->assertRedirect(route('admin.settings.ai'));

        $intelligence = app(AiIntelligenceService::class);

        $this->assertSame(4, $intelligence->threshold('hotspot_device_limit'));
        $this->assertSame(30, $intelligence->threshold('churn_score_threshold'));
        $this->assertSame(250, $intelligence->threshold('bandwidth_burst_mbps'));

        // Still readable through the generic settings accessor the engine uses.
        $this->assertSame(4, (int) Setting::get('ai_hotspot_device_limit'));
    }

    public function test_saved_provider_settings_take_effect_without_a_deploy(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds(),
            ...$this->provider([
                'provider' => 'openai',
                'model' => 'gpt-4o',
                'base_url' => 'https://gateway.example.com/v1/',
                'assistant_enabled' => '1',
                'max_tokens' => 4000,
                'timeout' => 90,
                'max_clients_in_context' => 5,
                'max_routers_in_context' => 6,
                'max_alerts_in_context' => 7,
            ]),
        ])->assertRedirect(route('admin.settings.ai'));

        $settings = app(AiSettings::class);

        $this->assertSame('openai', $settings->provider());
        $this->assertSame('gpt-4o', $settings->model());
        // A trailing slash would double up when the chat path is appended.
        $this->assertSame('https://gateway.example.com/v1', $settings->baseUrl());
        $this->assertTrue($settings->assistantEnabled());
        $this->assertSame(4000, $settings->maxTokens());
        $this->assertSame(90, $settings->timeout());
        $this->assertSame(['clients' => 5, 'routers' => 6, 'alerts' => 7], $settings->contextLimits());

        // The page now reports the stored values rather than the environment.
        $this->get(route('admin.settings.ai'))
            ->assertOk()
            ->assertSee('gpt-4o', false)
            ->assertSee('https://gateway.example.com/v1', false);
    }

    public function test_provider_settings_fall_back_to_the_environment(): void
    {
        $settings = app(AiSettings::class);

        $this->assertSame(config('ai.provider'), $settings->provider());
        $this->assertSame(config('ai.model'), $settings->model());
        $this->assertSame((int) config('ai.max_tokens'), $settings->maxTokens());
        $this->assertSame((int) config('ai.timeout'), $settings->timeout());
    }

    public function test_turning_the_assistant_off_is_persisted(): void
    {
        $this->actingAs($this->admin(), 'admin');

        Setting::set('ai_assistant_enabled', '1', 'ai');
        $this->assertTrue(app(AiSettings::class)->assistantEnabled());

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds(),
            ...$this->provider(),
        ])->assertRedirect(route('admin.settings.ai'));

        $this->assertFalse(app(AiSettings::class)->assistantEnabled());
        $this->assertSame('0', (string) Setting::get('ai_assistant_enabled'));
    }

    public function test_a_local_endpoint_needs_no_api_key(): void
    {
        Setting::set('ai_provider', 'ollama', 'ai');
        Setting::set('ai_base_url', 'http://localhost:11434/v1', 'ai');

        $llm = app(LlmClient::class);

        $this->assertTrue($llm->isLocalEndpoint());
        $this->assertTrue($llm->isConfigured());
    }

    public function test_a_remote_provider_without_a_key_is_not_configured(): void
    {
        Setting::set('ai_provider', 'openai', 'ai');

        $this->assertFalse(app(LlmClient::class)->isLocalEndpoint());
        $this->assertFalse(app(LlmClient::class)->isConfigured());
    }

    public function test_the_api_key_and_token_can_never_be_stored_from_the_admin_screen(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds(),
            ...$this->provider(),
            'api_key' => 'sk-should-never-be-stored',
            'api_token' => 'machine-token-should-never-be-stored',
        ])->assertRedirect(route('admin.settings.ai'));

        $this->assertNull(Setting::get('ai_api_key'));
        $this->assertNull(Setting::get('ai_api_token'));

        $this->get(route('admin.settings.ai'))
            ->assertOk()
            ->assertDontSee('name="api_key"', false)
            ->assertDontSee('name="api_token"', false)
            ->assertDontSee('sk-should-never-be-stored', false);
    }

    public function test_a_threshold_is_required_and_must_be_a_positive_number(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => ['hotspot_device_limit' => 0],
            ...$this->provider(),
        ])->assertSessionHasErrors('thresholds.hotspot_device_limit');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => [],
            ...$this->provider(),
        ])->assertSessionHasErrors('thresholds.pppoe_device_limit');
    }

    public function test_the_provider_fields_are_validated(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds(),
            ...$this->provider(['base_url' => 'not-a-url', 'timeout' => 5000, 'max_tokens' => 0]),
        ])->assertSessionHasErrors(['base_url', 'timeout', 'max_tokens']);

        $this->post(route('admin.settings.ai.update'), [
            'thresholds' => $this->thresholds(),
            ...$this->provider(['model' => '']),
        ])->assertSessionHasErrors('model');
    }

    public function test_a_threshold_never_falls_below_one(): void
    {
        Setting::set('ai_router_cpu_threshold', 0, 'ai');

        $this->assertSame(1, app(AiIntelligenceService::class)->threshold('router_cpu_threshold'));
    }

    public function test_the_settings_page_requires_an_admin(): void
    {
        $this->get(route('admin.settings.ai'))->assertRedirect();
    }
}
