<?php

namespace Tests\Feature;

use App\Services\RadiusService;
use Tests\TestCase;

class RadiusProtocolTest extends TestCase
{
    private const SECRET = 'testingsecret';

    private function service(int $authPort, int $acctPort): RadiusService
    {
        config([
            'radius.enabled' => true,
            'radius.server' => '127.0.0.1',
            'radius.secret' => self::SECRET,
            'radius.auth_port' => $authPort,
            'radius.acct_port' => $acctPort,
            'radius.timeout' => 2,
        ]);

        return new RadiusService;
    }

    private function runFake(string $mode = 'accept', ?string $resultFile = null): array
    {
        $resultFile = $resultFile ?? (sys_get_temp_dir().'/radius_'.uniqid('r', true).'.json');
        $script = base_path('tests/Support/fake_radius_server.php');

        $process = proc_open(
            sprintf('php "%s" "%s" "%s" "%s"', $script, self::SECRET, $mode, $resultFile),
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes
        );

        if (! is_resource($process)) {
            return ['port' => 0, 'file' => $resultFile, 'process' => null];
        }

        // Read the port printed on stdout.
        $port = trim(fgets($pipes[1])) ?: '0';

        return [
            'port' => (int) $port,
            'file' => $resultFile,
            'process' => $process,
            'pipes' => $pipes,
        ];
    }

    /**
     * Wait for the fake to exit, then read what it saw. Reading earlier races
     * the child, which writes its report *after* sending the reply.
     */
    private function finishFake(array $handle): array
    {
        if (isset($handle['process']) && is_resource($handle['process'])) {
            foreach ($handle['pipes'] ?? [] as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }

            proc_close($handle['process']);
        }

        $data = [];

        if (isset($handle['file']) && is_file($handle['file'])) {
            $data = @json_decode((string) @file_get_contents($handle['file']), true) ?: [];
            @unlink($handle['file']);
        }

        return $data;
    }

    public function test_a_well_formed_access_request_is_accepted(): void
    {
        $fake = $this->runFake('accept');
        $this->assertGreaterThan(0, $fake['port']);

        $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'secret1234');

        $data = $this->finishFake($fake);

