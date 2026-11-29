<?php

namespace Tests\Feature;

use App\Models\SuperSetting;
use App\Services\RadiusConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RadiusDoctorTest extends TestCase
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

    private function configureRadius(array $overrides = []): void
    {
        config(array_merge([
            'radius.enabled' => true,
            'radius.server' => '127.0.0.1',
            'radius.secret' => 'a-real-shared-secret',
            'radius.password_attribute' => 'Crypt-Password',
        ], $overrides));
    }

    public function test_a_fully_provisioned_setup_passes(): void
    {
        $this->configureRadius();

        DB::table('radcheck')->insert([
            'username' => 'c0001',
            'attribute' => 'Crypt-Password',
            'op' => ':=',
            'value' => crypt('secret1234', '$6$rounds=10000$abcdefghijklmnop$'),
        ]);
        DB::table('radusergroup')->insert([
            'username' => 'c0001',
            'groupname' => 'sub-1',
            'priority' => 1,
        ]);

        $this->artisan('radius:doctor')
            ->assertSuccessful();
    }

    public function test_disabled_radius_is_reported(): void
    {
        $this->configureRadius(['radius.enabled' => false]);

        $this->artisan('radius:doctor')->assertFailed();
    }

    public function test_a_placeholder_secret_is_reported(): void
    {
        $this->configureRadius(['radius.secret' => 'change-me-radius-secret']);

        $this->artisan('radius:doctor')->assertFailed();
    }

    public function test_an_empty_radcheck_is_reported(): void
    {
        $this->configureRadius();

        $this->artisan('radius:doctor')->assertFailed();
    }

    public function test_a_subscriber_without_a_group_is_reported(): void
    {
        $this->configureRadius();

        DB::table('radcheck')->insert([
            'username' => 'c0001',
            'attribute' => 'Crypt-Password',
            'op' => ':=',
            'value' => crypt('secret1234', '$6$rounds=10000$abcdefghijklmnop$'),
        ]);

        $this->artisan('radius:doctor')->assertFailed();
    }

    public function test_a_password_in_the_wrong_attribute_is_reported(): void
    {
        $this->configureRadius();

        DB::table('radcheck')->insert([
            'username' => 'c0001',
            'attribute' => 'Cleartext-Password',
            'op' => ':=',
            'value' => 'secret1234',
        ]);
        DB::table('radusergroup')->insert([
            'username' => 'c0001',
            'groupname' => 'sub-1',
            'priority' => 1,
        ]);

        $this->artisan('radius:doctor')->assertFailed();
    }

    public function test_a_super_admin_setting_that_shadows_the_env_is_reported(): void
    {
        $this->configureRadius(['radius.server' => '10.0.0.1']);

        SuperSetting::set('radius_host', '10.0.0.9', 'system');

        // Working as designed, but the operator must be told, because the value
        // in .env is not the value in use.
        $this->artisan('radius:doctor')
            ->expectsOutputToContain('the Super Admin setting overrides it')
            ->assertFailed();
    }
}
