<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\HotspotService;
use App\Services\PppoeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ClientCredentialWarningTest extends TestCase
{
    use RefreshDatabase;

    private function actingClient(): Client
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
            'name' => 'Test Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $package = Package::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'name' => 'Base 5 Mbps',
            'price' => 500,
            'type' => 'monthly',
            'duration_value' => 30,
        ]);

        $client = Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'is_active' => true,
        ]);

        Subscription::create([
            'client_id' => $client->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin');

        return $client;
    }

    /**
     * The router is not reachable in a test, so the provisioning call is
     * stubbed. The branch under test is what happens after it succeeds.
     */
    private function stubSuccessfulRouter(): void
    {
        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')->andReturn(
            ['success' => true, 'message' => 'ok']
        );
        $this->app->instance(HotspotService::class, $hotspot);

        $pppoe = Mockery::mock(PppoeService::class);
        $pppoe->shouldReceive('provision')->andReturn(
            ['success' => true, 'message' => 'ok', 'username' => 'c0001', 'password' => 'secret1234', 'profile' => 'default']
        );
        $this->app->instance(PppoeService::class, $pppoe);
    }

    public function test_reissue_warns_that_radius_was_skipped_when_disabled(): void
    {
        config(['radius.enabled' => false]);

        $this->stubSuccessfulRouter();
        $client = $this->actingClient();

        $response = $this->post(route('admin.clients.reissuePassword', $client->id), ['password' => 'newpass123']);

        $response->assertSessionHas('warning');
    }

    public function test_reissue_does_not_warn_when_radius_is_enabled(): void
    {
        config(['radius.enabled' => true]);

        $this->stubSuccessfulRouter();
        $client = $this->actingClient();

        $response = $this->post(route('admin.clients.reissuePassword', $client->id), ['password' => 'newpass123']);

        $response->assertSessionHasNoErrors();
        $this->assertNull(session('warning'));
    }
}
