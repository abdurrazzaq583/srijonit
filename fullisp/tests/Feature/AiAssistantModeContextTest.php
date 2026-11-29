<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AiAlert;
use App\Models\Client;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\AiAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAssistantModeContextTest extends TestCase
{
    use RefreshDatabase;

    private function seedPlatform(): void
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
        ]);

        $pppoe = Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'wireduser',
            'password' => bcrypt('client-secret-456'),
            'full_name' => 'Wired User',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'is_active' => true,
        ]);

        $hotspot = Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0002',
            'username' => 'wifiuser',
            'password' => bcrypt('client-secret-456'),
            'full_name' => 'Wifi User',
            'phone' => '01700000001',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'is_active' => true,
        ]);

        Subscription::create([
            'client_id' => $pppoe->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $router->id,
            'username' => 'wireduser',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        Subscription::create([
            'client_id' => $hotspot->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $router->id,
            'username' => 'wifiuser',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        AiAlert::create([
            'type' => 'anomaly',
            'scope' => 'pppoe',
            'severity' => 'warning',
            'client_id' => $pppoe->id,
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'reference' => 'multi-device-'.$pppoe->id,
            'title' => 'Multiple PPPoE devices detected',
            'message' => 'wireduser is connected from 2 caller(s).',
            'status' => 'open',
        ]);
    }

    public function test_context_labels_each_subscriber_with_its_service(): void
    {
        $this->seedPlatform();

        $clients = collect(app(AiAssistantService::class)->groundedContext()['clients'])
            ->keyBy('username');

        $this->assertSame('pppoe', $clients['wireduser']['mode']);
        $this->assertSame('hotspot', $clients['wifiuser']['mode']);
    }

    public function test_context_labels_a_subscriber_without_a_subscription_as_unknown(): void
    {
        $this->seedPlatform();

        Admin::create([
            'username' => 'admin2',
            'email' => 'admin2@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Second Admin',
            'role' => 'admin',
        ]);

        Client::create([
            'admin_id' => 1,
            'client_id' => 'C-0003',
            'username' => 'nosubuser',
            'password' => bcrypt('client-secret-456'),
            'full_name' => 'No Subscription',
            'phone' => '01700000002',
            'registered_by' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $clients = collect(app(AiAssistantService::class)->groundedContext()['clients'])
            ->keyBy('username');

        $this->assertSame('unknown', $clients['nosubuser']['mode']);
    }

    public function test_context_exposes_the_alert_scope_status_and_message(): void
    {
        $this->seedPlatform();

        $alert = collect(app(AiAssistantService::class)->groundedContext()['alerts'])->first();

        $this->assertSame('pppoe', $alert['scope']);
        $this->assertSame('open', $alert['status']);
        $this->assertSame('wireduser is connected from 2 caller(s).', $alert['message']);
        $this->assertSame('multi-device-1', $alert['reference']);
        $this->assertSame(1, $alert['client_id']);
    }

    public function test_context_falls_back_to_shared_when_an_alert_has_no_scope(): void
    {
        $this->seedPlatform();

        AiAlert::create([
            'type' => 'health',
            'scope' => null,
            'severity' => 'critical',
            'admin_id' => 1,
            'reference' => 'health-offline-1',
            'title' => 'Router offline',
            'status' => 'open',
        ]);

        $scopes = collect(app(AiAssistantService::class)->groundedContext()['alerts'])
            ->pluck('scope', 'reference');

        $this->assertSame('shared', $scopes['health-offline-1']);
    }

    public function test_context_summarises_how_many_subscribers_and_alerts_per_service(): void
    {
        $this->seedPlatform();

        $modes = app(AiAssistantService::class)->groundedContext()['service_modes'];

        $this->assertEquals(['pppoe' => 1, 'hotspot' => 1], $modes['subscribers']);
        $this->assertEquals(['pppoe' => 1], $modes['alerts']);
    }
}
