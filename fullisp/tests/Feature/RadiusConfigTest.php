<?php

namespace Tests\Feature;

use App\Models\SuperSetting;
use App\Services\RadiusConfig;
use App\Services\RadiusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RadiusConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RadiusConfig::flush();
    }

    protected function tearDown(): void
    {
        RadiusConfig::flush();

        parent::tearDown();
    }

    public function test_it_falls_back_to_the_environment_when_nothing_is_stored(): void
    {
        config(['radius.server' => 'env.example.test', 'radius.secret' => 'env-secret']);

        $this->assertSame('env.example.test', RadiusConfig::get('server'));
        $this->assertSame('env-secret', RadiusConfig::get('secret'));
    }

    public function test_the_super_admin_saved_host_and_secret_win(): void
    {
        config(['radius.server' => 'env.example.test', 'radius.secret' => 'env-secret']);

        SuperSetting::set('radius_host', '10.0.0.5', 'system');
        SuperSetting::set('radius_shared_secret', 'db-secret', 'system');

        $this->assertSame('10.0.0.5', RadiusConfig::get('server'));
        $this->assertSame('db-secret', RadiusConfig::get('secret'));
    }

    public function test_radius_service_is_built_from_the_super_admin_settings(): void
    {
        config(['radius.enabled' => true]);

        SuperSetting::set('radius_host', '10.0.0.5', 'system');
        SuperSetting::set('radius_shared_secret', 'db-secret', 'system');

        $service = new RadiusService;

        $this->assertTrue($service->isEnabled());
        $this->assertSame('10.0.0.5', $service->server());
        $this->assertSame('db-secret', $service->secret());
    }

    public function test_saving_settings_takes_effect_without_a_reboot(): void
    {
        config(['radius.server' => '10.0.0.5']);

        $this->assertSame('10.0.0.5', RadiusConfig::get('server'));

        // Same process, new value: the memoised value must not be reused.
        SuperSetting::set('radius_host', '10.0.0.6', 'system');
        RadiusConfig::flush();

        $this->assertSame('10.0.0.6', RadiusConfig::get('server'));
    }

    public function test_it_survives_an_unreachable_database(): void
    {
        config(['radius.server' => 'env.example.test']);

        $original = config('database.default');

        // A connection that resolves but cannot connect, which is what the
        // settings lookup sees before migrate has ever run.
        config([
            'database.connections.radius_config_unreachable' => [
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => '3306',
                'database' => 'radius_config_not_a_database',
                'username' => 'nobody',
                'password' => 'nothing',
            ],
            'database.default' => 'radius_config_unreachable',
        ]);

        try {
            $this->assertSame('env.example.test', RadiusConfig::get('server'));
        } finally {
            config(['database.default' => $original]);
            DB::purge('radius_config_unreachable');
        }
    }

    public function test_the_canonical_shared_secret_name_wins_over_the_legacy_one(): void
    {
        config(['radius.secret' => 'env-secret']);

        SuperSetting::set('radius_secret', 'legacy-secret', 'system');
        SuperSetting::set('radius_shared_secret', 'canonical-secret', 'system');

        $this->assertSame('canonical-secret', RadiusConfig::get('secret'));
    }

    public function test_the_legacy_secret_name_still_works_on_its_own(): void
    {
        config(['radius.secret' => 'env-secret']);

        SuperSetting::set('radius_secret', 'legacy-secret', 'system');

        $this->assertSame('legacy-secret', RadiusConfig::get('secret'));
    }

    public function test_an_empty_stored_value_falls_through_to_the_environment(): void
    {
        config(['radius.server' => 'env.example.test']);

        SuperSetting::set('radius_host', '', 'system');

        $this->assertSame('env.example.test', RadiusConfig::get('server'));
    }
}
