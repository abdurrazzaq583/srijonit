<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Router;
use App\Services\AiAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AiAssistantControllerTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        $this->router = Router::create([
            'admin_id' => $this->admin->id,
            'name' => 'Test Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'online',
        ]);
    }

    public function test_guests_cannot_ask_the_assistant(): void
    {
        $this->postJson(route('admin.ai.ask'), ['question' => 'How many routers are online?'])
            ->assertUnauthorized();
    }

    public function test_it_returns_an_answer(): void
    {
        $assistant = Mockery::mock(AiAssistantService::class);
        $assistant->shouldReceive('ask')
            ->once()
            ->with('How many routers are online?', null)
            ->andReturn([
                'answer' => 'One router is online.',
                'source' => 'heuristic',
                'model' => null,
                'facts' => ['routers' => ['total' => 1]],
            ]);

        $this->swap(AiAssistantService::class, $assistant);

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), ['question' => 'How many routers are online?'])
            ->assertOk()
            ->assertJsonPath('answer', 'One router is online.')
            ->assertJsonPath('source', 'heuristic');
    }

    public function test_it_passes_a_router_the_admin_owns(): void
    {
        $assistant = Mockery::mock(AiAssistantService::class);
        $assistant->shouldReceive('ask')
            ->once()
            ->withArgs(function (string $question, ?Router $router) {
                return $question === 'Is it up?' && $router !== null && $router->id === $this->router->id;
            })
            ->andReturn(['answer' => 'Yes.', 'source' => 'llm', 'model' => 'test', 'facts' => []]);

        $this->swap(AiAssistantService::class, $assistant);

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), ['question' => 'Is it up?', 'router_id' => $this->router->id])
            ->assertOk();
    }

    public function test_it_refuses_a_router_owned_by_another_admin(): void
    {
        $other = Admin::create([
            'username' => 'other',
            'email' => 'other@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Other Admin',
            'role' => 'admin',
        ]);

        $theirRouter = Router::create([
            'admin_id' => $other->id,
            'name' => 'Their Router',
            'ip_address' => '10.10.0.9',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $assistant = Mockery::mock(AiAssistantService::class);
        $assistant->shouldNotReceive('ask');

        $this->swap(AiAssistantService::class, $assistant);

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), ['question' => 'Is it up?', 'router_id' => $theirRouter->id])
            ->assertForbidden();
    }

    public function test_it_requires_a_question(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), [])
            ->assertJsonValidationErrors('question');
    }

    public function test_it_rejects_an_overlong_question(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), ['question' => str_repeat('a', 501)])
            ->assertJsonValidationErrors('question');
    }

    public function test_it_rejects_a_missing_router_id(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.ai.ask'), ['question' => 'Anything wrong?', 'router_id' => 999999])
            ->assertJsonValidationErrors('router_id');
    }

    public function test_the_ai_page_offers_the_assistant_form(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.ai.index'))
            ->assertOk()
            ->assertSee('Ask the assistant')
            ->assertSee(route('admin.ai.ask'), false)
            ->assertSee('Whole platform');
    }

    public function test_a_web_post_renders_the_answer_as_a_flash(): void
    {
        $assistant = Mockery::mock(AiAssistantService::class);
        $assistant->shouldReceive('ask')->once()->andReturn([
            'answer' => 'Two routers are offline.',
            'source' => 'llm',
            'model' => 'gpt-4o-mini',
            'facts' => [],
        ]);

        $this->swap(AiAssistantService::class, $assistant);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.ai.index'))
            ->post(route('admin.ai.ask'), ['question' => 'What is offline?'])
            ->assertRedirect(route('admin.ai.index'))
            ->assertSessionHas('ai_answer');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.ai.index'))
            ->assertOk()
            ->assertSee('Two routers are offline.')
            ->assertSee('Answered by gpt-4o-mini');
    }
}
