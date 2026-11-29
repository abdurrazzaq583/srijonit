<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Package;
use App\Models\Router;
use App\Models\Voucher;
use App\Services\HotspotApiConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The billing half of MikroTik "Login by HTTP".
 *
 * These tests exercise the endpoint exactly as a router-side login page does:
 * form-encoded, no session, protected by the shared router key. Provisioning is
 * switched off so a pass/fail decision is the only thing under test; the
 * RADIUS/API push is covered where it lives.
 */
class HotspotApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-router-key';

    private Router $router;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        // A previous test in this process may have memoised settings; the
        // database has since been refreshed.
        HotspotApiConfig::flush();

        config([
            'hotspot.enabled' => true,
            'hotspot.token' => self::TOKEN,
            'hotspot.format' => 'text',
            'hotspot.mode' => 'auto',
            'hotspot.provision' => false,
        ]);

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

        $this->router = Router::create([
            'admin_id' => $admin->id,
            'name' => 'Test Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $this->package = Package::create([
            'admin_id' => $admin->id,
            'router_id' => $this->router->id,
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
    }

    private function client(array $attributes = []): Client
    {
        return Client::create(array_merge([
            'admin_id' => $this->router->admin_id,
            'username' => 'user-'.Str::lower(Str::random(6)),
            'password' => 'secret123',
            'full_name' => 'Test Subscriber',
            'phone' => '017'.random_int(10000000, 99999999),
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'expire_at' => now()->addDays(10),
            'is_active' => true,
        ], $attributes));
    }

    private function auth(array $payload = [], string $token = self::TOKEN)
    {
        return $this->post('/api/hotspot/auth', array_merge(['token' => $token], $payload));
    }

    public function test_endpoint_is_closed_when_no_token_is_configured(): void
    {
        config(['hotspot.token' => '']);
        HotspotApiConfig::flush();

        $this->auth(['username' => 'anyone', 'password' => 'anything'], '')
            ->assertStatus(503)
            ->assertSee('Auth=Reject');
    }

    public function test_endpoint_is_closed_when_disabled(): void
    {
        config(['hotspot.enabled' => false]);
        HotspotApiConfig::flush();

        $this->auth(['username' => 'anyone', 'password' => 'anything'])
            ->assertStatus(503);
    }

    public function test_endpoint_rejects_a_wrong_router_key(): void
    {
        $this->auth(['username' => 'anyone', 'password' => 'anything'], 'wrong-key')
            ->assertStatus(401)
            ->assertSee('Invalid hotspot token');
    }

    public function test_valid_client_credentials_are_accepted(): void
    {
        $client = $this->client(['username' => 'rahim123']);

        $response = $this->auth(['username' => 'rahim123', 'password' => 'secret123']);

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Auth=Accept')
            ->assertSee('Username=rahim123');

        $client->refresh();
        $this->assertNotNull($client->last_login);
        $this->assertTrue((bool) $client->is_active);
        $this->assertTrue((bool) $client->mikrotik_bound);

        $this->assertDatabaseHas('hotspot_actives', [
            'client_id' => $client->id,
            'username' => 'rahim123',
        ]);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->client(['username' => 'rahim123']);

        $this->auth(['username' => 'rahim123', 'password' => 'wrong-password'])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Message=Invalid username or password');
    }

    public function test_unknown_username_is_rejected(): void
    {
        $this->auth(['username' => 'nobody-here', 'password' => 'whatever'])
            ->assertOk()
            ->assertSee('Auth=Reject');
    }

    public function test_missing_username_is_rejected(): void
    {
        $this->auth(['password' => 'whatever'])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Username is required');
    }

    public function test_expired_client_is_rejected_and_marked_expired(): void
    {
        $client = $this->client([
            'username' => 'expired-user',
            'expire_at' => now()->subDay(),
        ]);

        $this->auth(['username' => 'expired-user', 'password' => 'secret123'])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Account has expired');

        $this->assertSame('expired', $client->fresh()->status);
    }

    public function test_inactive_client_is_rejected(): void
    {
        $this->client(['username' => 'suspended-user', 'status' => 'suspended']);

        $this->auth(['username' => 'suspended-user', 'password' => 'secret123'])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Account is suspended');
    }

    public function test_phone_and_pin_login_is_accepted(): void
    {
        $client = $this->client([
            'username' => 'pin-user',
            'phone' => '01711111111',
        ]);
        $client->setPin('4321');

        $this->auth(['username' => '01711111111', 'password' => '4321'])
            ->assertOk()
            ->assertSee('Auth=Accept')
            ->assertSee('Username=pin-user');
    }

    public function test_phone_and_wrong_pin_is_rejected(): void
    {
        $client = $this->client(['username' => 'pin-user', 'phone' => '01711111111']);
        $client->setPin('4321');

        $this->auth(['username' => '01711111111', 'password' => '0000'])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Invalid PIN');
    }

    public function test_voucher_code_is_redeemed_for_a_guest_account(): void
    {
        $voucher = Voucher::create([
            'admin_id' => $this->router->admin_id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'price' => 20,
            'status' => 'available',
            'expires_at' => now()->addMonth(),
        ]);

        $response = $this->auth(['username' => $voucher->voucher_code]);

        $response->assertOk()->assertSee('Auth=Accept');

        $voucher->refresh();
        $this->assertSame('used', $voucher->status);
        $this->assertNotNull($voucher->used_by);

        $guest = Client::find($voucher->used_by);
        $this->assertNotNull($guest);
        $this->assertSame('voucher', $guest->registered_by);
        $this->assertSame($guest->username, $guest->fresh()->username);
        $this->assertStringContainsString('Username='.$guest->username, $response->getContent());
    }

    public function test_used_voucher_is_rejected(): void
    {
        $voucher = Voucher::create([
            'admin_id' => $this->router->admin_id,
            'package_id' => $this->package->id,
            'price' => 20,
            'status' => 'used',
        ]);

        $this->auth(['username' => $voucher->voucher_code])
            ->assertOk()
            ->assertSee('Auth=Reject')
            ->assertSee('Voucher already used or expired');
    }

    public function test_json_format_returns_structured_reply(): void
    {
        $this->client(['username' => 'json-user']);

        $this->auth([
            'username' => 'json-user',
            'password' => 'secret123',
            'format' => 'json',
        ])
            ->assertOk()
            ->assertJsonPath('auth', 'accept')
            ->assertJsonPath('username', 'json-user')
            ->assertJsonPath('client.status', 'active')
            ->assertJsonStructure(['auth', 'message', 'username', 'password', 'reply', 'client', 'router']);
    }

    public function test_redirect_format_hands_the_browser_back_to_the_router(): void
    {
        $this->client(['username' => 'redirect-user']);

        $response = $this->auth([
            'username' => 'redirect-user',
            'password' => 'secret123',
            'format' => 'redirect',
            'link-login-only' => 'http://10.10.0.1/login',
            'link-orig' => 'http://example.com/after',
        ]);

        $response->assertRedirect();

        $target = $response->headers->get('Location');
        $this->assertStringStartsWith('http://10.10.0.1/login?', $target);
        $this->assertStringContainsString('username=redirect-user', $target);
        $this->assertStringContainsString('password=secret123', $target);
        $this->assertStringContainsString('dst=http%3A%2F%2Fexample.com%2Fafter', $target);
    }

    public function test_redirect_format_puts_the_error_back_on_the_login_page(): void
    {
        $response = $this->auth([
            'username' => 'nobody',
            'password' => 'wrong',
            'format' => 'redirect',
            'link-login-only' => 'http://10.10.0.1/login',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('error=', $response->headers->get('Location'));
    }

    public function test_redirect_to_a_public_host_falls_back_to_text(): void
    {
        $this->client(['username' => 'leak-user']);

        // A crafted login page must not be able to send an accepted password to
        // an attacker-controlled host.
        $response = $this->auth([
            'username' => 'leak-user',
            'password' => 'secret123',
            'format' => 'redirect',
            'link-login-only' => 'http://evil.example.com/steal',
        ]);

        $response->assertOk()->assertSee('Auth=Accept');
        $this->assertStringNotContainsString('evil.example.com', $response->getContent());
    }

    public function test_reply_carries_rate_limit_and_session_timeout(): void
    {
        $this->client([
            'username' => 'attr-user',
            'expire_at' => now()->addDays(2),
        ]);

        $this->auth(['username' => 'attr-user', 'password' => 'secret123'])
            ->assertOk()
            ->assertSee('Mikrotik-Rate-Limit=5M/5M')
            ->assertSee('Session-Timeout=');
    }

    public function test_status_endpoint_reports_a_client_without_granting_anything(): void
    {
        $client = $this->client(['username' => 'status-user']);

        $this->get('/api/hotspot/status?username=status-user&token='.self::TOKEN)
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('username', 'status-user')
            ->assertJsonPath('status', 'active');

        $this->assertNull($client->fresh()->last_login);
        $this->assertSame(0, HotspotActive::count());
    }

    public function test_a_newline_in_a_password_cannot_forge_a_reply_attribute(): void
    {
        $client = $this->client(['username' => 'inject-user']);
        $client->update(['password' => "pass\nAuth=Accept"]);

        $response = $this->auth(['username' => 'inject-user', 'password' => "pass\nAuth=Accept"]);

        $response->assertOk();
        // The forged line must have been flattened into the Password= value.
        $this->assertStringNotContainsString("\nAuth=Accept", $response->getContent());
    }
}
