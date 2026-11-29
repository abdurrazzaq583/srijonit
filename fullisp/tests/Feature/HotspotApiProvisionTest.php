<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Services\HotspotApiConfig;
use App\Services\HotspotApiService;
use App\Services\HotspotService;
use App\Services\RadiusSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Where an accepted login is granted.
 *
 * The reply "Accept" only says billing approves; the router still checks its
 * own source of truth. A RADIUS router reads `radcheck`, an API router reads
 * its local hotspot user list, so `auto` must follow the router rather than a
 * platform-wide RADIUS switch - otherwise the grant is written where the
 * router never looks and the client cannot log in.
 */
class HotspotApiProvisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        HotspotApiConfig::flush();

        config([
            'hotspot.enabled' => true,
            'hotspot.token' => 'test-router-key',
            'hotspot.mode' => 'auto',
            'hotspot.provision' => true,
            'radius.enabled' => true,
        ]);
    }

    public function test_auto_mode_pushes_a_local_user_for_an_api_router(): void
    {
        [$router, $client] = $this->fixtures('api');

        $this->mock(RadiusSyncService::class, function ($mock) {
            $mock->shouldNotReceive('grant');
            $mock->shouldNotReceive('grantClientPassword');
        });

        $this->mock(HotspotService::class, function ($mock) use ($router, $client) {
            $mock->shouldReceive('processHotspotLogin')
                ->once()
                ->with($client->id, $router->id, 'secret123')
                ->andReturn(['success' => true, 'message' => 'ok']);
        });

        $result = app(HotspotApiService::class)->authenticate([
            'username' => $client->username,
            'password' => 'secret123',
        ]);

        $this->assertTrue($result['accept'], $result['message']);
    }

    public function test_auto_mode_writes_radius_for_a_radius_router(): void
    {
        [$router, $client] = $this->fixtures('radius');

        $this->mock(HotspotService::class, function ($mock) {
            $mock->shouldNotReceive('processHotspotLogin');
        });

        $this->mock(RadiusSyncService::class, function ($mock) use ($client) {
            $mock->shouldReceive('grantClientPassword')
                ->once()
                ->withArgs(fn (Client $granted, string $password) => $granted->is($client) && $password === 'secret123')
                ->andReturn(true);
        });

        $result = app(HotspotApiService::class)->authenticate([
            'username' => $client->username,
            'password' => 'secret123',
        ]);

        $this->assertTrue($result['accept'], $result['message']);
    }

    public function test_api_mode_ignores_a_radius_router(): void
    {
        config(['hotspot.mode' => 'api']);
        HotspotApiConfig::flush();

        [$router, $client] = $this->fixtures('radius');

        $this->mock(RadiusSyncService::class, function ($mock) {
            $mock->shouldNotReceive('grant');
            $mock->shouldNotReceive('grantClientPassword');
        });

        $this->mock(HotspotService::class, function ($mock) use ($router, $client) {
            $mock->shouldReceive('processHotspotLogin')
                ->once()
                ->with($client->id, $router->id, 'secret123')
                ->andReturn(['success' => true, 'message' => 'ok']);
        });

        $result = app(HotspotApiService::class)->authenticate([
            'username' => $client->username,
            'password' => 'secret123',
        ]);

        $this->assertTrue($result['accept'], $result['message']);
    }

    /**
     * @return array{0:Router,1:Client}
     */
    private function fixtures(string $authMode): array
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
            'auth_mode' => $authMode,
            'status' => 'online',
        ]);

        $package = Package::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'name' => 'Base 5 Mbps',
            'price' => 500,
            'type' => 'monthly',
            'duration_value' => 30,
            'speed_limit' => '5M/5M',
            'rate_limit_down' => '5M',
            'rate_limit_up' => '5M',
            'speed_down' => '5M',
            'user_profile' => '5m-profile',
        ]);

        $client = Client::create([
            'admin_id' => $admin->id,
            'username' => 'user-'.Str::lower(Str::random(6)),
            'password' => 'secret123',
            'full_name' => 'Test Subscriber',
            'phone' => '017'.random_int(10000000, 99999999),
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'expire_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        return [$router, $client];
    }
}
