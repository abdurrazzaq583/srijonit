<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\ClientDisconnectService;
use App\Services\HotspotService;
use App\Services\MikroTikService;
use App\Services\RadiusSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ClientDisconnectServiceTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Router $nas;

    private Router $bound;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'radius.enabled' => true,
            'radius.group_prefix' => 'sub',
            'radius.password_attribute' => 'Crypt-Password',
        ]);

        $this->admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        // The real NAS: a RADIUS router with an API login.
        $this->nas = Router::create([
            'admin_id' => $this->admin->id,
            'name' => 'NAS',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'auth_mode' => 'radius',
            'status' => 'online',
        ]);

        // The router the client row points at, with no API login at all - the
        // case that used to make connect() throw and disable silently fail.
        $this->bound = Router::create([
            'admin_id' => $this->admin->id,
            'name' => 'Bound',
            'ip_address' => '10.10.0.2',
            'api_port' => 8728,
            'username' => null,
            'password' => null,
            'auth_mode' => 'radius',
            'status' => 'online',
        ]);

        $package = Package::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->nas->id,
            'name' => 'Base',
            'price' => 500,
            'type' => 'monthly',
            'duration_value' => 30,
        ]);

        $this->client = Client::create([
            'admin_id' => $this->admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => 'plaintext-password',
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $this->bound->id,
            'package_id' => $package->id,
            'is_active' => true,
        ]);

        // The subscription (the RADIUS identity) lives on the real NAS and has
        // a different username from the client row.
        Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $this->nas->id,
            'package_id' => $package->id,
            'username' => 'sub-c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        HotspotActive::create([
            'client_id' => $this->client->id,
            'router_id' => $this->nas->id,
            'username' => 'sub-c0001',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'started_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * The NAS is the only router with an API login, so it must be the only one
     * dialled; a call to connect() with anything else fails the test.
     */
    private function fakeNas(): void
    {
        $mock = Mockery::mock(MikroTikService::class);
        $mock->shouldReceive('connect')
            ->with(Mockery::on(fn (Router $router) => $router->id === $this->nas->id))
            ->andReturn(true);
        $mock->shouldReceive('disableHotspotUser')->andReturn(['ok']);
        $mock->shouldReceive('enableHotspotUser')->andReturn(['ok']);
        $mock->shouldReceive('removeHotspotUser')->andReturn(['ok']);
        $mock->shouldReceive('clearHotspotUserState')->andReturn([
            'active' => 1, 'cookies' => 1, 'hosts' => 0, 'ip_bindings' => 0,
        ]);
        $mock->shouldReceive('removeHotspotActiveByMac')->andReturn(false);
        $mock->shouldReceive('removeHotspotCookieByMac')->andReturn(false);
        $mock->shouldReceive('removeHotspotHostByMac')->andReturn(false);
        $mock->shouldReceive('disconnect');

        $this->swap(MikroTikService::class, $mock);
    }

    public function test_disable_blocks_every_username_and_kicks_the_live_session(): void
    {
        $this->fakeNas();

        $report = app(ClientDisconnectService::class)->disconnect($this->client, 'disabled');

        $this->assertTrue($report['matched']);
        $this->assertSame(1, $report['routers']);

        // Both the client-row username and the subscription username are
        // blocked, because the RADIUS identity is the subscription's.
        foreach (['c0001', 'sub-c0001'] as $username) {
            $this->assertTrue(
                DB::table('radcheck')->where('username', $username)
                    ->where('attribute', 'Auth-Type')->where('value', 'Reject')->exists(),
                "{$username} should be blocked at RADIUS"
            );
        }

        // The stale session row is gone.
        $this->assertSame(0, HotspotActive::where('client_id', $this->client->id)->count());
    }

    public function test_kick_does_not_block_the_credentials(): void
    {
        $this->fakeNas();

        app(ClientDisconnectService::class)->disconnect($this->client, 'kicked', block: false);

        $this->assertSame(0, DB::table('radcheck')->where('attribute', 'Auth-Type')->count());
    }

    public function test_enable_lifts_the_block_on_every_username(): void
    {
        $this->fakeNas();
        $service = app(ClientDisconnectService::class);

        $service->disconnect($this->client, 'disabled');
        $this->assertSame(2, DB::table('radcheck')->where('attribute', 'Auth-Type')->count());

        $service->enable($this->client);
        $this->assertSame(0, DB::table('radcheck')->where('attribute', 'Auth-Type')->count());
    }

    public function test_revoke_drops_the_credentials_for_every_username(): void
    {
        app(RadiusSyncService::class)->grant($this->client->subscriptions()->first(), 'secret1234');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'sub-c0001')->count());

        $this->fakeNas();
        app(ClientDisconnectService::class)->revoke($this->client);

        $this->assertSame(0, DB::table('radcheck')->where('username', 'sub-c0001')->count());
        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001')->count());
    }

    public function test_an_expired_user_is_blocked_and_kicked_by_the_watchdog(): void
    {
        $this->fakeNas();

        $this->client->update(['expire_at' => now()->subMinute()]);

        $count = app(HotspotService::class)->checkExpiredUsers();

        $this->assertSame(1, $count);
        $this->assertSame('expired', $this->client->fresh()->status);
        $this->assertTrue(
            DB::table('radcheck')->where('username', 'sub-c0001')
                ->where('attribute', 'Auth-Type')->where('value', 'Reject')->exists()
        );
        $this->assertSame(0, HotspotActive::where('client_id', $this->client->id)->count());
    }

    public function test_watchdog_expires_a_client_whose_subscription_lapsed_without_its_own_expiry(): void
    {
        $this->fakeNas();

        // No client-level expiry; only the subscription runs out.
        $this->client->update(['expire_at' => null]);
        $this->client->subscriptions()->update(['expires_at' => now()->subMinute()]);

        $count = app(HotspotService::class)->checkExpiredUsers();

        $this->assertSame(1, $count);
        $this->assertSame('expired', $this->client->fresh()->status);
        $this->assertTrue(
            DB::table('radcheck')->where('username', 'sub-c0001')
                ->where('attribute', 'Auth-Type')->where('value', 'Reject')->exists()
        );
        $this->assertSame(0, HotspotActive::where('client_id', $this->client->id)->count());
    }

    public function test_watchdog_leaves_a_client_with_a_still_running_subscription_alone(): void
    {
        $this->client->update(['expire_at' => null]);

        // The original subscription keeps running while a second one lapses, so
        // the client must not be cut off.
        Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $this->nas->id,
            'package_id' => $this->client->package_id,
            'username' => 'sub-c0001-pppoe',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
            'expires_at' => now()->subMinute(),
        ]);

        $count = app(HotspotService::class)->checkExpiredUsers();

        $this->assertSame(0, $count);
        $this->assertSame('active', $this->client->fresh()->status);
    }

    public function test_nothing_is_blocked_while_radius_is_disabled(): void
    {
        config(['radius.enabled' => false]);
        $this->fakeNas();

        app(ClientDisconnectService::class)->disconnect($this->client, 'disabled');

        $this->assertSame(0, DB::table('radcheck')->count());
    }
}
