<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\ClientCredentialService;
use App\Services\HotspotService;
use App\Services\PppoeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class ClientCredentialServiceTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Client $client;

    private Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        config(['radius.enabled' => false]);

        $this->admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        $this->router = Router::create([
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
            'router_id' => $this->router->id,
            'name' => 'Base',
            'price' => 500,
            'type' => 'monthly',
            'duration_value' => 30,
        ]);

        $this->client = Client::create([
            'admin_id' => $this->admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => bcrypt('oldpassword'),
            'full_name' => 'Test Customer',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $this->router->id,
            'package_id' => $package->id,
            'is_active' => true,
        ]);
    }

    private function activateSubscription(string $type): Subscription
    {
        return Subscription::create([
            'client_id' => $this->client->id,
            'admin_id' => $this->admin->id,
            'service_type' => $type,
            'router_id' => $this->router->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);
    }

    private function swapServices(bool $pppoeSucceeds = true, bool $hotspotSucceeds = true): void
    {
        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldReceive('processHotspotLogin')->andReturn(
            $hotspotSucceeds
                ? ['success' => true, 'message' => 'ok']
                : ['success' => false, 'message' => 'hotspot rejected the password']
        );

        $pppoe = Mockery::mock(PppoeService::class);
        $pppoe->shouldReceive('provision')->andReturn(
            $pppoeSucceeds
                ? ['success' => true, 'message' => 'ok', 'username' => 'c0001', 'password' => 'newpassword', 'profile' => 'default']
                : ['success' => false, 'message' => 'router rejected the secret']
        );

        $this->swap(HotspotService::class, $hotspot);
        $this->swap(PppoeService::class, $pppoe);
    }

    public function test_it_hashes_the_new_password(): void
    {
        $this->activateSubscription(Subscription::SERVICE_HOTSPOT);
        $this->swapServices();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword'])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpassword', $this->client->fresh()->password));
        $this->assertTrue(Hash::check('newpassword', $this->client->fresh()->getAuthPassword()));
    }

    public function test_it_pushes_the_password_to_the_pppoe_router(): void
    {
        // FreeRADIUS enabled, so the whole chain succeeds and the operator is
        // told so. The disabled case is covered by ClientCredentialWarningTest.
        config(['radius.enabled' => true]);

        $this->activateSubscription(Subscription::SERVICE_PPPOE);
        $this->swapServices();

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword']);

        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('warning');
    }

    public function test_it_reports_a_router_rejection_without_claiming_success(): void
    {
        $this->activateSubscription(Subscription::SERVICE_PPPOE);
        $this->swapServices(pppoeSucceeds: false);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword']);

        $response->assertSessionHas('error');
        $response->assertSessionMissing('success');

        // The stored hash still changes, but the operator is told it did not reach the router.
        $this->assertTrue(Hash::check('newpassword', $this->client->fresh()->password));
    }

    public function test_it_reports_when_there_is_no_active_service(): void
    {
        $this->swapServices();

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword']);

        $response->assertSessionHas('error');
    }

    public function test_a_radius_router_is_never_pushed_over_the_routeros_api(): void
    {
        config(['radius.enabled' => true]);

        $this->router->update(['auth_mode' => 'radius']);
        $this->activateSubscription(Subscription::SERVICE_HOTSPOT);

        // The RouterOS API is never consulted on a RADIUS router: the local
        // hotspot user list has to stay empty, because the router's own list is
        // what grants unauthenticated NAT access.
        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldNotReceive('processHotspotLogin');
        $this->swap(HotspotService::class, $hotspot);

        $pppoe = Mockery::mock(PppoeService::class);
        $pppoe->shouldNotReceive('provision');
        $this->swap(PppoeService::class, $pppoe);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword'])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('radcheck', [
            'username' => 'c0001',
            'attribute' => 'Crypt-Password',
            'op' => ':=',
        ]);
    }

    public function test_a_radius_grant_counts_as_provisioned_even_without_a_router_call(): void
    {
        config(['radius.enabled' => true]);

        $this->router->update(['auth_mode' => 'radius']);
        $this->activateSubscription(Subscription::SERVICE_HOTSPOT);

        $hotspot = Mockery::mock(HotspotService::class);
        $hotspot->shouldNotReceive('processHotspotLogin');
        $this->swap(HotspotService::class, $hotspot);

        $result = app(ClientCredentialService::class)->issue($this->client, 'newpassword');

        $this->assertTrue($result['applied']);
        $this->assertTrue($result['provisioned']);
        $this->assertTrue($result['radius']);
        $this->assertSame([], $result['errors']);
    }

    public function test_it_requires_a_password_of_at_least_six_characters(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'abc'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('oldpassword', $this->client->fresh()->password));
    }

    public function test_it_requires_a_password_to_be_present(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id))
            ->assertSessionHasErrors('password');
    }

    public function test_an_admin_cannot_reissue_for_another_admins_client(): void
    {
        $other = Admin::create([
            'username' => 'other',
            'email' => 'other@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Other Admin',
            'role' => 'admin',
        ]);

        $this->actingAs($other, 'admin')
            ->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword'])
            ->assertNotFound();

        $this->assertTrue(Hash::check('oldpassword', $this->client->fresh()->password));
    }

    public function test_guests_cannot_reissue_a_password(): void
    {
        $this->post(route('admin.clients.reissuePassword', $this->client->id), ['password' => 'newpassword'])
            ->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('oldpassword', $this->client->fresh()->password));
    }

    public function test_editing_a_client_with_a_password_pushes_it_to_the_router(): void
    {
        $this->activateSubscription(Subscription::SERVICE_PPPOE);
        $this->swapServices();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.clients.edit', $this->client->id))
            ->patch(route('admin.clients.update', $this->client->id), [
                'full_name' => 'Renamed Customer',
                'status' => 'active',
                'router_id' => $this->router->id,
                'password' => 'editedpassword',
            ])
            ->assertRedirect(route('admin.clients.show', $this->client->id));

        $this->assertTrue(Hash::check('editedpassword', $this->client->fresh()->password));
    }

    public function test_editing_a_client_without_a_password_keeps_the_old_one(): void
    {
        $this->activateSubscription(Subscription::SERVICE_PPPOE);
        $this->swapServices();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.clients.edit', $this->client->id))
            ->patch(route('admin.clients.update', $this->client->id), [
                'full_name' => 'Renamed Customer',
                'status' => 'active',
                'router_id' => $this->router->id,
                'password' => '',
            ])
            ->assertRedirect(route('admin.clients.show', $this->client->id));

        $this->assertTrue(Hash::check('oldpassword', $this->client->fresh()->password));
    }

    public function test_the_reissue_form_is_present_on_the_client_page(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.clients.show', $this->client->id))
            ->assertOk()
            ->assertSee('Re-issue password')
            ->assertSee('reissue-password');
    }
}
