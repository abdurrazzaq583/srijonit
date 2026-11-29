<?php

namespace App\Services;

use App\Models\AccessPoint;
use App\Models\Router;
use Exception;

class AccessPointDiscoveryService
{
    public function __construct(
        private MikroTikService $mikrotikService,
        private AccessPointSshService $sshService
    ) {}

    /**
     * Discover managed access points from a MikroTik router.
     * Sources: CAPsMAN remote-cap, wireless registration table, IP neighbor table.
     */
    public function discoverFromRouter(Router $router): array
    {
        if ($router->auth_mode !== 'api') {
            throw new Exception('Discovery requires a router in API mode.');
        }

        if (! $this->mikrotikService->connect($router) || ! $this->mikrotikService->isConnected()) {
            throw new Exception('Failed to connect to router. Check connection details.');
        }

        $devices = [];
        $sources = [
            'CAPsMAN remote-cap' => 0,
            'Wireless registration' => 0,
            'IP Neighbor' => 0,
        ];

        try {
            $macSeen = [];

            $remoteCaps = $this->mikrotikService->getCapsmanRemoteCaps();
            $sources['CAPsMAN remote-cap'] = count((array) $remoteCaps);
            foreach ((array) $remoteCaps as $cap) {
                $mac = strtolower($this->cleanMac($cap['mac-address'] ?? $cap['radio-name'] ?? ''));
                if (! $mac) {
                    $mac = strtolower($this->cleanMac($cap['radio-mac'] ?? ''));
                }

                $deviceKey = $mac ?: 'ip:'.($cap['remote-address'] ?? '');

                if (isset($macSeen[$deviceKey])) {
                    continue;
                }
                $macSeen[$deviceKey] = true;

                $devices[] = $this->buildDevice(
                    name: $this->displayName($cap['name'] ?? $cap['radio-name'] ?? $mac),
                    ip: $cap['remote-address'] ?? $cap['remote-address-6'] ?? '0.0.0.0',
                    mac: $mac,
                    model: $cap['interface'] ?? null,
                    source: 'CAPsMAN remote-cap',
                    state: $cap['state'] ?? 'online',
                );
            }

            $registrations = $this->mikrotikService->getWirelessRegistrationTable();
            $sources['Wireless registration'] = count((array) $registrations);
            foreach ((array) $registrations as $reg) {
                $mac = strtolower($this->cleanMac($reg['mac-address'] ?? ''));
                $deviceKey = $mac ?: 'ip:'.($reg['remote-address'] ?? '');

                if (isset($macSeen[$deviceKey])) {
                    continue;
                }
                $macSeen[$deviceKey] = true;

                $devices[] = $this->buildDevice(
                    name: $mac,
                    ip: $reg['remote-address'] ?? '0.0.0.0',
                    mac: $mac,
                    model: $reg['interface'] ?? null,
                    source: 'Wireless registration',
                    state: 'online',
                );
            }

            $neighbors = $this->mikrotikService->getNeighbors();
            $sources['IP Neighbor'] = count((array) $neighbors);
            foreach ((array) $neighbors as $nb) {
                $mac = strtolower($this->cleanMac($nb['mac-address'] ?? ''));
                $identity = $nb['identity'] ?? '';
                $ip = explode('/', $nb['address'] ?? '')[0] ?? '0.0.0.0';
                $deviceKey = $mac ?: 'ip:'.$ip;

                if ($identity === '' && $mac === '') {
                    continue;
                }
                if (isset($macSeen[$deviceKey])) {
                    continue;
                }
                $macSeen[$deviceKey] = true;

                if ($identity === '') {
                    $identity = $mac ?: $ip;
                }

                $devices[] = $this->buildDevice(
                    name: $identity,
                    ip: $ip,
                    mac: $mac ?: null,
                    model: $nb['platform'] ?? null,
                    source: 'IP Neighbor',
                    state: 'online',
                );
            }
        } finally {
            $this->mikrotikService->disconnect($router->ip_address);
        }

        return [
            'devices' => $devices,
            'sources' => $sources,
        ];
    }

    /**
     * Discovered via SSH credentials supplied on the network scan form.
     */
    public function scanSubnet(string $cidr, int $port = 22, int $timeout = 1): array
    {
        $hosts = $this->expandCidr($cidr, $limit = 4096);

        if ($timeout < 1) {
            $timeout = 1;
        }
        if ($timeout > 5) {
            $timeout = 5;
        }

        $found = [];

        foreach ($hosts as $ip) {
            $banner = $this->probeHost($ip, $port, $timeout);

            if ($banner === null) {
                continue;
            }

            $found[] = [
                'ip' => $ip,
                'port' => $port,
                'banner' => $banner,
                'name' => $this->bannerName($banner),
                'model' => $this->bannerModel($banner),
                'mac' => null,
                'source' => 'Network scan (port '.$port.')',
                'state' => 'online',
            ];
        }

        return $found;
    }

