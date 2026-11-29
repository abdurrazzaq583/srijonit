<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Services\HotspotService;
use App\Services\SelfRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class HotspotAutoLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        app('url')->forceRootUrl('http://localhost');

        $this->seedFixtures();
    }

    private function seedFixtures(): void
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
    }

    private function activeSellingPackage(): SellingPackage
    {
        return SellingPackage::with(['basePackage', 'router'])
            ->whereNotNull('router_id')
            ->where('status', true)
            ->firstOrFail();
    }

    public function test_self_registration_renewal_uses_a_new_plaintext_password_for_mikrotik(): void
    {
        $sellingPackage = $this->activeSellingPackage();

        $phone = '019'.random_int(10000000, 99999999);
        $client = Client::create([
            'admin_id' => $sellingPackage->admin_id,
            'username' => 'renew-'.Str::lower(Str::random(8)),
            'password' => 'old-password',
            'full_name' => 'Renew Test',
            'phone' => $phone,
            'registered_by' => 'self',
            'status' => 'active',
            'router_id' => $sellingPackage->router_id,
            'expire_at' => now()->addHour(),
            'is_active' => true,
        ]);

        $transaction = $this->pendingTransaction($sellingPackage, $phone);
        $sentPassword = null;
        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')
            ->once()
            ->with($client->id, $sellingPackage->router_id, Mockery::on(function (string $password) use (&$sentPassword) {
                $sentPassword = $password;

                return $password !== '' && ! Hash::isHashed($password);
            }))
            ->andReturn(['success' => true, 'message' => 'ok']);

        $result = (new SelfRegistrationService($hotspot))->complete($transaction);

        $client->refresh();
        $transaction->refresh();

        $this->assertSame('completed', $transaction->status);
        $this->assertSame($result['password'], $sentPassword);
        $this->assertSame($result['password'], $transaction->gateway_response['credentials']['password']);
        $this->assertTrue(Hash::check($result['password'], $client->password));
    }

    public function test_self_registration_creates_an_active_hotspot_subscription(): void
    {
        $sellingPackage = $this->activeSellingPackage();
        $phone = '019'.random_int(10000000, 99999999);
        $transaction = $this->pendingTransaction($sellingPackage, $phone);

        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')
            ->once()
            ->andReturn(['success' => true, 'message' => 'ok']);

        (new SelfRegistrationService($hotspot))->complete($transaction);

        $client = $transaction->fresh()->client;

        $subscription = $client->hotspotSubscription;

        $this->assertNotNull($subscription, 'Self registration must create a hotspot subscription.');
        $this->assertTrue((bool) $subscription->is_active);
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame($client->username, $subscription->username);
        $this->assertEquals($client->expire_at, $subscription->expires_at);
    }

    public function test_renewal_extends_the_existing_hotspot_subscription_instead_of_duplicating_it(): void
    {
        $sellingPackage = $this->activeSellingPackage();
        $phone = '019'.random_int(10000000, 99999999);

        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')
            ->twice()
            ->andReturn(['success' => true, 'message' => 'ok']);

        $service = new SelfRegistrationService($hotspot);

        $service->complete($this->pendingTransaction($sellingPackage, $phone));
        $client = Transaction::where('sender_number', $phone)->latest()->first()->client;
        $firstExpiry = $client->expire_at;

        $service->complete($this->pendingTransaction($sellingPackage, $phone));
        $client->refresh();

        $this->assertSame(1, $client->subscriptions()->count(), 'A renewal must not create a second hotspot subscription.');
        $this->assertTrue($client->expire_at->greaterThan($firstExpiry));
        $this->assertEquals($client->expire_at, $client->hotspotSubscription->fresh()->expires_at);
    }

    public function test_failed_mikrotik_provisioning_does_not_complete_payment_flow(): void
    {
        $sellingPackage = $this->activeSellingPackage();
        $transaction = $this->pendingTransaction($sellingPackage, '018'.random_int(10000000, 99999999));

        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')
            ->once()
            ->andReturn(['success' => false, 'message' => 'Router rejected the user']);

        try {
            (new SelfRegistrationService($hotspot))->complete($transaction);
            $this->fail('Provisioning failure should throw an exception.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Router rejected the user', $e->getMessage());
        }

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertFalse((bool) $transaction->fresh()->client->mikrotik_bound);
    }

    public function test_hotspot_login_page_preserves_routeros_handoff_fields(): void
    {
        $response = $this->get('/hotspot?'.http_build_query([
            'link-login-only' => 'http://10.10.10.1/login',
            'link-orig' => 'https://example.com/after-login',
            'mac' => 'AA:BB:CC:DD:EE:FF',
            'ip' => '10.10.10.25',
            'username' => 'paid-user',
            'error' => 'invalid password',
        ]));

        $response->assertOk()
            ->assertSee('action="'.route('hotspot.login.submit').'"', false)
            ->assertSee('name="link_login" value="http://10.10.10.1/login"', false)
            ->assertSee('name="dst" value="https://example.com/after-login"', false)
            ->assertSee('name="mac" value="AA:BB:CC:DD:EE:FF"', false)
            ->assertSee('name="ip" value="10.10.10.25"', false)
            ->assertSee('value="paid-user"', false)
            ->assertSee('invalid password');
    }

    private function pendingTransaction(SellingPackage $sellingPackage, string $phone): Transaction
    {
        return Transaction::create([
            'admin_id' => $sellingPackage->admin_id,
            'type' => 'self_registration',
            'method' => 'manual',
            'amount' => $sellingPackage->price,
            'selling_package_id' => $sellingPackage->id,
            'payment_ref' => 'TEST-'.Str::upper(Str::random(10)),
            'sender_number' => $phone,
            'status' => 'pending',
            'gateway_response' => ['payment_verified' => true],
        ]);
    }
}
