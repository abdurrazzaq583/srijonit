<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\ServiceSwitch;
use App\Models\Subscription;
use App\Services\HotspotService;
use App\Services\PppoeService;
use App\Services\RadiusSyncService;
use App\Services\ServiceModeSwitcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ServiceSwitchControllerTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Client $client;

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

        $router = Router::create([
            'admin_id' => $this->admin->id,
            'name' => 'Test Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $package = Package::create([
            'admin_id' => $this->admin->id,
            'router_id' => $router->id,
            'name' => 'Base 5 Mbps',
            'price' => 500,
            'type' => 'monthly',
            'duration_value' => 30,
        ]);

        $this->client = Client::create([
            'admin_id' => $this->admin->id,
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
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $router->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $router->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_INACTIVE,
            'is_active' => false,
        ]);

        $this->swapSwitcher(pppoeSucceeds: true);
    }

    private function swapSwitcher(bool $pppoeSucceeds = true, bool $hotspotSucceeds = true): void
    {
        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('deprovision')->andReturn(true);
        $hotspot->shouldReceive('processHotspotLogin')->andReturn(
            $hotspotSucceeds
                ? ['success' => true, 'message' => 'ok']
                : ['success' => false, 'message' => 'hotspot rejected the login']
        );

        $pppoe = Mockery::mock(PppoeService::class);
        $pppoe->shouldReceive('provision')->andReturn(
            $pppoeSucceeds
                ? ['success' => true, 'message' => 'ok', 'username' => 'c0001', 'password' => 'secret1234', 'profile' => 'default']
                : ['success' => false, 'message' => 'router rejected the secret']
        );
        $pppoe->shouldReceive('deprovision')->andReturn(true);

        $this->swap(ServiceModeSwitcher::class, new ServiceModeSwitcher($hotspot, $pppoe, app(RadiusSyncService::class)));
    }

    private function switchEndpoint(Client $client): string
    {
        return route('admin.clients.serviceSwitch', $client->id);
    }

    public function test_guests_cannot_switch_a_service(): void
    {
        $this->post($this->switchEndpoint($this->client), ['service_type' => 'pppoe'])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(0, ServiceSwitch::count());
    }

    public function test_an_admin_can_switch_a_client_to_pppoe(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.clients.show', $this->client->id))
            ->post($this->switchEndpoint($this->client), [
                'service_type' => 'pppoe',
                'password' => 'newpassword',
                'reason' => 'customer requested fibre',
            ]);

        $response->assertRedirect(route('admin.clients.show', $this->client->id));
        $response->assertSessionHas('success');

        $switch = ServiceSwitch::first();
        $this->assertSame(ServiceSwitch::STATUS_COMPLETED, $switch->status);
        $this->assertSame(Subscription::SERVICE_PPPOE, $switch->to_service_type);
        $this->assertSame('customer requested fibre', $switch->reason);

        $this->assertTrue((bool) $this->client->pppoeSubscription->fresh()->is_active);
        $this->assertFalse((bool) $this->client->hotspotSubscription->fresh()->is_active);
    }

    public function test_a_failed_switch_reports_an_error_not_a_success(): void
    {
        $this->swapSwitcher(pppoeSucceeds: false);

        $response = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.clients.show', $this->client->id))
            ->post($this->switchEndpoint($this->client), ['service_type' => 'pppoe']);

        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        $this->assertSame(ServiceSwitch::STATUS_ROLLED_BACK, ServiceSwitch::first()->status);
    }

    public function test_it_rejects_an_unsupported_service_type(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post($this->switchEndpoint($this->client), ['service_type' => 'carrier-pigeon'])
            ->assertSessionHasErrors('service_type');

        $this->assertSame(0, ServiceSwitch::count());
    }

    public function test_it_refuses_to_switch_to_the_current_service(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->post($this->switchEndpoint($this->client), ['service_type' => 'hotspot']);

        $response->assertSessionHas('error');
        $this->assertSame(0, ServiceSwitch::count());
    }

    public function test_it_refuses_when_the_client_has_no_router(): void
    {
        $this->client->update(['router_id' => null]);

        $response = $this->actingAs($this->admin, 'admin')
            ->post($this->switchEndpoint($this->client), ['service_type' => 'pppoe']);

        $response->assertSessionHas('error');
        $this->assertSame(0, ServiceSwitch::count());
    }

    public function test_an_admin_cannot_switch_another_admins_client(): void
    {
        $other = Admin::create([
            'username' => 'other',
            'email' => 'other@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Other Admin',
            'role' => 'admin',
        ]);

        $this->actingAs($other, 'admin')
            ->post($this->switchEndpoint($this->client), ['service_type' => 'pppoe'])
            ->assertNotFound();

        $this->assertSame(0, ServiceSwitch::count());
    }

    public function test_the_show_page_renders_both_services_and_the_switch_form(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.clients.show', $this->client->id))
            ->assertOk()
            ->assertSee('Services')
            ->assertSee('Hotspot')
            ->assertSee('PPPoE')
            ->assertSee('Currently on HOTSPOT')
            ->assertSee('Switch to PPPOE')
            ->assertSee('c0001');
    }

    public function test_the_show_page_lists_switch_history(): void
    {
        ServiceSwitch::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'from_service_type' => Subscription::SERVICE_HOTSPOT,
            'to_service_type' => Subscription::SERVICE_PPPOE,
            'status' => ServiceSwitch::STATUS_ROLLED_BACK,
            'error' => 'router rejected the secret',
            'idempotency_key' => 'history-key',
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.clients.show', $this->client->id))
            ->assertOk()
            ->assertSee('Service Switch History')
            ->assertSee('Rolled back')
            ->assertSee('router rejected the secret');
    }

    public function test_history_endpoint_is_scoped_to_the_client(): void
    {
        ServiceSwitch::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'to_service_type' => Subscription::SERVICE_PPPOE,
            'status' => ServiceSwitch::STATUS_COMPLETED,
            'idempotency_key' => 'history-json-key',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.clients.serviceSwitchHistory', $this->client->id))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['to_service_type' => 'pppoe']);
    }

    public function test_flash_messages_render_on_the_admin_panel(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->withSession(['success' => 'Client switched to PPPOE.'])
            ->get(route('admin.clients.show', $this->client->id))
            ->assertOk()
            ->assertSee('Client switched to PPPOE.');
    }
}
