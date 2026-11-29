<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Models\ServiceSwitch;
use App\Models\Subscription;
use App\Services\HotspotService;
use App\Services\PppoeService;
use App\Services\RadiusSyncService;
use App\Services\ServiceModeSwitcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ServiceModeSwitchTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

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
            'speed_limit' => '5M/5M',
            'user_profile' => '5m-profile',
        ]);

        SellingPackage::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'base_package_id' => $package->id,
            'name' => '30 day 1tk',
            'price' => 1,
            'status' => true,
        ]);

        $this->client = Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'is_active' => true,
            'mikrotik_bound' => true,
            'expire_at' => now()->addMonth(),
        ]);

        // The customer owns both service slots; only Hotspot is live.
        Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $router->id,
            'selling_package_id' => SellingPackage::first()->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
            'activated_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $router->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_INACTIVE,
            'is_active' => false,
        ]);
    }

    private function switcher(?bool $pppoeSucceeds = true, ?bool $hotspotSucceeds = true): ServiceModeSwitcher
    {
        $hotspot = Mockery::mock(HotspotService::class);
        $pppoe = Mockery::mock(PppoeService::class);

        $hotspot->shouldReceive('deprovision')->andReturn(true);
        $hotspot->shouldReceive('processHotspotLogin')->andReturn(
            $hotspotSucceeds
                ? ['success' => true, 'message' => 'ok']
                : ['success' => false, 'message' => 'hotspot rejected the login']
        );

        $pppoe->shouldReceive('provision')->andReturn(
            $pppoeSucceeds
                ? ['success' => true, 'message' => 'ok', 'username' => 'c0001', 'password' => 'secret1234', 'profile' => 'default']
                : ['success' => false, 'message' => 'router rejected the secret']
        );
        $pppoe->shouldReceive('deprovision')->andReturn(true);

        return new ServiceModeSwitcher($hotspot, $pppoe, app(RadiusSyncService::class));
    }

    public function test_a_client_can_hold_both_subscriptions_at_once(): void
    {
        $this->assertSame(2, $this->client->subscriptions()->count());
        $this->assertNotNull($this->client->hotspotSubscription);
        $this->assertNotNull($this->client->pppoeSubscription);
    }

    public function test_switching_to_pppoe_activates_pppoe_and_deactivates_hotspot(): void
    {
        $switch = $this->switcher()->switchTo($this->client, Subscription::SERVICE_PPPOE);

        $this->assertSame(ServiceSwitch::STATUS_COMPLETED, $switch->status);
        $this->assertSame(Subscription::SERVICE_HOTSPOT, $switch->from_service_type);
        $this->assertSame(Subscription::SERVICE_PPPOE, $switch->to_service_type);

        $hotspot = $this->client->hotspotSubscription->fresh();
        $pppoe = $this->client->pppoeSubscription->fresh();

        $this->assertFalse((bool) $hotspot->is_active);
        $this->assertSame(Subscription::STATUS_INACTIVE, $hotspot->status);

        $this->assertTrue((bool) $pppoe->is_active);
        $this->assertSame(Subscription::STATUS_ACTIVE, $pppoe->status);
        $this->assertNotNull($pppoe->activated_at);
    }

    public function test_switch_records_every_step_for_audit(): void
    {
        $switch = $this->switcher()->switchTo($this->client, Subscription::SERVICE_PPPOE);

        $steps = array_column($switch->steps, 'step');

        $this->assertSame(
            [
                ServiceSwitch::STEP_VALIDATE,
                ServiceSwitch::STEP_VALIDATE,
                ServiceSwitch::STEP_DEPROVISION,
                ServiceSwitch::STEP_DEPROVISION,
                ServiceSwitch::STEP_PROVISION,
                ServiceSwitch::STEP_PROVISION,
                ServiceSwitch::STEP_FINALIZE,
                ServiceSwitch::STEP_FINALIZE,
            ],
            $steps
        );

        $this->assertNotNull($switch->completed_at);
    }

    public function test_failed_provisioning_rolls_back_to_the_original_service(): void
    {
        $switch = $this->switcher(pppoeSucceeds: false)->switchTo($this->client, Subscription::SERVICE_PPPOE);

        $this->assertSame(ServiceSwitch::STATUS_ROLLED_BACK, $switch->status);
        $this->assertStringContainsString('router rejected the secret', $switch->error);

        $hotspot = $this->client->hotspotSubscription->fresh();
        $pppoe = $this->client->pppoeSubscription->fresh();

        // Back on Hotspot, PPPoE never went live.
        $this->assertTrue((bool) $hotspot->is_active);
        $this->assertSame(Subscription::STATUS_ACTIVE, $hotspot->status);
        $this->assertFalse((bool) $pppoe->is_active);
        $this->assertTrue((bool) $this->client->fresh()->mikrotik_bound);
    }

    public function test_switching_to_the_current_service_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        $this->switcher()->switchTo($this->client, Subscription::SERVICE_HOTSPOT);
    }

    public function test_switching_back_to_hotspot_works(): void
    {
        $this->switcher()->switchTo($this->client, Subscription::SERVICE_PPPOE);

        $switch = $this->switcher()->switchTo($this->client->fresh(), Subscription::SERVICE_HOTSPOT);

        $this->assertSame(ServiceSwitch::STATUS_COMPLETED, $switch->status);
        $this->assertTrue((bool) $this->client->hotspotSubscription->fresh()->is_active);
        $this->assertFalse((bool) $this->client->pppoeSubscription->fresh()->is_active);
    }

    public function test_replaying_the_same_idempotency_key_does_not_switch_twice(): void
    {
        $key = 'fixed-key-for-retry';

        $first = $this->switcher()->switchTo($this->client, Subscription::SERVICE_PPPOE, ['idempotency_key' => $key]);
        $second = $this->switcher()->switchTo($this->client->fresh(), Subscription::SERVICE_PPPOE, ['idempotency_key' => $key]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, ServiceSwitch::where('idempotency_key', $key)->count());
    }

    public function test_switch_revokes_the_old_radius_credentials_before_granting_the_new_service(): void
    {
        config(['radius.enabled' => true]);

        $hotspotSub = $this->client->hotspotSubscription;

        // Customer already has working RADIUS access on Hotspot.
        app(RadiusSyncService::class)->grant($hotspotSub, 'live-password');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->count());

        $this->switcher()->switchTo($this->client, Subscription::SERVICE_PPPOE, ['password' => 'pppoe-password']);

        // Exactly one credential survives - the new service's.
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->count());

        $row = DB::table('radcheck')->where('username', 'c0001')->first();
        $this->assertTrue(password_verify('pppoe-password', $row->value), 'The PPPoE password must replace the old one.');

        $group = DB::table('radusergroup')->where('username', 'c0001')->first();
        $this->assertNotNull($group);
    }

    public function test_rolled_back_switch_restores_radius_access_to_the_original_service(): void
    {
        config(['radius.enabled' => true]);

        app(RadiusSyncService::class)->grant($this->client->hotspotSubscription, 'live-password');

        $this->switcher(pppoeSucceeds: false)->switchTo($this->client, Subscription::SERVICE_PPPOE, [
            'current_password' => 'live-password',
        ]);

        $row = DB::table('radcheck')->where('username', 'c0001')->first();
        $this->assertNotNull($row, 'Rollback must restore the original RADIUS credential.');
        $this->assertTrue(password_verify('live-password', $row->value));
    }

    public function test_rollback_without_the_current_password_flags_the_radius_restore(): void
    {
        config(['radius.enabled' => true]);

        $switch = $this->switcher(pppoeSucceeds: false)->switchTo($this->client, Subscription::SERVICE_PPPOE);

        $this->assertSame(ServiceSwitch::STATUS_ROLLED_BACK, $switch->status);

        $flagged = collect($switch->steps)->contains(
            fn ($step) => $step['status'] === 'radius_restore_pending'
        );

        $this->assertTrue($flagged, 'A silent RADIUS outage must be recorded on the switch.');
    }
}
