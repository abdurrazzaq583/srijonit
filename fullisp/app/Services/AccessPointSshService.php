<?php

namespace App\Services;

use App\Models\AccessPoint;
use Exception;
use Illuminate\Support\Facades\Log;
use phpseclib3\Net\SSH2;

class AccessPointSshService
{
    private ?SSH2 $connection = null;

    public function connect(AccessPoint $ap): bool
    {
        $this->disconnect();

        try {
            $ssh = new SSH2($ap->ip_address, (int) ($ap->ssh_port ?: 22), 10);
            $ssh->setTimeout(10);
            $ssh->keepAlive = true;

            if (! $ssh->login($ap->username, $ap->password)) {
                Log::warning("AccessPoint SSH login failed for {$ap->name} ({$ap->ip_address})");

                return false;
            }

            $this->connection = $ssh;

            return true;
        } catch (Exception $e) {
            Log::warning("AccessPoint SSH connect error for {$ap->name} ({$ap->ip_address}): {$e->getMessage()}");

            return false;
        }
    }

    public function isConnected(): bool
    {
        return $this->connection !== null && $this->connection->isConnected();
    }

    public function exec(string $command): array
    {
        if (! $this->isConnected() || ! $this->connection) {
            return ['success' => false, 'output' => '', 'error' => 'Not connected'];
        }

        try {
            $output = $this->connection->exec($command);

            return [
                'success' => true,
                'output' => trim((string) $output),
                'error' => '',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'output' => '',
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getSystemInfo(AccessPoint $ap): array
    {
        $result = $this->exec('uname -a 2>/dev/null; echo __SPLIT__; cat /proc/loadavg 2>/dev/null; echo __SPLIT__; cat /proc/uptime 2>/dev/null; echo __SPLIT__; (cat /etc/os-release 2>/dev/null || cat /etc/openwrt_release 2>/dev/null) | head -5');
        $output = $result['output'] ?? '';
        $parts = array_map('trim', explode('__SPLIT__', $output));

        $systemInfo = [
            'hostname' => $ap->name,
            'uptime' => null,
            'load' => null,
            'version' => null,
            'os' => null,
            'kernel' => null,
        ];

        if (isset($parts[0]) && $parts[0] !== '') {
            $systemInfo['kernel'] = $parts[0];
        }

        if (isset($parts[1]) && $parts[1] !== '') {
            $systemInfo['load'] = $parts[1];
        }

        if (isset($parts[2]) && $parts[2] !== '') {
            $uptimeParts = explode(' ', $parts[2]);
            $uptimeSeconds = (float) ($uptimeParts[0] ?? 0);
            $systemInfo['uptime'] = gmdate('H:i:s', (int) $uptimeSeconds);
        }

        if (isset($parts[3]) && $parts[3] !== '') {
            $systemInfo['os'] = $parts[3];
        }

        return $systemInfo;
    }

    public function reboot(AccessPoint $ap): array
    {
        $this->disconnect();

        try {
            $ssh = new SSH2($ap->ip_address, (int) ($ap->ssh_port ?: 22), 10);
            $ssh->setTimeout(10);
            $ssh->keepAlive = true;

            if (! $ssh->login($ap->username, $ap->password)) {
                return ['success' => false, 'message' => 'Login failed'];
            }

            $ssh->exec('(sleep 1; reboot) >/dev/null 2>&1 &');

            return [
                'success' => true,
                'message' => 'Reboot command sent to '.$ap->name,
            ];
        } catch (Exception $e) {
            Log::warning("AccessPoint reboot error for {$ap->name}: {$e->getMessage()}");

            return ['success' => false, 'message' => $e->getMessage()];
        } finally {
            $this->disconnect();
        }
    }

    public function disconnect(): void
    {
        if ($this->connection) {
            try {
                $this->connection->disconnect();
            } catch (Exception $e) {
                // ignore
            }
        }

        $this->connection = null;
    }
}
