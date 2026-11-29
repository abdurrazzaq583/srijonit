<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Router;
use App\Services\Ai\LlmClient;
use App\Services\AiAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.provider' => 'openai',
            'ai.model' => 'gpt-4o-mini',
            'ai.api_key' => 'sk-test-key',
            'ai.base_url' => 'https://api.openai.com/v1',
            'ai.assistant_enabled' => true,
        ]);
    }

    private function seedPlatform(): Client
    {
        $admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        $router = Router::create([
            'admin_id' => $admin->id,
            'name' => 'Core Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api-user',
            'password' => 'router-secret-123',
            'status' => 'online',
            'total_active_users' => 12,
        ]);

        return Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => bcrypt('client-secret-456'),
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'is_active' => true,
        ]);
    }

    public function test_it_answers_using_the_configured_provider(): void
    {
        $this->seedPlatform();

        Http::fake([
            '*' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [['message' => ['content' => 'Core Router is online with 12 active users.']]],
            ]),
        ]);

        $result = app(AiAssistantService::class)->ask('How is the core router doing?');

        $this->assertSame('llm', $result['source']);
        $this->assertSame('gpt-4o-mini', $result['model']);
        $this->assertStringContainsString('Core Router is online', $result['answer']);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions');
    }

    public function test_credentials_never_reach_the_model(): void
    {
        $this->seedPlatform();

        Http::fake(['*' => Http::response([
            'model' => 'gpt-4o-mini',
            'choices' => [['message' => ['content' => 'ok']]],
        ])]);

        app(AiAssistantService::class)->ask('anything');

        Http::assertSent(function (Request $request) {
            $body = $request->body();

            foreach (['router-secret-123', 'client-secret-456', 'api-user', 'sk-test-key'] as $secret) {
                if (str_contains($body, $secret)) {
                    $this->fail("Prompt leaked [{$secret}].");
                }
            }

            return true;
        });
    }

    public function test_it_falls_back_to_heuristics_when_no_provider_is_set(): void
    {
        $this->seedPlatform();

        config(['ai.provider' => 'none']);

        Http::fake();

        $result = app(AiAssistantService::class)->ask('status?');

        $this->assertSame('heuristic', $result['source']);
        $this->assertStringContainsString('Routers online: 1/1', $result['answer']);
        $this->assertStringContainsString('Active subscribers in view: 1', $result['answer']);

        Http::assertNothingSent();
    }

    public function test_it_falls_back_when_the_provider_errors(): void
    {
        $this->seedPlatform();

        Http::fake(['*' => Http::response(['error' => 'overloaded'], 503)]);

        $result = app(AiAssistantService::class)->ask('status?');

        $this->assertSame('heuristic', $result['source']);
        $this->assertStringContainsString('Routers online', $result['answer']);
    }

    public function test_a_disabled_assistant_never_calls_the_provider(): void
    {
        $this->seedPlatform();

        config(['ai.assistant_enabled' => false]);

        Http::fake();

        $result = app(AiAssistantService::class)->ask('status?');

        $this->assertSame('heuristic', $result['source']);
        Http::assertNothingSent();
    }

    public function test_grounded_context_is_capped(): void
    {
        $client = $this->seedPlatform();

        config(['ai.max_clients_in_context' => 1]);

        Client::query()->delete();

        for ($i = 0; $i < 5; $i++) {
            Client::create([
                'admin_id' => $client->admin_id,
                'client_id' => 'C-'.$i,
                'username' => 'extra'.$i,
                'password' => 'x',
                'full_name' => 'Extra '.$i,
                'registered_by' => 'admin',
                'status' => 'active',
            ]);
        }

        $facts = app(AiAssistantService::class)->groundedContext();

        $this->assertCount(1, $facts['clients']);
    }

    public function test_local_providers_do_not_require_an_api_key(): void
    {
        config(['ai.base_url' => 'http://localhost:11434/v1', 'ai.api_key' => null]);

        $this->assertTrue(app(LlmClient::class)->isConfigured());

        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'from ollama']]],
        ])]);

        $result = app(LlmClient::class)->chat([['role' => 'user', 'content' => 'hi']]);

        $this->assertTrue($result['ok']);
        $this->assertSame('from ollama', $result['content']);
    }
}
