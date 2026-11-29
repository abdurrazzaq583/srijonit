<?php

namespace Tests\Unit;

use App\Services\MikroTikService;
use App\Services\PppoeMikrotikService;
use Mockery;
use Tests\TestCase;

class PppoeMikrotikServiceTest extends TestCase
{
    private MikroTikService $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transport = Mockery::mock(MikroTikService::class);
    }

    private function service(): PppoeMikrotikService
    {
        return new PppoeMikrotikService($this->transport);
    }

    public function test_it_connects_with_the_port_it_was_given(): void
    {
        $this->transport->shouldReceive('connectTo')
            ->once()
            ->with('10.0.0.1', 8728, 'admin', 'secret')
            ->andReturn(true);

        $this->assertTrue($this->service()->connect('10.0.0.1', 'admin', 'secret', '8728'));
    }

    public function test_it_falls_back_to_the_default_api_port(): void
    {
        $this->transport->shouldReceive('connectTo')
            ->once()
            ->with('10.0.0.1', 8728, '', '')
            ->andReturn(false);

        $this->assertFalse($this->service()->connect('10.0.0.1', null, null, 0));
    }

    public function test_it_refuses_to_create_a_profile_without_a_name(): void
    {
        $this->transport->shouldNotReceive('sendCommand');

        $this->assertFalse($this->service()->createProfile(['rate_limit' => '1024/2048']));
    }

    public function test_it_creates_a_profile_with_the_mikrotik_property_names(): void
    {
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/profile/add', [
                '=name=bronze',
                '=local-address=10.20.20.2',
                '=remote-address=10.20.20.1',
                '=rate-limit=2048/4096',
                '=session-timeout=01:00:00',
                '=only-one=yes',
            ])
            ->andReturn(['ret' => '*A']);

        $ok = $this->service()->createProfile([
            'name' => 'bronze',
            'local_address' => '10.20.20.2',
            'remote_address' => '10.20.20.1',
            'rate_limit' => '2048/4096',
            'session_timeout' => '01:00:00',
            'only_one' => 'yes',
        ]);

        $this->assertTrue($ok);
    }

    public function test_it_updates_a_profile_by_its_internal_id(): void
    {
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/profile/set', [
                '=.id=*3',
                '=name=silver',
                '=rate-limit=512/1024',
            ])
            ->andReturn([]);

        $this->assertTrue($this->service()->updateProfile('*3', [
            'name' => 'silver',
            'rate_limit' => '512/1024',
            'session_timeout' => null,
        ]));
    }

    public function test_it_will_not_write_to_a_profile_without_an_id(): void
    {
        $this->transport->shouldNotReceive('sendCommand');

        $this->assertFalse($this->service()->updateProfile('', ['name' => 'silver']));
        $this->assertFalse($this->service()->deleteProfile(''));
    }

    public function test_it_creates_a_pppoe_secret_not_a_generic_one(): void
    {
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/secret/add', [
                '=name=cust001',
                '=password=pw123',
                '=profile=default',
                '=service=pppoe',
                '=remote-address=10.20.20.5',
                '=comment=block a',
            ])
            ->andReturn(['ret' => '*7']);

        $ok = $this->service()->createSecret([
            'username' => 'cust001',
            'password' => 'pw123',
            'profile' => 'default',
            'remote_address' => '10.20.20.5',
            'comment' => 'block a',
            'caller_id' => '   ',
        ]);

        $this->assertTrue($ok);
    }

    public function test_it_keeps_the_existing_password_when_the_field_is_blank(): void
    {
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/secret/set', [
                '=.id=*7',
                '=name=cust001',
                '=profile=silver',
                '=comment=',
            ])
            ->andReturn([]);

        $this->assertTrue($this->service()->updateSecret('*7', [
            'username' => 'cust001',
            'profile' => 'silver',
            'comment' => '',
        ]));
    }

    public function test_it_enables_and_disables_a_secret_by_id(): void
    {
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/secret/set', ['=.id=*7', '=disabled=yes'])
            ->andReturn([]);
        $this->transport->shouldReceive('sendCommand')
            ->once()
            ->with('/ppp/secret/set', ['=.id=*7', '=disabled=no'])
            ->andReturn([]);
        $this->transport->shouldNotReceive('sendCommand');

        $this->assertTrue($this->service()->disableSecret('*7'));
        $this->assertTrue($this->service()->enableSecret('*7'));
        $this->assertFalse($this->service()->enableSecret(''));
    }

    public function test_list_calls_return_an_empty_array_when_the_transport_fails(): void
    {
        $this->transport->shouldReceive('getPppProfiles')->andReturn(false);
        $this->transport->shouldReceive('getPppSecrets')->andReturn(false);
        $this->transport->shouldReceive('getPppActive')->andReturn(false);

        $service = $this->service();

        $this->assertSame([], $service->getProfiles());
        $this->assertSame([], $service->getSecrets());
        $this->assertSame([], $service->getActiveConnections());
    }

    public function secretFixture(): array
    {
        return [
            ['.id' => '*1', 'name' => 'pppoe-user', 'service' => 'pppoe', 'profile' => 'default'],
            ['.id' => '*2', 'name' => 'any-user', 'service' => 'any', 'profile' => 'default'],
            ['.id' => '*3', 'name' => 'blank-service-user', 'service' => '', 'profile' => 'silver'],
            ['.id' => '*4', 'name' => 'pptp-user', 'service' => 'pptp', 'profile' => 'default'],
            ['.id' => '*5', 'name' => 'l2tp-user', 'service' => 'l2tp', 'profile' => 'silver'],
            ['.id' => '*6', 'name' => 'no-profile-user', 'service' => 'pppoe', 'profile' => ''],
        ];
    }

    public function test_it_keeps_pppoe_capable_secrets_and_drops_other_services(): void
    {
        $this->transport->shouldReceive('getPppSecrets')->andReturn($this->secretFixture());

        $names = array_column($this->service()->getSecrets(), 'name');

        // "any" and a blank service both mean the secret can dial in over PPPoE.
        $this->assertSame(['pppoe-user', 'any-user', 'blank-service-user', 'no-profile-user'], $names);
    }

    public function test_it_narrows_the_sync_to_the_requested_profiles(): void
    {
        $this->transport->shouldReceive('getPppSecrets')->andReturn($this->secretFixture());

        $names = array_column($this->service()->getSecrets(['silver']), 'name');

        $this->assertSame(['blank-service-user'], $names);
    }

    public function test_it_accepts_several_profiles_at_once(): void
    {
        $this->transport->shouldReceive('getPppSecrets')->andReturn($this->secretFixture());

        $names = array_column($this->service()->getSecrets(['default', 'silver']), 'name');

        $this->assertSame(['pppoe-user', 'any-user', 'blank-service-user'], $names);
    }

    public function test_blank_profile_selections_fall_back_to_syncing_everything(): void
    {
        $this->transport->shouldReceive('getPppSecrets')->andReturn($this->secretFixture());

        $names = array_column($this->service()->getSecrets(['', '   ']), 'name');

        $this->assertCount(4, $names);
    }

    public function test_a_profile_nobody_uses_yields_nothing(): void
    {
        $this->transport->shouldReceive('getPppSecrets')->andReturn($this->secretFixture());

        $this->assertSame([], $this->service()->getSecrets(['does-not-exist']));
    }

    public function test_a_failed_write_is_reported_as_false(): void
    {
        $this->transport->shouldReceive('sendCommand')->andReturn(false);
        $this->transport->shouldReceive('getLastError')->andReturn('no such item');

        $service = $this->service();

        $this->assertFalse($service->createProfile(['name' => 'bronze']));
        $this->assertFalse($service->deleteProfile('*3'));
        $this->assertSame('no such item', $service->lastError());
    }
}
