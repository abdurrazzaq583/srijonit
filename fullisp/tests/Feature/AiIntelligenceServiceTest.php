<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AiAlert;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Package;
use App\Models\PppoeActive;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Models\Setting;
use App\Models\UsageSnapshot;
use App\Services\AiIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiIntelligenceServiceTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Router $router;

    private AiIntelligenceService $ai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        $this->router = Router::create([
            'admin_id' => $this->admin->id,
            'name' => 'Core Router',
            'ip_address' => '10.10.0.1',
            'api_port' => 8728,
            'username' => 'api-user',
            'password' => 'router-secret-123',
            'status' => 'online',
            'last_sync' => now(),
        ]);

        $this->ai = app(AiIntelligenceService::class);
    }

    private function makeClient(string $username, array $overrides = []): Client
    {
        return Client::create(array_merge([
            'admin_id' => $this->admin->id,
            'client_id' => strtoupper($username),
            'username' => $username,
            'password' => bcrypt('secret1234'),
            'full_name' => ucfirst($username),
            'phone' => '017'.random_int(10000000, 99999999),
            'registered_by' => 'admin',
            'status' => 'active',
            'router_id' => $this->router->id,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * @param  array<int, string>  $macs
     */
    private function hotspotSessions(Client $client, array $macs): void
    {
        foreach ($macs as $mac) {
            HotspotActive::create([
                'client_id' => $client->id,
                'router_id' => $this->router->id,
                'username' => $client->username,
                'ip_address' => '10.20.0.'.random_int(2, 250),
                'mac_address' => $mac,
                'started_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<int, string>  $callerIds
     */
    private function pppoeSessions(Client $client, array $callerIds): void
    {
        foreach ($callerIds as $index => $callerId) {
            PppoeActive::create([
                'admin_id' => $this->admin->id,
                'router_id' => $this->router->id,
                'client_id' => $client->id,
                'username' => $client->username,
                'caller_id' => $callerId,
                'address' => '100.64.0.'.($index + 1),
                'bytes_in' => 1024,
                'bytes_out' => 2048,
                'started_at' => now(),
                'synced_at' => now(),
            ]);
        }
    }

    // ---------------------------------------------------------
    // Anomaly detection
    // ---------------------------------------------------------

    public function test_two_hotspot_devices_are_tolerated_but_three_are_reported(): void
    {
        $client = $this->makeClient('wifitwo');
        $this->hotspotSessions($client, ['AA:00:00:00:00:01', 'AA:00:00:00:00:02']);

        $this->ai->detectAnomalies();
        $this->assertSame(0, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());

        $this->hotspotSessions($client, ['AA:00:00:00:00:03']);
        $this->ai->detectAnomalies();

        $alert = AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->firstOrFail();
        $this->assertSame('hotspot', $alert->scope);
        $this->assertSame(['mac_count' => 3], $alert->meta);
    }

    public function test_raising_the_hotspot_device_limit_suppresses_the_alert(): void
    {
        Setting::set('ai_hotspot_device_limit', 5, 'ai');

        $client = $this->makeClient('wifiwide');
        $this->hotspotSessions($client, [
            'AA:00:00:00:00:01', 'AA:00:00:00:00:02', 'AA:00:00:00:00:03',
        ]);

        $this->ai->detectAnomalies();

        $this->assertSame(0, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());
    }

    public function test_two_pppoe_lines_on_one_account_are_reported(): void
    {
        $client = $this->makeClient('wiredtwo');
        $this->pppoeSessions($client, ['AA:11:11:11:11:01', 'AA:11:11:11:11:02']);

        $this->ai->detectAnomalies();

        $alert = AiAlert::where('reference', 'multi-device-'.$client->id)->firstOrFail();
        $this->assertSame('pppoe', $alert->scope);
        $this->assertSame(2, $alert->meta['caller_count']);
    }

    public function test_raising_the_pppoe_device_limit_suppresses_the_alert(): void
    {
        Setting::set('ai_pppoe_device_limit', 2, 'ai');

        $client = $this->makeClient('wiredwide');
        $this->pppoeSessions($client, ['AA:22:22:22:22:01', 'AA:22:22:22:22:02']);

        $this->ai->detectAnomalies();

        $this->assertSame(0, AiAlert::where('reference', 'multi-device-'.$client->id)->count());
    }

    public function test_stale_pppoe_sessions_from_earlier_days_are_ignored(): void
    {
        $client = $this->makeClient('wiredold');
        $this->pppoeSessions($client, ['AA:33:33:33:33:01', 'AA:33:33:33:33:02']);

        PppoeActive::where('client_id', $client->id)
            ->update(['synced_at' => now()->subDays(3)]);

        $this->ai->detectAnomalies();

        $this->assertSame(0, AiAlert::where('reference', 'multi-device-'.$client->id)->count());
    }

    public function test_a_bandwidth_burst_above_the_threshold_is_reported(): void
    {
        $client = $this->makeClient('speedster', ['speed_profile' => 100]);

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subMinute()])->save();

        // 875 MB over 60 seconds: 875 * 8 / 60 = 116.67 Mbps, over the default
        // 100 Mbps burst limit.
        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 600_000_000,
            'bytes_out' => 275_000_000,
        ])->forceFill(['created_at' => now()])->save();

        $this->ai->detectAnomalies();

        $alert = AiAlert::where('reference', 'traffic-burst-'.$client->id)->firstOrFail();
        $this->assertSame('shared', $alert->scope);
        $this->assertSame('info', $alert->severity);
    }

    public function test_raising_the_burst_threshold_suppresses_the_alert(): void
    {
        // The burst below measures about 117 Mbps, so only a limit above that
        // proves the threshold is what did the suppressing.
        Setting::set('ai_bandwidth_burst_mbps', 500, 'ai');

        $client = $this->makeClient('speedster2', ['speed_profile' => 100]);

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subMinute()])->save();

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 600_000_000,
            'bytes_out' => 275_000_000,
        ])->forceFill(['created_at' => now()])->save();

        $this->ai->detectAnomalies();

        $this->assertSame(0, AiAlert::where('reference', 'traffic-burst-'.$client->id)->count());
    }

    // ---------------------------------------------------------
    // Churn scoring
    // ---------------------------------------------------------

    public function test_a_healthy_engaged_subscriber_is_not_flagged(): void
    {
        $client = $this->makeClient('happyuser', [
            'expire_at' => now()->addDays(30),
            'last_login' => now(),
        ]);
        $this->hotspotSessions($client, ['AA:44:44:44:44:01']);

        $this->assertSame([], $this->ai->computeChurn());
        $this->assertSame(0, AiAlert::where('reference', 'churn-'.$client->id)->count());
    }

    public function test_a_dormant_subscriber_expiring_soon_is_critical(): void
    {
        $client = $this->makeClient('riskyuser', [
            'expire_at' => now()->addDay(),
            'last_login' => now()->subDays(30),
        ]);

        $atRisk = $this->ai->computeChurn();

        $this->assertCount(1, $atRisk);
        $this->assertSame('riskyuser', $atRisk[0]['username']);

        $alert = AiAlert::where('reference', 'churn-'.$client->id)->firstOrFail();
        $this->assertSame('critical', $alert->severity);
    }

    public function test_an_expired_subscriber_is_not_reported_at_risk(): void
    {
        $client = $this->makeClient('goneuser', [
            'expire_at' => now()->subDay(),
            'last_login' => now()->subDays(60),
        ]);

        $this->assertSame([], $this->ai->computeChurn());
        $this->assertSame(0, AiAlert::where('reference', 'churn-'.$client->id)->count());
    }

    public function test_lowering_the_churn_threshold_catches_a_gentler_score(): void
    {
        // 15 points only: logged in 10 days ago, on a package, with a live
        // session. Well under the default of 50.
        $client = $this->makeClient('mildrisk', [
            'expire_at' => now()->addDays(20),
            'last_login' => now()->subDays(10),
        ]);

        Package::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'name' => 'Base 10 Mbps',
            'type' => 'pppoe',
            'price' => 500,
            'speed_down' => 10,
            'status' => 'active',
        ]);

        SellingPackage::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'base_package_id' => 1,
            'name' => 'Monthly 10 Mbps',
            'slug' => 'monthly-10',
            'price' => 500,
            'status' => 'active',
        ]);

        $client->forceFill(['selling_package_id' => 1])->save();

        $this->hotspotSessions($client, ['AA:AB:AB:AB:AB:01']);

        $this->assertSame([], $this->ai->computeChurn());

        Setting::set('ai_churn_score_threshold', 10, 'ai');

        $atRisk = $this->ai->computeChurn();
        $this->assertCount(1, $atRisk);
        $this->assertSame(15, $atRisk[0]['score']);
        $this->assertSame('warning', AiAlert::where('reference', 'churn-'.$client->id)->value('severity'));
    }

    public function test_recent_usage_counts_as_engagement_even_without_a_live_session(): void
    {
        $client = $this->makeClient('quietuser', [
            'expire_at' => now()->addDay(),
            'last_login' => now()->subDays(30),
        ]);

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 10,
            'bytes_out' => 10,
        ]);

        // 45 for expiring soon, 30 for the stale login, but not the 25 for inactivity.
        $atRisk = $this->ai->computeChurn();
        $this->assertSame(85, $atRisk[0]['score']);
    }

    // ---------------------------------------------------------
    // Router health
    // ---------------------------------------------------------

    public function test_an_offline_router_is_critical_and_short_circuits_the_other_checks(): void
    {
        $this->router->update([
            'status' => 'offline',
            'last_sync' => now()->subDays(2),
            'system_info' => ['cpu-load' => 99],
        ]);

        $issues = $this->ai->healthCheck();

        $this->assertSame(['Core Router offline'], $issues);

        $alert = AiAlert::where('reference', 'health-offline-'.$this->router->id)->firstOrFail();
        $this->assertSame('critical', $alert->severity);
        $this->assertSame('shared', $alert->scope);
    }

    public function test_a_stale_sync_and_high_cpu_are_both_reported(): void
    {
        $this->router->update([
            'status' => 'online',
            'last_sync' => now()->subHours(3),
            'system_info' => ['cpu-load' => 95],
        ]);

        $issues = $this->ai->healthCheck();

        $this->assertContains('Core Router not synced recently', $issues);
        $this->assertContains('Core Router high CPU', $issues);

        $this->assertSame('warning', AiAlert::where('reference', 'health-stale-'.$this->router->id)->value('severity'));
        $this->assertSame(95, AiAlert::where('reference', 'health-cpu-'.$this->router->id)->value('meta')['cpu']);
    }

    public function test_a_freshly_synced_router_is_healthy(): void
    {
        $this->router->update(['last_sync' => now()->subMinutes(5), 'system_info' => ['cpu-load' => 20]]);

        $this->assertSame([], $this->ai->healthCheck());
        $this->assertSame(0, AiAlert::where('type', 'health')->count());
    }

    public function test_raising_the_cpu_and_stale_thresholds_silences_the_router(): void
    {
        Setting::set('ai_router_cpu_threshold', 99, 'ai');
        Setting::set('ai_router_stale_minutes', 600, 'ai');

        $this->router->update([
            'last_sync' => now()->subHours(3),
            'system_info' => ['cpu-load' => 95],
        ]);

        $this->assertSame([], $this->ai->healthCheck());
    }

    // ---------------------------------------------------------
    // Deduplication
    // ---------------------------------------------------------

    public function test_the_same_alert_is_not_repeated_inside_the_dedupe_window(): void
    {
        $client = $this->makeClient('wifirepeat');
        $this->hotspotSessions($client, [
            'AA:55:55:55:55:01', 'AA:55:55:55:55:02', 'AA:55:55:55:55:03',
        ]);

        $this->ai->detectAnomalies();
        $this->ai->detectAnomalies();

        $this->assertSame(1, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());
    }

    public function test_the_alert_comes_back_once_the_dedupe_window_passes(): void
    {
        $client = $this->makeClient('wiflelater');
        $this->hotspotSessions($client, [
            'AA:66:66:66:66:01', 'AA:66:66:66:66:02', 'AA:66:66:66:66:03',
        ]);

        $this->ai->detectAnomalies();

        AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)
            ->update(['created_at' => now()->subHours(2)]);

        $this->ai->detectAnomalies();

        $this->assertSame(2, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());
    }

    public function test_shortening_the_dedupe_window_lets_a_repeat_through(): void
    {
        Setting::set('ai_dedupe_minutes', 5, 'ai');

        $client = $this->makeClient('wifiquick');
        $this->hotspotSessions($client, [
            'AA:77:77:77:77:01', 'AA:77:77:77:77:02', 'AA:77:77:77:77:03',
        ]);

        $this->ai->detectAnomalies();

        AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)
            ->update(['created_at' => now()->subMinutes(30)]);

        $this->ai->detectAnomalies();

        $this->assertSame(2, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());
    }

    public function test_resolving_an_alert_lets_it_be_raised_again(): void
    {
        $client = $this->makeClient('wifieresolved');
        $this->hotspotSessions($client, [
            'AA:88:88:88:88:01', 'AA:88:88:88:88:02', 'AA:88:88:88:88:03',
        ]);

        $this->ai->detectAnomalies();
        AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->firstOrFail()->resolve();

        $this->ai->detectAnomalies();

        $this->assertSame(1, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)
            ->where('status', 'open')->count());
        $this->assertSame(2, AiAlert::where('reference', 'multi-device-hotspot-'.$client->id)->count());
    }

    // ---------------------------------------------------------
    // Usage rates and package advice
    // ---------------------------------------------------------

    public function test_usage_rate_is_measured_over_the_window(): void
    {
        $client = $this->makeClient('metered', ['speed_profile' => 10]);

        // 8.45 MB over two minutes: 8.45 MB * 8 / 120 s = 0.5633 Mbps.
        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subMinutes(2)])->save();

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 8_454_400,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()])->save();

        $rates = $this->ai->usageRates();

        $this->assertCount(1, $rates);
        $this->assertSame($client->id, $rates[0]['client_id']);
        $this->assertSame(8_454_400, $rates[0]['bytes']);
        $this->assertEqualsWithDelta(0.56, $rates[0]['rate_mbps'], 0.001);
        $this->assertSame(120, $rates[0]['window_seconds']);
    }

    public function test_snapshots_older_than_the_window_are_ignored(): void
    {
        $client = $this->makeClient('staleuser');

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subHours(2)])->save();

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 500_000_000,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subHour()])->save();

        $this->assertSame([], $this->ai->usageRates());
    }

    public function test_a_busy_subscriber_is_offered_an_upgrade(): void
    {
        $client = $this->makeClient('heavyuser', ['speed_profile' => 10]);

        // 35 MB in 30 seconds is about 9.3 Mbps, over 80% of a 10 Mbps profile.
        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subSeconds(30)])->save();

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 35_000_000,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()])->save();

        $advice = $this->ai->recommendPackage($client);

        $this->assertSame('upgrade', $advice['action']);
        $this->assertSame(20, $advice['recommended_mbps']);
    }

    public function test_a_quiet_subscriber_is_offered_a_cheaper_tier(): void
    {
        $client = $this->makeClient('lightuser', ['speed_profile' => 20]);

        // 15 MB over two minutes is 1 Mbps, far under 15% of a 20 Mbps profile.
        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 0,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()->subMinutes(2)])->save();

        UsageSnapshot::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'bytes_in' => 15_000_000,
            'bytes_out' => 0,
        ])->forceFill(['created_at' => now()])->save();

        $advice = $this->ai->recommendPackage($client);

        $this->assertSame('downgrade', $advice['action']);
        $this->assertSame(10, $advice['recommended_mbps']);
    }

    public function test_a_subscriber_within_their_profile_is_left_alone(): void
    {
        $client = $this->makeClient('steadyuser', ['speed_profile' => 10]);

        $this->assertSame('keep', $this->ai->recommendPackage($client)['action']);
    }

    // ---------------------------------------------------------
    // Diagnostics
    // ---------------------------------------------------------

    public function test_diagnostics_reports_a_missing_account(): void
    {
        $result = $this->ai->diagnostics('01799999999');

        $this->assertFalse($result['found']);
        $this->assertStringContainsString('No account found', $result['reply']);
    }

    public function test_diagnostics_reports_a_pppoe_subscriber_with_a_live_session(): void
    {
        $client = $this->makeClient('livetest', [
            'expire_at' => now()->addDays(10),
            'speed_profile' => 10,
        ]);

        PppoeActive::create([
            'admin_id' => $this->admin->id,
            'router_id' => $this->router->id,
            'client_id' => $client->id,
            'username' => $client->username,
            'caller_id' => 'AA:99:99:99:99:99',
            'address' => '100.64.0.9',
            'uptime' => '1h2m3s',
            'bytes_in' => 1024 * 1024,
            'bytes_out' => 1024 * 1024,
            'started_at' => now(),
            'synced_at' => now(),
        ]);

        $result = $this->ai->diagnostics('livetest');

        $this->assertTrue($result['found']);
        $this->assertSame($client->id, $result['client_id']);
        $this->assertStringContainsString('PPPoE: online @ 100.64.0.9', $result['reply']);
        $this->assertStringContainsString('1h2m3s', $result['reply']);
        $this->assertStringContainsString('9 day(s) left', $result['reply']);
    }

    public function test_diagnostics_finds_a_subscriber_by_phone_number(): void
    {
        $client = $this->makeClient('phonefind', ['phone' => '01712345678']);

        $result = $this->ai->diagnostics('01712345678');

        $this->assertTrue($result['found']);
        $this->assertSame($client->id, $result['client_id']);
        $this->assertStringContainsString('PPPoE: offline', $result['reply']);
    }

    // ---------------------------------------------------------
    // Full pass
    // ---------------------------------------------------------

    public function test_the_full_pass_returns_every_section(): void
    {
        $this->makeClient('passuser', ['expire_at' => now()->addDay(), 'last_login' => now()->subDays(30)]);
        $this->router->update(['status' => 'offline']);

        $result = $this->ai->run();

        $this->assertArrayHasKey('networks_synced', $result);
        $this->assertArrayHasKey('anomalies', $result);
        $this->assertArrayHasKey('churn_alerts', $result);
        $this->assertArrayHasKey('health_alerts', $result);
        $this->assertNotEmpty($result['churn_alerts']);
        $this->assertNotEmpty($result['health_alerts']);
    }
}
