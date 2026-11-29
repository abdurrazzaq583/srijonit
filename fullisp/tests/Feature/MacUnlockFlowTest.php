<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\MacUnlockLog;
use App\Models\Router;
use App\Models\Setting;
use App\Services\MikroTikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase as BaseTestCase;

class MacUnlockFlowTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        app('url')->forceRootUrl('http://localhost');

        Setting::set('mac_unlock_enabled', '1', 'mac_unlock');
        Setting::set('mac_unlock_require_otp', '1', 'mac_unlock');
        Setting::set('mac_unlock_max_per_day', '3', 'mac_unlock');
        Setting::set('mac_unlock_rate_limit_per_minute', '3', 'mac_unlock');
        Setting::set('mac_unlock_audit_enabled', '1', 'mac_unlock');

        $this->seedFixtures();
    }

    private function seedFixtures(): void
    {
        Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);
    }

    /**
     * POST with a valid CSRF token so the web middleware accepts the request.
     */
    private function securedPost(string $uri, array $data = []): TestResponse
    {
        $token = Str::random(40);
        $this->withSession(['_token' => $token]);

        return $this->post($uri, array_merge(['_token' => $token], $data));
    }

    private function mockMikroTik(): void
    {
        $mikrotik = $this->mock(MikroTikService::class);

        $mikrotik->shouldReceive('connect')->andReturn(true);
        $mikrotik->shouldReceive('isConnected')->andReturn(true);
        $mikrotik->shouldReceive('getHotspotHostByMac')->andReturn([]);
        $mikrotik->shouldReceive('getHotspotHostByIp')->andReturn([]);
        $mikrotik->shouldReceive('disconnect')->andReturnNull();
        $mikrotik->shouldReceive('setHotspotUserAddress')->andReturn(['ret' => '']);
        $mikrotik->shouldReceive('removeHotspotHostByMac')->andReturn(false);
        $mikrotik->shouldReceive('removeHotspotActiveByMac')->andReturn(false);
        $mikrotik->shouldReceive('removeHotspotCookieByMac')->andReturn(false);
        $mikrotik->shouldReceive('kickUser')->andReturn(false);
        $mikrotik->shouldReceive('clearHotspotUserState')->andReturn([
            'active' => 1,
            'cookies' => 1,
            'hosts' => 1,
            'ip_bindings' => 1,
        ]);
    }

    private function makeClient(string $phone, string $oldMac): array
    {
        $admin = Admin::where('username', 'admin')->firstOrFail();

        $router = Router::create([
            'admin_id' => $admin->id,
            'name' => 'Test Router '.Str::random(4),
            'ip_address' => '192.168.'.random_int(1, 254).'.'.random_int(1, 254),
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'auth_mode' => 'api',
            'status' => 'online',
        ]);

        $client = Client::create([
            'admin_id' => $admin->id,
            'username' => 'test-'.Str::lower(Str::random(8)),
            'password' => 'pass123',
            'full_name' => 'Test Customer',
            'phone' => $phone,
            'router_id' => $router->id,
            'mac_address' => $oldMac,
            'registered_by' => 'self',
            'status' => 'active',
            'is_active' => true,
            'expire_at' => now()->addDays(30),
        ]);

        return [$admin, $router, $client];
    }

    public function test_mac_unlock_flow_with_otp(): void
    {
        $this->mockMikroTik();

        $phone = '01711112222';
        $oldMac = '11:22:33:44:55:66';
        [$admin, $router, $client] = $this->makeClient($phone, $oldMac);

        // 1. Captive portal link opens the unlock page with MAC + IP context
        $this->get(route('mac-unlock.show', ['mac' => 'AA:BB:CC:DD:EE:FF', 'ip' => '192.168.1.5']))
            ->assertOk()
            ->assertSee('Enter your phone number');

        // 2. Submit phone -> OTP generated (demo mode)
        $this->securedPost(route('mac-unlock.phone'), ['phone' => $phone])
            ->assertRedirect(route('mac-unlock.show'));

        $demoOtp = session('mac_unlock_demo_otp');
        $this->assertNotNull($demoOtp);

        // 3. OTP step is shown with the demo code
        $this->get(route('mac-unlock.show'))
            ->assertOk()
            ->assertSee('Verify your phone')
            ->assertSee($demoOtp);

        // 4. Wrong OTP is rejected
        $this->securedPost(route('mac-unlock.otp'), ['code' => '000000'])
            ->assertSessionHas('error');

        // 5. Correct OTP verifies the phone
        $this->securedPost(route('mac-unlock.otp'), ['code' => $demoOtp])
            ->assertRedirect(route('mac-unlock.show'));

        // 6. Confirm step shows every matching account and explains the cleanup
        $this->get(route('mac-unlock.show'))
            ->assertOk()
            ->assertSee('Confirm account unlock')
            ->assertSee($client->username)
            ->assertSee($oldMac)
            ->assertSee('Clear Old Device Access');

        // 7. Confirm unlocks the new MAC
        $this->securedPost(route('mac-unlock.confirm'))
            ->assertRedirect(route('mac-unlock.success'));

        $client->refresh();
        $this->assertNull($client->mac_address);

        $log = MacUnlockLog::where('client_id', $client->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals('success', $log->status);
        $this->assertEquals('11:22:33:44:55:66', $log->old_mac);
        $this->assertNull($log->new_mac);
        $this->assertEquals('otp', $log->verification_method);
        $this->assertEquals($router->id, $log->router_id);

        // 8. Success page confirms the new allowed device
        $this->get(route('mac-unlock.success'))
            ->assertOk()
            ->assertSee($phone)
            ->assertSee($client->username);

        // Cleanup
        MacUnlockLog::where('client_id', $client->id)->delete();
        $client->delete();
        $router->delete();
    }

    public function test_mac_unlock_flow_without_otp(): void
    {
        $this->mockMikroTik();

        Setting::set('mac_unlock_require_otp', '0', 'mac_unlock');

        $phone = '01822223333';
        $oldMac = '22:33:44:55:66:77';
        [, $router, $client] = $this->makeClient($phone, $oldMac);

        $this->get(route('mac-unlock.show', ['mac' => 'BB:CC:DD:EE:FF:00', 'ip' => '10.0.0.8']))
            ->assertOk();

        // No OTP step: phone goes straight to confirm
        $this->securedPost(route('mac-unlock.phone'), ['phone' => $phone])
            ->assertRedirect(route('mac-unlock.show'));

        $this->get(route('mac-unlock.show'))
            ->assertOk()
            ->assertSee('Confirm account unlock')
            ->assertDontSee('Verify your phone');

        // Unlock completes with verification_method = none
        $this->securedPost(route('mac-unlock.confirm'))
            ->assertRedirect(route('mac-unlock.success'));

        $client->refresh();
        $this->assertNull($client->mac_address);

        $log = MacUnlockLog::where('client_id', $client->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals('none', $log->verification_method);

        // Cleanup
        MacUnlockLog::where('client_id', $client->id)->delete();
        $client->delete();
        $router->delete();
    }

    public function test_mac_unlock_rejects_unknown_phone(): void
    {
        $this->mockMikroTik();

        $this->securedPost(route('mac-unlock.phone'), ['phone' => '01900000000'])
            ->assertRedirect(route('mac-unlock.show'));

        $this->get(route('mac-unlock.show'))
            ->assertOk()
            ->assertSee('No active internet account was found');
    }

    public function test_mac_unlock_reenables_already_bound_device(): void
    {
        $this->mockMikroTik();

        Setting::set('mac_unlock_require_otp', '0', 'mac_unlock');

        $phone = '01933334444';
        $sameMac = 'cc:dd:ee:ff:00:11';
        [, $router, $client] = $this->makeClient($phone, $sameMac);

        $this->get(route('mac-unlock.show', ['mac' => strtoupper($sameMac)]))
            ->assertOk();

        $this->securedPost(route('mac-unlock.phone'), ['phone' => $phone])
            ->assertRedirect();

        $this->get(route('mac-unlock.show'))->assertOk()->assertSee('Confirm account unlock');

        $this->securedPost(route('mac-unlock.confirm'))
            ->assertRedirect(route('mac-unlock.success'));

        $client->refresh();
        $this->assertNull($client->mac_address);

        $this->assertDatabaseCount('mac_unlock_logs', MacUnlockLog::count());

        // Cleanup
        MacUnlockLog::where('phone', $phone)->delete();
        $client->delete();
        $router->delete();
    }

    public function test_mac_unlock_clears_all_accounts_for_the_phone(): void
    {
        $this->mockMikroTik();
        Setting::set('mac_unlock_require_otp', '0', 'mac_unlock');

        $phone = '01655556666';
        [, $router, $first] = $this->makeClient($phone, '10:20:30:40:50:60');

        $second = Client::create([
            'admin_id' => $first->admin_id,
            'username' => 'test-'.Str::lower(Str::random(8)),
            'password' => 'pass123',
            'full_name' => 'Second Account',
            'phone' => $phone,
            'router_id' => $router->id,
            'mac_address' => '20:30:40:50:60:70',
            'registered_by' => 'self',
            'status' => 'active',
            'is_active' => true,
            'expire_at' => now()->addDays(30),
        ]);

        $this->securedPost(route('mac-unlock.phone'), ['phone' => $phone])->assertRedirect();

        $this->get(route('mac-unlock.show'))
            ->assertOk()
            ->assertSee($first->username)
            ->assertSee($second->username);

        $this->securedPost(route('mac-unlock.confirm'))
            ->assertRedirect(route('mac-unlock.success'));

        $this->assertNull($first->fresh()->mac_address);
        $this->assertNull($second->fresh()->mac_address);
        $this->assertSame(2, MacUnlockLog::whereIn('client_id', [$first->id, $second->id])->where('status', 'success')->count());

        $this->get(route('mac-unlock.success'))
            ->assertOk()
            ->assertSee($first->username)
            ->assertSee($second->username)
            ->assertSee('2 account(s) cleared');

        MacUnlockLog::whereIn('client_id', [$first->id, $second->id])->delete();
        $second->delete();
        $first->delete();
        $router->delete();
    }

    public function test_admin_can_manage_device_change_settings(): void
    {
        $admin = Admin::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.settings.macUnlock'))
            ->assertOk()
            ->assertSee('Device Change (MAC Unlock)')
            ->assertSee('Open Customer Page');

        $this->securedPost(route('admin.settings.macUnlock.update'), [
            'mac_unlock_enabled' => '1',
            'mac_unlock_require_otp' => '0',
            'mac_unlock_max_per_day' => 2,
            'mac_unlock_rate_limit_per_minute' => 5,
            'mac_unlock_audit_enabled' => '1',
        ])->assertRedirect(route('admin.settings.macUnlock'));

        $this->assertSame('2', Setting::get('mac_unlock_max_per_day'));
        $this->assertSame('0', Setting::get('mac_unlock_require_otp'));

        // Restore defaults so live settings are not left mutated
        Setting::set('mac_unlock_require_otp', '1', 'mac_unlock');
        Setting::set('mac_unlock_max_per_day', '3', 'mac_unlock');
        Setting::set('mac_unlock_rate_limit_per_minute', '3', 'mac_unlock');
    }
}
