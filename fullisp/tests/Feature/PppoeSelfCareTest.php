<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PppoeSelfCareRequest;
use App\Models\PppoeSupportTicket;
use App\Models\PppoeUser;
use App\Models\Router;
use App\Models\Setting;
use App\Support\SelfCareSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers the PPPoE self-care client portal: username/password login, the
 * dashboard render, the /state polling payload gating, the admin settings
 * screen (per-content toggles), support tickets and client requests.
 */
class PppoeSelfCareTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'username' => 'selfcareadmin',
            'email' => 'selfcareadmin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Self Care Admin',
            'role' => 'admin',
        ]);
    }

    private function client(Admin $admin, Router $router, array $overrides = []): PppoeUser
    {
        return PppoeUser::create(array_merge([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'username' => 'selfcareclient',
            'password' => 'secret',
            'profile' => 'default',
            'client_name' => 'Self Care Client',
            'phone_number' => '01700000000',
            'software_client_id' => 'CL-2001',
            'is_disabled' => false,
        ], $overrides));
    }

    private function routerFor(Admin $admin, array $overrides = []): Router
    {
        return Router::create(array_merge([
            'admin_id' => $admin->id,
            'name' => 'Unreachable Router',
            'ip_address' => '127.0.0.1',
            'api_port' => 1,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'offline',
        ], $overrides));
    }

    public function test_guest_visits_the_selfcare_login_screen(): void
    {
        $this->get(route('selfcare.login'))
            ->assertOk()
            ->assertSee('Log In')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false);
    }

    public function test_a_guest_is_redirected_to_the_login_screen_for_dashboard_access(): void
    {
        $this->get(route('selfcare.dashboard'))
            ->assertRedirect(route('selfcare.login'));
    }

    public function test_a_client_can_log_in_with_their_pppoe_credentials(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->from(route('selfcare.login'))
            ->post(route('selfcare.login.submit'), [
                'username' => 'selfcareclient',
                'password' => 'secret',
            ])
            ->assertRedirect(route('selfcare.dashboard'));

        $this->assertAuthenticatedAs($user, 'pppoe');
    }

    public function test_an_incorrect_password_is_rejected(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $this->client($admin, $router);

        $this->from(route('selfcare.login'))
            ->post(route('selfcare.login.submit'), [
                'username' => 'selfcareclient',
                'password' => 'wrong',
            ])
            ->assertRedirect(route('selfcare.login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest('pppoe');
    }

    public function test_the_dashboard_renders_for_an_authenticated_client(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($user, 'pppoe')
            ->get(route('selfcare.dashboard'))
            ->assertOk()
            ->assertSee('Self Care Client')
            ->assertSee('WiFi / PPPoE Pass')
            ->assertSee('Subscription Details')
            ->assertSee('Uptime')
            ->assertSee('Download');
    }

    public function test_the_state_endpoint_returns_the_gated_payload(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $response = $this->actingAs($user, 'pppoe')
            ->getJson(route('selfcare.state'))
            ->assertOk()
            ->assertJsonStructure([
                'flags',
                'brand',
                'user' => ['name', 'username'],
                'billing' => ['status'],
            ]);

        $this->assertArrayHasKey('password', $response->json());
    }

    public function test_disabled_content_toggles_drop_the_data_from_the_state_payload(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        Setting::set('selfcare_show_password', '0', SelfCareSettings::GROUP);
        Setting::set('selfcare_show_traffic', '0', SelfCareSettings::GROUP);
        SelfCareSettings::reset();

        $response = $this->actingAs($user, 'pppoe')
            ->getJson(route('selfcare.state'))
            ->assertOk();

        $this->assertArrayNotHasKey('password', $response->json());
        $this->assertArrayNotHasKey('traffic', $response->json());

        $this->actingAs($user, 'pppoe')
            ->get(route('selfcare.dashboard'))
            ->assertOk()
            ->assertDontSee('WiFi / PPPoE Pass')
            ->assertDontSee('Uptime');
    }

    public function test_disabling_the_portal_switches_to_the_disabled_screen(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        Setting::set('selfcare_enabled', '0', SelfCareSettings::GROUP);

        $this->get(route('selfcare.login'))->assertSee('currently disabled');

        $this->actingAs($user, 'pppoe')
            ->get(route('selfcare.dashboard'))
            ->assertSee('currently disabled');
    }

    public function test_the_admin_settings_screen_renders_and_saves_toggles(): void
    {
        $admin = $this->admin();
        $this->routerFor($admin);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.self-care'))
            ->assertOk()
            ->assertSee('Portal Settings')
            ->assertSee('App Header')
            ->assertSee('Subscription Details')
            ->assertSee('Notice Title')
            ->assertSee('name="selfcare_enabled" value="1" checked', false)
            ->assertDontSee('<x-switch', false);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.self-care'))
            ->post(route('admin.pppoe.self-care.update'), [
                'selfcare_enabled' => '1',
                'selfcare_show_password' => '0',
                'selfcare_show_traffic' => '0',
                'selfcare_show_news' => '1',
                'selfcare_notice_title' => 'Current Notice',
                'selfcare_notice_body' => 'Scheduled maintenance tonight.',
                'selfcare_support_phone' => '01900000000',
            ])
            ->assertRedirect(route('admin.pppoe.self-care'))
            ->assertSessionHas('success');

        SelfCareSettings::reset();
        $this->assertTrue(SelfCareSettings::enabled());
        $this->assertSame('Current Notice', Setting::get('selfcare_notice_title'));
        $this->assertSame('01900000000', Setting::get('selfcare_support_phone'));
        $this->assertFalse(SelfCareSettings::flag('show_password'));
        $this->assertFalse(SelfCareSettings::flag('show_traffic'));
        $this->assertTrue(SelfCareSettings::flag('show_news'));
    }

    public function test_a_client_can_create_a_support_ticket_and_the_admin_can_reply_and_close_it(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($user, 'pppoe')
            ->from(route('selfcare.dashboard'))
            ->post(route('selfcare.ticket'), [
                'subject' => 'No internet since noon',
                'message' => 'The PPPoE session keeps dropping.',
            ])
            ->assertRedirect(route('selfcare.dashboard'))
            ->assertSessionHas('success');

        $ticket = PppoeSupportTicket::where('pppoe_user_id', $user->id)->firstOrFail();
        $this->assertSame('open', $ticket->status);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.self-care'))
            ->post(route('admin.pppoe.self-care.ticket.reply', $ticket), [
                'admin_reply' => 'We are checking your port.',
            ])
            ->assertRedirect(route('admin.pppoe.self-care'));

        $ticket->refresh();
        $this->assertSame('replied', $ticket->status);
        $this->assertSame('We are checking your port.', $ticket->admin_reply);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.self-care.ticket.close', $ticket))
            ->assertRedirect(route('admin.pppoe.self-care'));

        $ticket->refresh();
        $this->assertSame('closed', $ticket->status);
    }

    public function test_a_client_can_request_a_package_change_and_an_extend_and_the_admin_can_decide(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($user, 'pppoe')
            ->from(route('selfcare.dashboard'))
            ->post(route('selfcare.package.request'), [
                'profile' => 'Fiber 20Mbps',
                'message' => 'I want a faster package.',
            ])
            ->assertRedirect(route('selfcare.dashboard'))
            ->assertSessionHas('success');

        $packageRequest = PppoeSelfCareRequest::where('pppoe_user_id', $user->id)->firstOrFail();
        $this->assertSame('package_change', $packageRequest->type);
        $this->assertSame('Fiber 20Mbps', $packageRequest->requested_value);

        $this->actingAs($user, 'pppoe')
            ->post(route('selfcare.package.request'), ['profile' => 'Another'])
            ->assertSessionHas('error');

        $this->actingAs($user, 'pppoe')
            ->post(route('selfcare.extend.request'), [
                'days' => 3,
                'message' => 'Need a short grace period.',
            ])
            ->assertRedirect(route('selfcare.dashboard'))
            ->assertSessionHas('success');

        $extendRequest = PppoeSelfCareRequest::where('pppoe_user_id', $user->id)
            ->where('type', 'extend_time')
            ->firstOrFail();
        $this->assertSame(3, $extendRequest->requested_days);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.self-care'))
            ->post(route('admin.pppoe.self-care.request.decide', $extendRequest), [
                'decision' => 'approved',
                'admin_note' => 'Granted 3 days grace.',
            ])
            ->assertRedirect(route('admin.pppoe.self-care'));

        $extendRequest->refresh();
        $this->assertSame('approved', $extendRequest->status);
        $this->assertSame('Granted 3 days grace.', $extendRequest->admin_note);
        $this->assertSame($admin->id, $extendRequest->decided_by);
    }

    public function test_the_admin_review_screen_lists_tickets_and_requests(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        PppoeSupportTicket::create([
            'admin_id' => $admin->id,
            'pppoe_user_id' => $user->id,
            'subject' => 'Billing question',
            'message' => 'Why is my bill higher?',
            'status' => PppoeSupportTicket::STATUS_OPEN,
        ]);

        PppoeSelfCareRequest::create([
            'admin_id' => $admin->id,
            'pppoe_user_id' => $user->id,
            'type' => PppoeSelfCareRequest::TYPE_PACKAGE_CHANGE,
            'requested_value' => 'Fiber 30Mbps',
            'status' => PppoeSelfCareRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.self-care'))
            ->assertOk()
            ->assertSee('Billing question')
            ->assertSee('Change Package')
            ->assertSee('Fiber 30Mbps');
    }

    public function test_an_unsupported_gateway_in_recharge_is_rejected(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($user, 'pppoe')
            ->from(route('selfcare.dashboard'))
            ->post(route('selfcare.recharge'), [
                'gateway' => 'nonexistent',
                'amount' => 100,
            ])
            ->assertRedirect(route('selfcare.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_a_client_can_log_out(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($user, 'pppoe')
            ->post(route('selfcare.logout'))
            ->assertRedirect(route('selfcare.login'));

        $this->assertGuest('pppoe');
    }

    public function test_logging_in_does_not_rehash_the_stored_crypt_password(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        $before = $user->getRawOriginal('password');

        $this->post(route('selfcare.login.submit'), [
            'username' => 'selfcareclient',
            'password' => 'secret',
        ])->assertRedirect(route('selfcare.dashboard'));

        $this->assertSame($before, $user->fresh()->getRawOriginal('password'));

        $this->post(route('selfcare.logout'))
            ->assertRedirect(route('selfcare.login'));

        $this->post(route('selfcare.login.submit'), [
            'username' => 'selfcareclient',
            'password' => 'secret',
        ])->assertRedirect(route('selfcare.dashboard'));
    }
}
