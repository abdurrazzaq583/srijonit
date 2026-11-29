<?php

namespace App\Services;

use App\Models\AccessPoint;

class AccessPointConnector
{
    public function __construct(
        private AccessPointSshService $sshService,
        private AccessPointSnmpService $snmpService,
        private AccessPointPingService $pingService,
        private MikroTikService $mikrotikService,
    ) {}

    public function check(AccessPoint $ap): array
    {
        $type = $ap->connection_type ?: 'ssh';

        return match ($type) {
            'mikrotik_api' => $this->checkApi($ap),
            'snmp' => $this->checkSnmp($ap),
            'ping' => $this->checkPing($ap),
            default => $this->checkSsh($ap),
        };
    }

    public function reboot(AccessPoint $ap): array
    {
        $type = $ap->connection_type ?: 'ssh';

        if ($type === 'mikrotik_api') {
            return $this->rebootApi($ap);
        }

        if ($type === 'ssh') {
            return $this->sshService->reboot($ap);
        }

        return [
            'success' => false,
            'message' => 'Reboot is only supported for SSH and MikroTik API connections.',
        ];
    }

    public function supportsSystemInfo(AccessPoint $ap): bool
    {
        return in_array($ap->connection_type ?: 'ssh', ['ssh', 'mikrotik_api', 'snmp'], true);
    }

    private function checkSsh(AccessPoint $ap): array
    {
        try {
            $connected = $this->sshService->connect($ap);

            if ($connected && $this->sshService->isConnected()) {
                $systemInfo = $this->sshService->getSystemInfo($ap);
                $this->sshService->disconnect();

                return [
                    'online' => true,
                    'message' => 'SSH connection successful!',
                    'system_info' => $systemInfo,
                ];
            }

            $this->sshService->disconnect();

            return [
                'online' => false,
                'message' => 'SSH connection failed. Check IP, port, username and password.',
                'system_info' => [],
            ];
        } catch (\Exception $e) {
            $this->sshService->disconnect();

            return [
                'online' => false,
                'message' => $e->getMessage(),
                'system_info' => [],
            ];
        }
    }

    private function checkApi(AccessPoint $ap): array
    {
        try {
            $this->mikrotikService->lastError = '';

            $connected = $this->mikrotikService->connectTo(
                $ap->ip_address,
                (int) ($ap->api_port ?: 8728),
                $ap->username ?? 'admin',
                $ap->password ?? ''
            );

            if ($connected && $this->mikrotikService->isConnected()) {
                $identity = $this->mikrotikService->getSystemIdentity();
                $resource = $this->mikrotikService->getSystemResource();
                $this->mikrotikService->disconnect($ap->ip_address);

                $identityRow = is_array($identity) ? (reset($identity) ?: []) : [];
                $resourceRow = is_array($resource) ? (reset($resource) ?: []) : [];

                return [
                    'online' => true,
                    'message' => 'MikroTik API connection successful!',
                    'system_info' => [
                        'hostname' => $identityRow['name'] ?? $ap->name,
                        'version' => $resourceRow['version'] ?? null,
                        'uptime' => $resourceRow['uptime'] ?? null,
                        'load' => $resourceRow['cpu-load'] ?? null,
                        'os' => 'MikroTik RouterOS',
                        'kernel' => $resourceRow['version'] ?? null,
                    ],
                ];
            }

            $reason = $this->mikrotikService->getLastError();
            $this->mikrotikService->disconnect($ap->ip_address);

            return [
                'online' => false,
                'message' => 'MikroTik API connection failed.'.($reason ? ' '.$reason : ' Check IP, port, username and password.'),
                'system_info' => [],
            ];
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($ap->ip_address);

            return [
                'online' => false,
                'message' => 'MikroTik API connection failed: '.$e->getMessage(),
                'system_info' => [],
            ];
        }
    }

    private function checkSnmp(AccessPoint $ap): array
    {
        try {
            return $this->snmpService->check($ap);
        } catch (\Exception $e) {
            return [
                'online' => false,
                'message' => $e->getMessage(),
                'system_info' => [],
            ];
        }
    }

    private function checkPing(AccessPoint $ap): array
    {
        return $this->pingService->check($ap);
    }

    private function rebootApi(AccessPoint $ap): array
    {
        try {
            $connected = $this->mikrotikService->connectTo(
                $ap->ip_address,
                (int) ($ap->api_port ?: 8728),
                $ap->username ?? 'admin',
                $ap->password ?? ''
            );

            if (! $connected) {
                return ['success' => false, 'message' => 'API login failed.'];
            }

            $result = $this->mikrotikService->sendCommand('/system/reboot');
            $this->mikrotikService->disconnect($ap->ip_address);

            return ['success' => true, 'message' => 'Reboot command sent to '.$ap->name];
        } catch (\Exception $e) {
            $this->mikrotikService->disconnect($ap->ip_address);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
