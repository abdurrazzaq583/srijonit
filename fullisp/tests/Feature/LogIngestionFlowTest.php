<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\IspPackage;
use App\Models\Router;
use App\Services\Logs\SyslogIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LogIngestionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        $package = IspPackage::create([
            'name' => 'Log smoke test',
            'user_limit' => 100,
            'price' => 0,
            'is_active' => true,
        ]);

        return Admin::create([
            'username' => 'log-smoke-admin',
            'email' => 'log-smoke@example.test',
            'password' => 'secret1234',
            'full_name' => 'Log Smoke Admin',
            'role' => 'admin',
            'package_id' => $package->id,
        ]);
    }

    public function test_admin_write_is_audited_with_sensitive_values_masked(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.pppoe.zones.store'), [
            'name' => 'SMOKE-AUDIT-ZONE',
            'remarks' => 'audit middleware smoke check',
            'api_token' => 'never-store-this-value',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('zones', [
            'admin_id' => $admin->id,
            'name' => 'SMOKE-AUDIT-ZONE',
        ]);

        $audit = DB::table('activity_logs')->where('user_id', $admin->id)->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('admin.pppoe.zones.store', $audit->action);

        $metadata = json_decode((string) $audit->metadata, true, flags: JSON_THROW_ON_ERROR);
        $this->assertContains('api_token (masked)', $metadata['input']);
        $this->assertStringNotContainsString('never-store-this-value', (string) $audit->metadata);
    }

    public function test_nat_syslog_is_mirrored_and_flushed_to_nat_storage(): void
    {
        $admin = $this->createAdmin();
        $router = Router::create([
            'admin_id' => $admin->id,
            'name' => 'SMOKE-UDP-ROUTER',
            'ip_address' => '127.0.0.9',
            'username' => 'smoke',
            'password' => 'smoke-only',
            'api_port' => '8728',
        ]);

        config(['clickhouse.enabled' => false]);
        $marker = 'SMOKE-UDP-NAT-FLOW-'.uniqid();
        $line = 'firewall,info forward: '.$marker.' in:ether1 out:bridge, proto TCP (SYN), '
            .'100.64.7.9:45678->8.8.8.8:443, '
            .'NAT (100.64.7.9:45678->203.0.113.77:45678->8.8.8.8:443), '
            .'user=smoke-subscriber, bytes=2048';

        $ingestion = app(SyslogIngestionService::class);
        $result = $ingestion->ingest($line, $router->ip_address, now()->toDateTimeString());

        $this->assertTrue($result['nat']);
        $this->assertSame($router->id, $result['router']);
        $this->assertSame(1, $ingestion->flush());

        $this->assertDatabaseHas('logs', [
            'admin_id' => $admin->id,
            'router_ip' => $router->ip_address,
            'message' => $line,
        ]);
        $this->assertDatabaseHas('btrc_activity_logs', [
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'raw_message' => $line,
        ]);
        $this->assertDatabaseHas('nat_logs', [
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'source_ip' => '100.64.7.9',
            'public_ip' => '203.0.113.77',
            'dest_ip' => '8.8.8.8',
            'protocol' => 'tcp',
            'raw_message' => $line,
        ]);
    }
}
