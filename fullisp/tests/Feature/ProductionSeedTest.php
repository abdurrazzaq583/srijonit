<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\HotspotServer;
use App\Models\LoginPage;
use App\Models\PaymentGateway;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulate a production environment for the seeder.
        $this->app['env'] = 'production';
    }

    public function test_production_seeding_creates_the_platform_but_no_demo_devices(): void
    {
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        // The platform itself is seeded.
        $this->assertDatabaseCount('super_admins', 1);
        $this->assertGreaterThan(0, Setting::count());
        $this->assertGreaterThan(0, PaymentGateway::count());
        $this->assertGreaterThan(0, LoginPage::count());

        // No fictitious hardware or subscribers.
        $this->assertSame(0, Router::count(), 'Demo routers must not be seeded in production.');
        $this->assertSame(0, Client::count(), 'Demo clients must not be seeded in production.');
        $this->assertSame(0, HotspotServer::count(), 'Demo hotspot servers must not be seeded in production.');
        $this->assertSame(0, Subscription::count());
    }

    public function test_demo_seeding_is_opt_in(): void
    {
        config(['app.env' => 'production']);
        putenv('SEED_DEMO_DATA=true');

        try {
            $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

            $this->assertGreaterThan(0, Router::count(), 'SEED_DEMO_DATA=true should bring the demo devices in.');
        } finally {
            putenv('SEED_DEMO_DATA');
        }
    }
}
