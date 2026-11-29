<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PppProfile;
use App\Models\Router;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the PPPoE profile endpoints against the missing service class that
 * used to turn every sync into a 500 Server Error.
 */
class PppoeProfileSyncTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'username' => 'pppoeadmin',
            'email' => 'pppoeadmin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'PPPoE Admin',
            'role' => 'admin',
        ]);
    }

    /**
     * 127.0.0.1 on port 1 is refused instantly, so this exercises the real
     * transport without waiting on a network timeout.
     */
    private function offlineRouter(Admin $admin): Router
    {
        return Router::create([
            'admin_id' => $admin->id,
            'name' => 'Unreachable Router',
            'ip_address' => '127.0.0.1',
            'api_port' => 1,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'offline',
        ]);
    }

    public function test_profile_sync_answers_with_a_flash_error_instead_of_a_server_error(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.profiles.index', $router))
            ->post(route('admin.pppoe.profiles.sync', $router));

        $response->assertRedirect(route('admin.pppoe.profiles.index', $router));
        $response->assertSessionHas('error', 'MikroTik connection failed.');
        $response->assertStatus(302);

        $this->assertDatabaseCount('ppp_profiles', 0);
    }

    public function test_user_sync_answers_with_a_flash_error_instead_of_a_server_error(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.users.index', $router))
            ->post(route('admin.pppoe.users.sync', $router));

        $response->assertRedirect(route('admin.pppoe.users.index', $router));
        $response->assertSessionHas('error', 'MikroTik connection failed.');
        $response->assertStatus(302);

        $this->assertDatabaseCount('pppoe_users', 0);
    }

    public function test_the_user_list_still_renders_when_the_router_is_unreachable(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.users.index', $router));

        $response->assertStatus(200);
    }

    public function test_the_user_list_offers_a_profile_filter_for_the_sync_form(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        PppProfile::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'mikrotik_id' => '*1',
            'name' => 'default',
        ]);
        PppProfile::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'mikrotik_id' => '*2',
            'name' => 'silver',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.users.index', $router));

        $response->assertStatus(200);
        $response->assertSee('name="profiles[]"', false);
        $response->assertSee('value="default"', false);
        $response->assertSee('value="silver"', false);
    }

    public function test_user_sync_accepts_a_profile_filter(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.users.index', $router))
            ->post(route('admin.pppoe.users.sync', $router), [
                'profiles' => ['default', 'silver'],
            ]);

        $response->assertRedirect(route('admin.pppoe.users.index', $router));
        $response->assertSessionHasNoErrors();
    }

    public function test_user_sync_rejects_an_oversized_profile_name(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.users.index', $router))
            ->post(route('admin.pppoe.users.sync', $router), [
                'profiles' => [str_repeat('x', 101)],
            ]);

        $response->assertSessionHasErrors('profiles.0');
    }

    public function test_user_sync_ignores_blank_profile_selections(): void
    {
        $admin = $this->admin();
        $router = $this->offlineRouter($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.users.index', $router))
            ->post(route('admin.pppoe.users.sync', $router), [
                'profiles' => ['', '   '],
            ]);

        $response->assertRedirect(route('admin.pppoe.users.index', $router));
        $response->assertSessionHasNoErrors();
    }

    public function test_another_admin_cannot_reach_a_router_they_do_not_own(): void
    {
        $owner = $this->admin();
        $router = $this->offlineRouter($owner);

        $intruder = Admin::create([
            'username' => 'intruder',
            'email' => 'intruder@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Other Admin',
            'role' => 'admin',
        ]);

        // The BelongsToAdmin global scope filters the route model binding, so
        // another admin's router is a 404 before the controller is reached.
        $this->actingAs($intruder, 'admin')
            ->post(route('admin.pppoe.profiles.sync', $router))
            ->assertStatus(404);

        $this->actingAs($intruder, 'admin')
            ->post(route('admin.pppoe.users.sync', $router))
            ->assertStatus(404);
    }
}
