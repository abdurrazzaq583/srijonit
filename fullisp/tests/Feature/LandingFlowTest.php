<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\SelfRegistrationLanding;
use App\Models\SellingPackage;
use App\Models\Transaction;
use App\Services\HotspotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase as BaseTestCase;

class LandingFlowTest extends BaseTestCase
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

        SelfRegistrationLanding::create([
            'admin_id' => $admin->id,
            'slug' => 'test-landing',
            'page_name' => 'Test WiFi',
            'support_phone' => '01700000000',
            'require_otp' => true,
            'status' => true,
        ]);
    }

    private function activeSellingPackage(): SellingPackage
    {
        return SellingPackage::where('status', true)
            ->whereNotNull('router_id')
            ->firstOrFail();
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

    /**
     * Router provisioning is mocked so the flow is fully offline and deterministic.
     */
    private function mockProvisioning(): void
    {
        $this->mock(HotspotService::class)
            ->shouldReceive('processHotspotLogin')
            ->andReturn(['success' => true, 'message' => 'ok']);
    }

    public function test_full_self_registration_flow(): void
    {
        $admin = Admin::where('username', 'admin')->firstOrFail();
        $selling = $this->activeSellingPackage();

        $this->mockProvisioning();

        $landing = SelfRegistrationLanding::create([
            'admin_id' => $admin->id,
            'slug' => 'test-'.Str::lower(Str::random(6)),
            'page_name' => 'Test WiFi',
            'support_phone' => '01700000000',
            'require_otp' => true,
            'status' => true,
        ]);

        // 1. Landing shows the unified search form
        $this->get($landing->publicUrl())
            ->assertOk()
            ->assertSee('Welcome to WiFi')
            ->assertSee('Enter your Mobile Number, Username, or Voucher Code');

        // 2. Search a new phone -> guided into the package-buy screen
        $phone = '01711112222';
        $this->securedPost(route('landing.search', $landing->slug), ['query' => $phone])
            ->assertRedirect(route('landing.show', $landing->slug));

        // 3. Package step lists the selling package + payment methods
        $this->get(route('landing.show', $landing->slug))
            ->assertOk()
            ->assertSee('Choose Package')
            ->assertSee($selling->name)
            ->assertSee('Payment Method');

        // 4. Purchase creates a pending self-registration transaction
        $this->securedPost(route('landing.purchase', $landing->slug), [
            'selling_package_id' => $selling->id,
            'method' => 'demo',
        ])->assertRedirect();

        $txn = Transaction::where('type', 'self_registration')
            ->where('sender_number', $phone)
            ->latest()
            ->first();

        $this->assertNotNull($txn);
        $this->assertEquals('pending', $txn->status);
        $this->assertEquals($selling->id, $txn->selling_package_id);
        $this->assertStringStartsWith('LND-', $txn->payment_ref);

        // 5. Status page shows pending + demo confirm button
        $this->get(route('landing.status', [$landing->slug, $txn->payment_ref]))
            ->assertOk()
            ->assertSee('Waiting for Payment')
            ->assertSee('Simulate Successful Payment');

        // 6. Demo confirm finalizes: client is auto-created and activated
        $this->securedPost(route('landing.demoConfirm', [$landing->slug, $txn->payment_ref]))
            ->assertRedirect();

        $txn->refresh();
        $this->assertEquals('completed', $txn->status);

        $client = $txn->client;
        $this->assertNotNull($client);
        $this->assertEquals('active', $client->status);
        $this->assertEquals($selling->id, $client->selling_package_id);
        $this->assertEquals($selling->admin_id, $client->admin_id);
        $this->assertEquals($phone, $client->phone);
        $this->assertTrue($client->isActive());

        $credentials = $txn->gateway_response['credentials'] ?? [];
        $this->assertEquals($client->username, $credentials['username'] ?? null);
        $this->assertNotEmpty($credentials['password'] ?? null);

        // 7. Status page now shows success + credentials
        $this->get(route('landing.status', [$landing->slug, $txn->payment_ref]))
            ->assertOk()
            ->assertSee('Payment Successful!')
            ->assertSee($client->username);

        // 8. Reset clears the session and returns to search
        $this->securedPost(route('landing.reset', $landing->slug))
            ->assertRedirect(route('landing.show', $landing->slug));
        $this->get(route('landing.show', $landing->slug))
            ->assertSee('Welcome to WiFi');

        // Cleanup test data
        Transaction::where('type', 'self_registration')->whereIn('sender_number', [$phone])->delete();
        Client::where('phone', $phone)->delete();
        $landing->delete();
    }

    public function test_individual_package_link_buys_that_package(): void
    {
        $selling = $this->activeSellingPackage();

        $this->mockProvisioning();

        $landing = SelfRegistrationLanding::where('admin_id', $selling->admin_id)->firstOrFail();

        // 1. Individual package page shows a Buy button pointing into the landing flow
        $page = $this->get(route('package-link.show', $selling->slug));
        $page->assertOk()
            ->assertSee($selling->name)
            ->assertSee('Buy This Package');

        $page->assertSee(route('landing.show', [$landing->slug, 'package' => $selling->id]));

        // 2. Visiting the landing with the package param opens the buy screen with ONLY that package
        $this->get(route('landing.show', [$landing->slug, 'package' => $selling->id]))
            ->assertOk()
            ->assertSee('Choose Package')
            ->assertSee($selling->name);

        // 3. Purchase completes for the preselected package
        $phone = '01922223333';
        $this->securedPost(route('landing.purchase', $landing->slug), [
            'selling_package_id' => $selling->id,
            'method' => 'demo',
            'phone' => $phone,
        ])->assertRedirect();

        $txn = Transaction::where('type', 'self_registration')
            ->where('sender_number', $phone)
            ->where('selling_package_id', $selling->id)
            ->latest()
            ->first();

        $this->assertNotNull($txn);

        // Cleanup test data
        Transaction::where('id', $txn->id)->delete();
        Client::where('phone', $phone)->delete();
        session()->forget(['landing_package_id', 'package_buy', 'landing_phone', 'landing_verified_phone']);
    }
}
