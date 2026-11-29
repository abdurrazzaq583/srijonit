<?php

namespace App\Services;

use App\Models\AccessPoint;

class AccessPointPingService
{
    public function check(AccessPoint $ap): array
    {
        $host = $ap->ip_address;

        if (stripos(PHP_OS_FAMILY, 'WIN') !== false) {
            $command = sprintf('ping -n 1 -w 1000 %s 2>&1', escapeshellarg($host));
        } else {
            $command = sprintf('ping -c 1 -W 1 %s 2>&1', escapeshellarg($host));
        }

        $output = [];
        $exitCode = 1;

        @exec($command, $output, $exitCode);

        $raw = implode("\n", $output);

        $online = (bool) preg_match('/(TTL=|time[=<\s]|bytes[=:]\s*32|icmp_seq=|Minimum =|round-trip)/i', $raw);

        return [
            'online' => $online,
            'message' => $online
                ? 'Host is reachable (ICMP).'
                : 'Host did not respond to ping.',
            'system_info' => [
                'hostname' => $ap->name,
                'uptime' => null,
                'load' => null,
                'version' => 'ICMP',
                'os' => null,
            ],
        ];
    }
}
