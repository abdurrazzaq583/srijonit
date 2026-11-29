<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AiAlert;
use App\Models\Client;
use App\Models\Router;
use App\Models\Subscription;
use App\Services\AiIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiIntelligenceChurnScopeTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Router $router;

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
        ]);
    }

    /**
     * A client that scores at or above the churn threshold: expiring imminently,
     * no recent login and no recorded activity.
     */
    private function churnCandidate(string $username, string $serviceType): Client
    {
        $client = Client::create([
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
            'expire_at' => now()->addDay(),
            'last_login' => now()->subDays(30),
        ]);

        if ($serviceType !== 'none') {
            Subscription::create([
                'client_id' => $client->id,
                'admin_id' => $this->admin->id,
                'service_type' => $serviceType,
                'router_id' => $this->router->id,
                'username' => $username,
                'status' => Subscription::STATUS_ACTIVE,
                'is_active' => true,
                'expires_at' => now()->addDay(),
            ]);
        }

        return $client;
    }

    public function test_churn_alert_for_a_pppoe_subscriber_is_scoped_to_pppoe(): void
    {
        $client = $this->churnCandidate('pppoeboi', Subscription::SERVICE_PPPOE);

        $atRisk = app(AiIntelligenceService::class)->computeChurn();

        $this->assertSame([['username' => 'pppoeboi', 'score' => 110, 'scope' => 'pppoe']], $atRisk);

        $alert = AiAlert::where('reference', 'churn-'.$client->id)->firstOrFail();
        $this->assertSame('pppoe', $alert->scope);
    }

    public function test_churn_alert_for_a_hotspot_subscriber_is_scoped_to_hotspot(): void
    {
        $client = $this->churnCandidate('hotspotboi', Subscription::SERVICE_HOTSPOT);

        app(AiIntelligenceService::class)->computeChurn();

        $alert = AiAlert::where('reference', 'churn-'.$client->id)->firstOrFail();
        $this->assertSame('hotspot', $alert->scope);
    }

    public function test_churn_alert_is_shared_when_the_subscriber_runs_both_services(): void
    {
        $client = $this->churnCandidate('dualboi', Subscription::SERVICE_HOTSPOT);

        Subscription::create([
            'client_id' => $client->id,
            'admin_id' => $this->admin->id,
            'service_type' => Subscription::SERVICE_PPPOE,
            'router_id' => $this->router->id,
            'username' => 'dualboi',
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
            'expires_at' => now()->addDay(),
        ]);

        app(AiIntelligenceService::class)->computeChurn();

        $alert = AiAlert::where('reference', 'churn-'.$client->id)->firstOrFail();
        $this->assertSame('shared', $alert->scope);
    }

    public function test_churn_alert_is_shared_when_the_subscriber_has_no_subscription(): void
    {
        $client = $this->churnCandidate('nosubboi', 'none');

        app(AiIntelligenceService::class)->computeChurn();

        $alert = AiAlert::where('reference', 'churn-'.$client->id)->firstOrFail();
        $this->assertSame('shared', $alert->scope);
    }
}
