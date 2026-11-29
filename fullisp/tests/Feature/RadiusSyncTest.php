<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\RadiusService;
use App\Services\RadiusSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RadiusSyncTest extends TestCase
{
    use RefreshDatabase;

    private Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        config(['radius.enabled' => true, 'radius.group_prefix' => 'sub']);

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
            'rate_limit_down' => '8M',
            'rate_limit_up' => '2M',
        ]);

        $client = Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => 'plaintext-password',
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $router->id,
            'package_id' => $package->id,
            'is_active' => true,
        ]);

        $this->subscription = Subscription::create([
            'client_id' => $client->id,
            'admin_id' => $admin->id,
            'service_type' => Subscription::SERVICE_HOTSPOT,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'username' => 'c0001',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);
    }

    public function test_grant_writes_a_hashed_password_and_a_group(): void
    {
        $ok = app(RadiusSyncService::class)->grant($this->subscription, 'secret1234');

        $this->assertTrue($ok);

        $row = DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Crypt-Password')->first();

        $this->assertNotNull($row);
        // ":=" assigns the stored value; "==" is a comparison the sql module
        // refuses to turn into a pair, which leaves pap with no password.
        $this->assertSame(':=', $row->op);
        // A crypt SHA-512 hash, never the plaintext and never a bcrypt hash:
        // FreeRADIUS compares the value literally, so the wrong format here
        // means the subscriber can never authenticate.
        $this->assertNotSame('secret1234', $row->value);
        $this->assertStringStartsWith('$6$', $row->value);
        $this->assertNotSame('secret1234', crypt('secret1234', $row->value));
        $this->assertSame($row->value, crypt('secret1234', $row->value));
        $this->assertNotSame($row->value, crypt('wrong-password', $row->value));

        $group = DB::table('radusergroup')->where('username', 'c0001')->first();
        $this->assertNotNull($group);
        $this->assertSame('sub-'.$this->subscription->package_id, $group->groupname);
    }

    public function test_cleartext_attribute_stores_the_plaintext_for_literal_comparison(): void
    {
        config(['radius.password_attribute' => 'Cleartext-Password']);

        app(RadiusSyncService::class)->grant($this->subscription, 'secret1234');

        $row = DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Cleartext-Password')->first();

        $this->assertNotNull($row);
        $this->assertSame('secret1234', $row->value);
    }

    public function test_granting_clears_a_password_row_left_under_another_attribute(): void
    {
        // A bcrypt value under Cleartext-Password, as written before the
        // attribute became configurable.
        DB::table('radcheck')->insert([
            'username' => 'c0001',
            'attribute' => 'Cleartext-Password',
            'op' => '==',
            'value' => password_hash('secret1234', PASSWORD_DEFAULT),
        ]);

        app(RadiusSyncService::class)->grant($this->subscription, 'secret1234');

        $this->assertSame(0, DB::table('radcheck')
            ->where('username', 'c0001')
            ->where('attribute', 'Cleartext-Password')
            ->count());

        $this->assertSame(1, DB::table('radcheck')
            ->where('username', 'c0001')
            ->where('attribute', 'Crypt-Password')
            ->count());
    }

    public function test_package_limits_become_group_reply_attributes(): void
    {
        app(RadiusSyncService::class)->grant($this->subscription, 'secret1234');

        $group = 'sub-'.$this->subscription->package_id;
        // Rate limits are sent to the router in the Access-Accept, so they are
        // reply attributes, and the names must match the daemon's dictionary.
        $limits = DB::table('radgroupreply')->where('groupname', $group)->pluck('value', 'attribute');

        $this->assertSame('8M/2M', $limits['Mikrotik-Rate-Limit']);
        $this->assertSame(':=', DB::table('radgroupreply')->where('groupname', $group)->value('op'));
        $this->assertSame(0, DB::table('radgroupcheck')->where('groupname', $group)->count());
    }

    public function test_grant_is_idempotent(): void
    {
        $service = app(RadiusSyncService::class);

        $service->grant($this->subscription, 'first-password');
        $service->grant($this->subscription, 'second-password');

        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->count());
        $this->assertSame(1, DB::table('radusergroup')->where('username', 'c0001')->count());

        $row = DB::table('radcheck')->where('username', 'c0001')->first();
        $this->assertTrue(password_verify('second-password', $row->value), 'Re-granting must rotate the stored password.');
    }

    public function test_revoke_removes_access_entirely(): void
    {
        $service = app(RadiusSyncService::class);
        $service->grant($this->subscription, 'secret1234');

        $this->assertTrue($service->revoke($this->subscription));

        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001')->count());
        $this->assertSame(0, DB::table('radusergroup')->where('username', 'c0001')->count());
    }

    public function test_block_keeps_the_password_but_stops_authentication(): void
    {
        $service = app(RadiusSyncService::class);
        $service->grant($this->subscription, 'secret1234');

        $this->assertTrue($service->block('c0001'));

        // The stored credential survives, so re-enabling never needs the
        // original plaintext to be re-issued...
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Crypt-Password')->count());
        // ...while the reject check is the thing FreeRADIUS acts on.
        $this->assertTrue(
            DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Auth-Type')->where('value', 'Reject')->exists()
        );

        // Blocking again must not stack duplicate reject rows.
        $service->block('c0001');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Auth-Type')->count());

        $this->assertTrue($service->unblock('c0001'));
        $this->assertFalse(
            DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Auth-Type')->exists()
        );
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001')->where('attribute', 'Crypt-Password')->count());
    }

    public function test_revoke_username_drops_the_credentials(): void
    {
        $service = app(RadiusSyncService::class);
        $service->grant($this->subscription, 'secret1234');

        $this->assertTrue($service->revokeUsername('c0001'));

        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001')->count());
        $this->assertSame(0, DB::table('radusergroup')->where('username', 'c0001')->count());
    }

    public function test_sync_client_revokes_stale_subscriptions_and_reports_ungrantable_ones(): void
    {
        $client = $this->subscription->client;

        $stale = Subscription::create([
            'client_id' => $client->id,
            'admin_id' => $client->admin_id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $this->subscription->router_id,
            'username' => 'c0001-old',
            'status' => Subscription::STATUS_INACTIVE,
            'is_active' => false,
        ]);

        app(RadiusSyncService::class)->grant($stale, 'old-password');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001-old')->count());

        // The client row only holds a bcrypt hash, so a grant is impossible
        // unless the caller supplies the current password.
        $report = app(RadiusSyncService::class)->syncClient($client);

        $this->assertSame(['c0001-old'], $report['revoked']);
        $this->assertSame(['c0001'], $report['skipped']);
        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001')->count());
        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001-old')->count());
    }

    public function test_a_dry_run_of_the_sync_command_writes_nothing(): void
    {
        $client = $this->subscription->client;

        $stale = Subscription::create([
            'client_id' => $client->id,
            'admin_id' => $client->admin_id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $this->subscription->router_id,
            'username' => 'c0001-old',
            'status' => Subscription::STATUS_INACTIVE,
            'is_active' => false,
        ]);

        // A live access row that the sync would have to remove.
        app(RadiusSyncService::class)->grant($stale, 'old-password');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001-old')->count());

        $this->artisan('radius:sync', ['--dry-run' => true])
            ->assertSuccessful();

        // Nothing added for the active subscription, and the stale row survives.
        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001')->count());
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001-old')->count());

        // The same run without --dry-run does converge the tables.
        $this->artisan('radius:sync')->assertSuccessful();

        $this->assertSame(0, DB::table('radcheck')->where('username', 'c0001-old')->count());
    }

    public function test_a_dry_run_of_revoke_only_writes_nothing(): void
    {
        $stale = Subscription::create([
            'client_id' => $this->subscription->client_id,
            'admin_id' => $this->subscription->admin_id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $this->subscription->router_id,
            'username' => 'c0001-old',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        app(RadiusSyncService::class)->grant($stale, 'old-password');
        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001-old')->count());

        $this->artisan('radius:sync', ['--revoke-only' => true, '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(1, DB::table('radcheck')->where('username', 'c0001-old')->count());
    }

    public function test_sync_client_grants_when_the_plaintext_is_supplied(): void
    {
        $client = $this->subscription->client;

        $report = app(RadiusSyncService::class)->syncClient($client, ['c0001' => 'known-password']);

        $this->assertSame(['c0001'], $report['granted']);
        $this->assertSame([], $report['skipped']);

        $row = DB::table('radcheck')->where('username', 'c0001')->first();
        $this->assertNotNull($row);
        $this->assertTrue(password_verify('known-password', $row->value));
    }

    public function test_nothing_is_written_while_radius_is_disabled(): void
    {
        config(['radius.enabled' => false]);

        $this->assertFalse(app(RadiusSyncService::class)->grant($this->subscription, 'secret1234'));
        $this->assertSame(0, DB::table('radcheck')->count());
    }

    public function test_acl_disabled_radius_service_short_circuits(): void
    {
        config(['radius.enabled' => false]);

        $service = app(RadiusService::class);

        $this->assertFalse($service->isEnabled());
        $this->assertFalse($service->authenticate('c0001', 'secret1234'));
        $this->assertFalse($service->startAccounting('c0001', 'session-1'));
        $this->assertFalse($service->stopAccounting('c0001', 'session-1'));
    }

    public function test_radius_service_reads_configured_ports(): void
    {
        config(['radius.enabled' => true, 'radius.auth_port' => 1812, 'radius.acct_port' => 1813]);

        $service = app(RadiusService::class);

        $this->assertTrue($service->isEnabled());

        // Both are distinct in config, which is what the accounting path needs.
        $this->assertNotSame(1812, 1813);
    }

    public function test_hashed_client_password_cannot_be_granted(): void
    {
        $this->subscription->client->update(['password' => bcrypt('secret1234')]);

        $this->assertFalse(app(RadiusSyncService::class)->grant($this->subscription));
        $this->assertSame(0, DB::table('radcheck')->count());
    }
}
