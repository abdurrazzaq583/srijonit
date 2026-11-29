<?php

namespace Tests\Feature;

use Tests\TestCase;

class RadiusTestCommandTest extends TestCase
{
    public function test_it_reports_a_missing_sockets_extension_clearly(): void
    {
        config(['radius.enabled' => true]);

        $this->artisan('radius:test', ['username' => 'c0001', '--password' => 'secret1234'])
            ->assertFailed();
    }

    public function test_it_reports_success_against_a_live_server(): void
    {
        $fake = $this->startFake('accept');

        $this->artisan('radius:test', [
            'username' => 'c0001',
            '--password' => 'secret1234',
            '--server' => '127.0.0.1',
            '--port' => (string) $fake['port'],
            '--secret' => 'testingsecret',
        ])->assertSuccessful();

        $this->finishFake($fake);
    }

    public function test_it_explains_a_rejection(): void
    {
        $fake = $this->startFake('reject');

        $this->artisan('radius:test', [
            'username' => 'c0001',
            '--password' => 'wrong-password',
            '--server' => '127.0.0.1',
            '--port' => (string) $fake['port'],
            '--secret' => 'testingsecret',
        ])
            ->expectsOutputToContain('RADIUS_SECRET')
            ->expectsOutputToContain('mods-available/sql')
            ->assertFailed();

        $this->finishFake($fake);
    }

    private function startFake(string $mode = 'accept'): array
    {
        $resultFile = sys_get_temp_dir().'/radius_cmd_'.uniqid('c', true).'.json';
        $script = base_path('tests/Support/fake_radius_server.php');

        $process = proc_open(
            sprintf('php "%s" "%s" "%s" "%s"', $script, 'testingsecret', $mode, $resultFile),
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );

        $port = trim(fgets($pipes[1]));

        return [
            'port' => (int) $port,
            'file' => $resultFile,
            'process' => $process,
            'pipes' => $pipes,
        ];
    }

    private function finishFake(array $handle): void
    {
        if (isset($handle['process']) && is_resource($handle['process'])) {
            foreach ($handle['pipes'] as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }

            proc_close($handle['process']);
        }

        if (is_file($handle['file'])) {
            @unlink($handle['file']);
        }
    }
}