    /**
     * Verify a single SSH host is reachable with given credentials.
     */
    public function verifyCredentials(string $ip, int $port, string $username, string $password): array
    {
        $ap = new AccessPoint([
            'name' => $ip,
            'ip_address' => $ip,
            'ssh_port' => $port,
            'username' => $username,
            'password' => $password,
        ]);

        $connected = $this->sshService->connect($ap);
        $info = $connected ? $this->sshService->getSystemInfo($ap) : [];
        $this->sshService->disconnect();

        return [
            'connected' => $connected,
            'system_info' => $info,
        ];
    }

    private function buildDevice(?string $name, ?string $ip, ?string $mac, ?string $model, string $source, string $state): array
    {
        return [
            'name' => $name ?: ($mac ?: $ip),
            'ip' => $ip ?: '0.0.0.0',
            'mac' => $mac,
            'model' => $model,
            'source' => $source,
            'state' => $state,
        ];
    }

    private function cleanMac(string $value): string
    {
        $value = str_replace([':', '-', '.'], '', strtolower(trim($value)));
        if (strlen($value) !== 12 || ! ctype_xdigit($value)) {
            return '';
        }

        return implode(':', str_split($value, 2));
    }

    private function displayName(string $value): string
    {
        return $value;
    }

    private function expandCidr(string $cidr, int $limit = 4096): array
    {
        $cidr = trim($cidr);

        if (str_contains($cidr, '-')) {
            [$start, $end] = array_map('trim', explode('-', $cidr, 2));

            return $this->rangeToIps($start, $end, $limit);
        }

        if (str_contains($cidr, '/')) {
            [$base, $prefix] = array_map('trim', explode('/', $cidr, 2));
            $prefix = (int) $prefix;

            if ($prefix < 8 || $prefix > 32) {
                throw new Exception('Prefix must be between 8 and 32.');
            }

            $startIp = long2ip(ip2long($base) & ((-1 << (32 - $prefix))));
            $endIp = long2ip(ip2long($base) | ((1 << (32 - $prefix)) - 1));

            return $this->rangeToIps($startIp, $endIp, $limit);
        }

        if (filter_var($cidr, FILTER_VALIDATE_IP)) {
            return [$cidr];
        }

        throw new Exception('Invalid CIDR / range / IP provided.');
    }

    private function rangeToIps(string $start, string $end, int $limit): array
    {
        $startLong = ip2long($start);
        $endLong = ip2long($end);

        if ($startLong === false || $endLong === false || $startLong > $endLong) {
            throw new Exception('Invalid IP range provided.');
        }

        if ($endLong - $startLong + 1 > $limit) {
            $endLong = $startLong + $limit - 1;
        }

        $ips = [];
        for ($l = $startLong; $l <= $endLong; $l++) {
            $ips[] = long2ip($l);
        }

        return $ips;
    }

    private function probeHost(string $ip, int $port, int $timeout): ?string
    {
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);

        if (! $fp) {
            return null;
        }

        stream_set_timeout($fp, $timeout);

        $data = @fread($fp, 1024);

        fclose($fp);

        if ($data === false || trim($data) === '') {
            return '';
        }

        return trim(preg_replace('/\s+/', ' ', $data));
    }

    private function bannerName(string $banner): string
    {
        $patterns = [
            '/(?:OpenWrt|LEDE)[^\s]*(?:\s+[S]NAPSHOT\s+[^\s]+)?\s+r(\d+)/i',
            '/(?:OpenWrt|LEDE)[^\s]*\s+([\d.]+)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $banner, $m)) {
                return 'OpenWrt '.($m[1] ?? '');
            }
        }

        return 'SSH Host ('.$banner.')';
    }

    private function bannerModel(string $banner): string
    {
        $patterns = [
            '/\(([A-Za-z0-9\-\_\.]+)\)/',
            '/\b(?:MikroTik|Ubiquiti|TP-Link|Asus|Netgear|D-Link)\b/i',
        ];

        if (preg_match($patterns[0], $banner, $m)) {
            return $m[1];
        }

        if (preg_match($patterns[1], $banner, $m)) {
            return $m[0];
        }

        return 'OpenWrt / Linux AP';
    }
}
