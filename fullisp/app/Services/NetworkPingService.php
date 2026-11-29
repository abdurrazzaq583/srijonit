<?php

namespace App\Services;

/**
 * Reachability probes used by the network monitor.
 *
 * ICMP ping is preferred because it measures real round-trip latency. TCP is
 * used for hosts that filter ICMP (many MikroTik setups) - the port is usually
 * the API/SSH/HTTP port of the device, which is enough to say "alive".
 */
class NetworkPingService
{
    public function ping(string $host, int $timeoutMs = 1200): array
    {
        $host = $this->cleanHost($host);

        if ($host === null) {
            return ['online' => false, 'latency_ms' => null, 'error' => 'Invalid host'];
        }

        $started = microtime(true);

        if ($this->isWindows()) {
            $command = sprintf('ping -n 1 -w %d %s 2>&1', max(200, $timeoutMs), escapeshellarg($host));
        } else {
            $command = sprintf('ping -c 1 -W %d %s 2>&1', max(1, (int) ceil($timeoutMs / 1000)), escapeshellarg($host));
        }

        $output = [];
        $exitCode = 1;

        @exec($command, $output, $exitCode);

        $raw = implode("\n", $output);

        // Exit code is authoritative on Windows/Linux, but some builds return 0
        // even for "Destination host unreachable", so the payload is checked too.
        $online = $exitCode === 0
            && (bool) preg_match('/(TTL=|bytes from|time[=<]\s*\d|Reply from|Minimum\s*=|round-trip)/i', $raw);

        $latency = null;

        if (preg_match('/time[=<]\s*([\d.]+)\s*ms/i', $raw, $matches)) {
            $latency = (int) round((float) $matches[1]);
        } elseif (preg_match('/Average\s*=\s*(\d+)\s*ms/i', $raw, $matches)) {
            $latency = (int) $matches[1];
        }

        if ($online && $latency === null) {
            $latency = (int) round((microtime(true) - $started) * 1000);
        }

        return [
            'online' => $online,
            'latency_ms' => $online ? $latency : null,
            'error' => $online ? null : 'Host did not respond to ICMP ping',
        ];
    }

    public function tcp(string $host, int $port, int $timeoutSeconds = 2): array
    {
        $host = $this->cleanHost($host);

        if ($host === null || $port < 1 || $port > 65535) {
            return ['online' => false, 'latency_ms' => null, 'error' => 'Invalid host or port'];
        }

        $started = microtime(true);
        $socket = @fsockopen($host, $port, $errno, $errstr, max(1, $timeoutSeconds));

        if (! $socket) {
            return ['online' => false, 'latency_ms' => null, 'error' => trim($errstr ?: 'TCP connect failed')];
        }

        $latency = (int) round((microtime(true) - $started) * 1000);
        fclose($socket);

        return ['online' => true, 'latency_ms' => $latency, 'error' => null];
    }

    /**
     * @return array{online:bool, latency_ms:?int, error:?string}
     */
    public function check(string $host, string $type = 'icmp', ?int $port = null): array
    {
        if ($type === 'tcp') {
            return $this->tcp($host, (int) ($port ?: 80));
        }

        return $this->ping($host);
    }

    public function isWindows(): bool
    {
        return stripos(PHP_OS_FAMILY, 'WIN') !== false;
    }

    private function cleanHost(string $host): ?string
    {
        $host = trim($host);

        if (str_contains($host, '://')) {
            $host = (string) parse_url($host, PHP_URL_HOST);
        }

        // Only hostnames and IPv4/IPv6 literals reach the shell.
        if ($host === '' || ! preg_match('/^[A-Za-z0-9._:\-]+$/', $host)) {
            return null;
        }

        return $host;
    }
}