        $this->assertTrue($ok);
        $this->assertSame('c0001', $data['user_name'] ?? null);
        $this->assertSame('7f000001', $data['nas_ip_hex'] ?? null);
        $this->assertSame('secret1234', $data['decoded_password'] ?? null);
        // The attribute value is only whole 16-byte cipher blocks: the
        // Request Authenticator supplies the key and is not repeated inside
        // it, so its length is 16n and not 16 + 16n.
        $blocks = $data['password_blocks'] ?? 0;
        $this->assertSame(1, $blocks, 'A 10-character password occupies exactly one cipher block.');
        $this->assertSame(16 * $blocks, $data['password_attribute_length'] ?? 0);
        $this->assertSame($data['declared_length'] ?? 0, $data['actual_length'] ?? -1, 'The Length field must match the datagram size.');
    }

    public function test_passwords_of_various_lengths_round_trip_correctly(): void
    {
        $passwords = ['a', 'secret1234', str_repeat('x', 16), str_repeat('y', 17), str_repeat('z', 40)];

        foreach ($passwords as $password) {
            $fake = $this->runFake('accept');
            $this->assertGreaterThan(0, $fake['port']);

            $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', $password);

            $data = $this->finishFake($fake);

            $this->assertTrue($ok, 'Failed to authenticate with password length '.strlen($password));
            $this->assertSame($password, $data['decoded_password'] ?? null, 'Password did not round-trip for length '.strlen($password));
        }
    }

    public function test_a_daemon_reject_is_reported_as_failure(): void
    {
        $fake = $this->runFake('reject');
        $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'wrong-password');
        $this->finishFake($fake);

        $this->assertFalse($ok);
    }

    public function test_a_spoofed_response_is_rejected(): void
    {
        $fake = $this->runFake('spoof');
        $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'secret1234');
        $this->finishFake($fake);

        $this->assertFalse($ok);
    }

    public function test_a_mismatched_identifier_response_is_ignored(): void
    {
        $fake = $this->runFake('bad-id');
        $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'secret1234');
        $this->finishFake($fake);

        $this->assertFalse($ok);
    }

    public function test_a_silent_server_times_out(): void
    {
        // Start a server but never answer.
        $fake = $this->runFake('silent');
        $ok = $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'secret1234');
        $this->finishFake($fake);

        $this->assertFalse($ok);
    }

    public function test_accounting_sends_the_stop_status_to_the_accounting_port(): void
    {
        $fake = $this->runFake('accept');
        $ok = $this->service($fake['port'], $fake['port'])->stopAccounting('c0001', 'sess-1', [
            'acct_input_octets' => 1000,
            'acct_output_octets' => 2000,
            'acct_session_time' => 300,
            'framed_ip' => '10.20.30.40',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
        ]);
        $data = $this->finishFake($fake);

        $this->assertTrue($ok);
        $this->assertSame('00000002', $data['acct_status_type_hex'] ?? null, 'Acct-Status-Type must be Stop (2)');
        $this->assertSame(4, $data['code'] ?? null, 'Accounting-Request code');
    }

    public function test_accounting_start_uses_status_type_1(): void
    {
        $fake = $this->runFake('accept');
        $ok = $this->service($fake['port'], $fake['port'])->startAccounting('c0001', 'sess-1');
        $data = $this->finishFake($fake);

        $this->assertTrue($ok);
        $this->assertSame('00000001', $data['acct_status_type_hex'] ?? null, 'Acct-Status-Type must be Start (1)');
    }

    public function test_an_accounting_request_carries_a_signed_request_authenticator(): void
    {
        $fake = $this->runFake('accept');
        $this->service($fake['port'], $fake['port'])->startAccounting('c0001', 'sess-sign');
        $data = $this->finishFake($fake);

        // RFC 2866 leaves this field zeroed, but FreeRADIUS 3.2 signs it (the
        // BlastRADIUS mitigation) and drops unsigned Accounting-Requests with
        // an error that wrongly blames the shared secret.
        $this->assertTrue(
            $data['request_auth_signed'] ?? null,
            'An Accounting-Request must sign MD5(code|id|length|zeros+attributes+secret)'
        );
        $this->assertNotSame(str_repeat('00', 16), $data['request_auth_hex'] ?? null);
    }

    public function test_an_access_request_uses_a_random_request_authenticator(): void
    {
        $fake = $this->runFake('accept');
        $this->service($fake['port'], $fake['port'])->authenticate('c0001', 'secret1234');
        $data = $this->finishFake($fake);

        $this->assertNotSame(str_repeat('00', 16), $data['request_auth_hex'] ?? null);
    }

    public function test_a_spoofed_accounting_response_is_rejected(): void
    {
        $fake = $this->runFake('spoof');

        $this->assertFalse(
            $this->service($fake['port'], $fake['port'])->startAccounting('c0001', 'sess-spoof'),
            'A forged Accounting-Response must not be trusted'
        );
    }

    public function test_a_placeholder_secret_is_refused_instead_of_being_sent(): void
    {
        config(['radius.enabled' => true, 'radius.server' => '127.0.0.1', 'radius.secret' => 'change-me-radius-secret']);

        $service = new RadiusService;

        $this->assertFalse($service->isConfigured());
        $this->assertStringContainsString('placeholder', (string) $service->configurationProblem());
        $this->assertFalse($service->authenticate('c0001', 'secret1234'));
    }

    public function test_a_blank_secret_is_refused(): void
    {
        config(['radius.enabled' => true, 'radius.server' => '127.0.0.1', 'radius.secret' => '']);

        $service = new RadiusService;

        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->authenticate('c0001', 'secret1234'));
    }

    public function test_a_real_secret_is_accepted(): void
    {
        config(['radius.enabled' => true, 'radius.server' => '10.0.0.1', 'radius.secret' => 'a-real-shared-secret']);

        $this->assertTrue((new RadiusService)->isConfigured());
        $this->assertNull((new RadiusService)->configurationProblem());
    }

    public function test_disabled_flag_still_returns_false_even_if_supported(): void
    {
        config(['radius.enabled' => false]);

        $this->assertFalse(app(RadiusService::class)->authenticate('c0001', 'secret1234'));
    }
}
