<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Router;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouterAuthModeFormTest extends TestCase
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
     * @return array<string, mixed>
     */
    private function radiusPayload(array $overrides = []): array
    {
        return array_merge([
            'auth_mode' => 'radius',
            'name' => 'Branch Router',
            'ip_address' => '139.162.18.11',
            'radius_secret' => 'a-strong-shared-secret',
            'radius_port' => 1812,
            'accounting_port' => 1813,
        ], $overrides);
    }

    public function test_a_radius_mode_router_is_created_from_the_nas_client_settings(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->post(route('admin.routers.store'), $this->radiusPayload());

        $response->assertRedirect(route('admin.routers.index'));
        $response->assertSessionHasNoErrors();

        $router = Router::firstOrFail();

        $this->assertSame('Branch Router', $router->name);
        $this->assertSame('139.162.18.11', $router->ip_address);
        $this->assertSame('a-strong-shared-secret', $router->radius_secret);
        $this->assertSame(1812, (int) $router->radius_port);
        $this->assertSame(1813, (int) $router->accounting_port);
        $this->assertSame('radius', $router->auth_mode);
    }

    public function test_the_advanced_radius_settings_are_optional(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->post(route('admin.routers.store'), $this->radiusPayload([
            'name' => 'Minimal Router',
        ]));

        $response->assertSessionHasNoErrors();

        $router = Router::where('name', 'Minimal Router')->firstOrFail();

        $this->assertNull($router->radius_server);
        $this->assertNull($router->coa_port);
        $this->assertNull($router->interim_interval);
        $this->assertNull($router->username);
        $this->assertNull($router->password);

        // The column default is what the reachability probe falls back to.
        $this->assertSame('8728', $router->api_port);
    }

    public function test_the_advanced_radius_settings_are_stored_when_given(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->post(route('admin.routers.store'), $this->radiusPayload([
            'radius_server' => 'radius.example.com',
            'coa_port' => 1813,
            'username' => 'radius-billing',
            'password' => 'api-secret',
            'interim_interval' => '00:05:00',
        ]));

        $response->assertSessionHasNoErrors();

        $router = Router::firstOrFail();

        $this->assertSame('radius.example.com', $router->radius_server);
        $this->assertSame(1813, (int) $router->coa_port);
        $this->assertSame('radius-billing', $router->username);
        $this->assertSame('api-secret', $router->password);
        $this->assertSame('00:05:00', $router->interim_interval);
    }

    public function test_the_interim_interval_must_use_the_routeros_time_format(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->post(route('admin.routers.store'), $this->radiusPayload([
            'interim_interval' => '5 minutes',
        ]));

        $response->assertSessionHasErrors('interim_interval');
        $this->assertSame(0, Router::count());
    }

    public function test_radius_mode_requires_the_shared_secret(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $payload = $this->radiusPayload();
        unset($payload['radius_secret']);

        $response = $this->post(route('admin.routers.store'), $payload);

        $response->assertSessionHasErrors('radius_secret');
        $this->assertSame(0, Router::count());
    }

    public function test_api_mode_still_requires_its_login_credentials(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $response = $this->post(route('admin.routers.store'), [
            'auth_mode' => 'api',
            'name' => 'API Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
        ]);

        $response->assertSessionHasErrors(['username', 'password']);
        $this->assertSame(0, Router::count());
    }

    public function test_editing_a_radius_router_keeps_the_stored_ports(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $router = Router::create([
            'name' => 'Branch Router',
            'ip_address' => '139.162.18.11',
            'auth_mode' => 'radius',
            'radius_secret' => 'a-strong-shared-secret',
            'radius_port' => 1812,
            'accounting_port' => 1813,
        ]);

        $response = $this->put(route('admin.routers.update', $router->id), $this->radiusPayload([
            'name' => 'Branch Router Renamed',
            'coa_port' => 1813,
            'interim_interval' => '00:05:00',
        ]));

        $response->assertRedirect(route('admin.routers.show', $router->id));
        $response->assertSessionHasNoErrors();

        $router->refresh();

        $this->assertSame('Branch Router Renamed', $router->name);
        $this->assertSame(1812, (int) $router->radius_port);
        $this->assertSame(1813, (int) $router->accounting_port);
        $this->assertSame(1813, (int) $router->coa_port);
        $this->assertSame('00:05:00', $router->interim_interval);
        $this->assertNull($router->username);
    }

    public function test_editing_an_api_router_keeps_the_stored_password_when_the_field_is_left_blank(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $router = Router::create([
            'name' => 'API Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'auth_mode' => 'api',
            'username' => 'api-user',
            'password' => 'stored-secret',
        ]);

        $response = $this->put(route('admin.routers.update', $router->id), [
            'auth_mode' => 'api',
            'name' => 'API Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api-user',
            'password' => '',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame('stored-secret', $router->fresh()->password);
    }

    public function test_the_two_radius_ports_are_mandatory(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.routers.store'), $this->radiusPayload(['radius_port' => null]))
            ->assertSessionHasErrors('radius_port');

        $this->post(route('admin.routers.store'), $this->radiusPayload(['accounting_port' => null]))
            ->assertSessionHasErrors('accounting_port');

        $this->assertSame(0, Router::count());
    }

    public function test_the_radius_form_covers_the_nas_settings_and_carries_no_api_fields(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->withSession(['app_mode' => 'radius'])
            ->get(route('admin.routers.create'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="ip_address"', false)
            ->assertSee('name="radius_secret"', false)
            ->assertSee('name="radius_port"', false)
            ->assertSee('name="accounting_port"', false)
            ->assertSee('name="radius_server"', false)
            ->assertSee('name="coa_port"', false)
            ->assertSee('name="interim_interval"', false)
            ->assertDontSee('name="api_port"', false)
            ->assertDontSee('name="username"', false)
            ->assertDontSee('name="password"', false)
            ->assertDontSee('name="location"', false);
    }

    public function test_the_api_form_keeps_its_login_fields(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->withSession(['app_mode' => 'api'])
            ->get(route('admin.routers.create'))
            ->assertOk()
            ->assertSee('name="api_port"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('name="radius_server"', false);
    }
}
