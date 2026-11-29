<?php

namespace App\Services\Traffic;

use App\Models\NetworkDevice;
use App\Services\Snmp\SnmpClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Polls MikroTik / switch interfaces over SNMP and turns the counter deltas
 * into bits-per-second samples plus CPU / memory health.
 *
 * Only devices with is_monitored = true and a real SNMP community are polled;
 * the demo topology is explicitly unmonitored so it never generates traffic.
 */
class TrafficPollingService
{
    private const OID_IF_DESCR = '1.3.6.1.2.1.2.2.1.2';

    private const OID_IF_SPEED = '1.3.6.1.2.1.2.2.1.5';

    private const OID_IF_OPER = '1.3.6.1.2.1.2.2.1.8';

    private const OID_IF_IN_OCTETS = '1.3.6.1.2.1.2.2.1.10';

    private const OID_IF_OUT_OCTETS = '1.3.6.1.2.1.2.2.1.16';

    private const OID_IF_NAME = '1.3.6.1.2.1.31.1.1.1.1';

    private const OID_IF_HC_IN = '1.3.6.1.2.1.31.1.1.1.6';

    private const OID_IF_HC_OUT = '1.3.6.1.2.1.31.1.1.1.10';

    private const OID_IF_HIGH_SPEED = '1.3.6.1.2.1.31.1.1.1.15';

    private const OID_IF_ALIAS = '1.3.6.1.2.1.31.1.1.1.18';

    private const OID_SYS_UPTIME = '1.3.6.1.2.1.1.3.0';

    private const OID_MT_TEMPERATURE = '1.3.6.1.4.1.14988.1.1.3.10.0';

    private const MAX_INTERFACES = 96;

    public function __construct(
        private readonly SnmpClient $snmp,
        private readonly TrafficStorageService $storage,
    ) {}

    /**
     * @return array{ok:bool, device_id:int, interfaces:int, stored:int, health:bool, message:string, driver:string}
     */
    public function pollDevice(NetworkDevice $device, bool $force = false): array
    {
        if (! $force && ! $device->is_monitored) {
            return [
                'ok' => true, 'device_id' => $device->id, 'interfaces' => 0, 'stored' => 0,
                'health' => false, 'message' => 'skipped (not monitored)', 'driver' => $this->storage->driver(),
            ];
        }

        if (! filter_var($device->ip_address, FILTER_VALIDATE_IP)) {
            return [
                'ok' => false, 'device_id' => $device->id, 'interfaces' => 0, 'stored' => 0,
                'health' => false, 'message' => 'invalid IP address', 'driver' => $this->storage->driver(),
            ];
        }

        $community = (string) ($device->snmp_community ?: config('monitoring.snmp.community', 'public'));
        $timeout = (int) config('monitoring.snmp.timeout', 1);
        $sampledAt = now();

        try {
            $interfaces = $this->discoverInterfaces($device->ip_address, $community, $timeout, $sampledAt);
        } catch (\Throwable $e) {
            Log::info("SNMP poll failed for {$device->name} ({$device->ip_address}): ".$e->getMessage());

            return [
                'ok' => false, 'device_id' => $device->id, 'interfaces' => 0, 'stored' => 0,
                'health' => false, 'message' => $e->getMessage(), 'driver' => $this->storage->driver(),
            ];
        }

        $samples = $this->buildSamples($device, $interfaces, $sampledAt);
        $stored = $this->storage->storeInterfaceSamples($samples);

        $health = false;
        try {
            $health = $this->pollHealth($device, $community, $timeout, $sampledAt);
        } catch (\Throwable $e) {
            Log::info("SNMP health poll failed for {$device->name}: ".$e->getMessage());
        }

        return [
            'ok' => $stored > 0 || $health,
            'device_id' => $device->id,
            'interfaces' => count($interfaces),
            'stored' => $stored,
            'health' => $health,
            'message' => $stored > 0 ? 'polled' : 'no interface counters returned',
            'driver' => $this->storage->driver(),
        ];
    }

    /**
     * @return array{devices:int, polled:int, skipped:int, failed:int, samples:int, health:int}
     */
    public function pollAll(?int $adminId = null, int $limit = 0): array
    {
        if (! config('monitoring.snmp.enabled', true)) {
            return ['devices' => 0, 'polled' => 0, 'skipped' => 0, 'failed' => 0, 'samples' => 0, 'health' => 0];
        }

        $query = NetworkDevice::query()
            ->where('is_monitored', true)
            ->whereIn('type', ['core_router', 'router', 'switch', 'olt', 'ap', 'server'])
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $result = ['devices' => 0, 'polled' => 0, 'skipped' => 0, 'failed' => 0, 'samples' => 0, 'health' => 0];

        foreach ($query->get() as $device) {
            $result['devices']++;

            try {
                $poll = $this->pollDevice($device);
            } catch (\Throwable $e) {
                Log::warning("SNMP poll crashed for device {$device->id}: ".$e->getMessage());
                $result['failed']++;

                continue;
            }

            if ($poll['ok']) {
                $result['polled']++;
                $result['samples'] += $poll['stored'];
                $result['health'] += $poll['health'] ? 1 : 0;
            } elseif (str_contains($poll['message'], 'skipped')) {
                $result['skipped']++;
            } else {
                $result['failed']++;
            }
        }

        return $result;
    }

    /**
     * Discover interfaces and their counters in one pass per table.
     *
     * @return array<int, array<string, mixed>> keyed by if_index
     */
    private function discoverInterfaces(string $host, string $community, int $timeout, Carbon $sampledAt): array
    {
        $names = $this->snmp->walk($host, $community, self::OID_IF_NAME, self::MAX_INTERFACES, $timeout);
        if ($names === []) {
            $names = $this->snmp->walk($host, $community, self::OID_IF_DESCR, self::MAX_INTERFACES, $timeout);
        }

        if ($names === []) {
            throw new \RuntimeException('No interface table returned (SNMP may be disabled).');
        }

        $descr = $this->snmp->walk($host, $community, self::OID_IF_DESCR, self::MAX_INTERFACES, $timeout);
        $alias = $this->snmp->walk($host, $community, self::OID_IF_ALIAS, self::MAX_INTERFACES, $timeout);
        $speed = $this->snmp->walk($host, $community, self::OID_IF_SPEED, self::MAX_INTERFACES, $timeout);
        $highSpeed = $this->snmp->walk($host, $community, self::OID_IF_HIGH_SPEED, self::MAX_INTERFACES, $timeout);
        $oper = $this->snmp->walk($host, $community, self::OID_IF_OPER, self::MAX_INTERFACES, $timeout);

        $hcIn = $this->snmp->walk($host, $community, self::OID_IF_HC_IN, self::MAX_INTERFACES, $timeout);
        $hcOut = $this->snmp->walk($host, $community, self::OID_IF_HC_OUT, self::MAX_INTERFACES, $timeout);

        $in = $hcIn !== [] ? $hcIn : $this->snmp->walk($host, $community, self::OID_IF_IN_OCTETS, self::MAX_INTERFACES, $timeout);
        $out = $hcOut !== [] ? $hcOut : $this->snmp->walk($host, $community, self::OID_IF_OUT_OCTETS, self::MAX_INTERFACES, $timeout);

        $interfaces = [];

        foreach ($names as $oid => $name) {
            $index = (int) $this->snmp->instance(self::OID_IF_NAME, $oid);
            if ($index === 0) {
                $index = (int) $this->snmp->instance(self::OID_IF_DESCR, $oid);
            }
            if ($index === 0) {
                continue;
            }

            $speedBps = (int) ($speed[self::OID_IF_SPEED.'.'.$index] ?? 0);

            // ifHighSpeed is in Mbps and wins when present.
            $highMbps = (int) ($highSpeed[self::OID_IF_HIGH_SPEED.'.'.$index] ?? 0);
            if ($highMbps > 0) {
                $speedBps = $highMbps * 1_000_000;
            }

            $interfaces[$index] = [
                'if_index' => $index,
                'if_name' => (string) $name,
                'if_descr' => (string) ($descr[self::OID_IF_DESCR.'.'.$index] ?? $name),
                'if_alias' => (string) ($alias[self::OID_IF_ALIAS.'.'.$index] ?? ''),
                'if_speed' => $speedBps,
                'oper_status' => $this->operStatus($oper[self::OID_IF_OPER.'.'.$index] ?? null),
                'in_octets' => (int) ($in[self::OID_IF_HC_IN.'.'.$index] ?? $in[self::OID_IF_IN_OCTETS.'.'.$index] ?? 0),
                'out_octets' => (int) ($out[self::OID_IF_HC_OUT.'.'.$index] ?? $out[self::OID_IF_OUT_OCTETS.'.'.$index] ?? 0),
            ];
        }

        return $interfaces;
    }

    /**
     * @param  array<int, array<string, mixed>>  $interfaces
     * @return array<int, array<string, mixed>>
     */
    private function buildSamples(NetworkDevice $device, array $interfaces, Carbon $sampledAt): array
    {
        $previous = DB::table('interface_traffic_samples')
            ->where('device_type', 'network_device')
            ->where('device_id', $device->id)
            ->where('sampled_at', '>=', $sampledAt->copy()->subMinutes(30))
            ->orderByDesc('sampled_at')
            ->get()
            ->unique('if_index')
            ->keyBy('if_index');

        $samples = [];

        foreach ($interfaces as $index => $interface) {
            // Keep the interface catalogue current.
            DB::table('snmp_interfaces')->updateOrInsert(
                [
                    'device_type' => 'network_device',
                    'device_id' => $device->id,
                    'if_index' => $index,
                ],
                [
                    'admin_id' => $device->admin_id,
                    'if_name' => $interface['if_name'],
                    'if_descr' => $interface['if_descr'],
                    'if_alias' => $interface['if_alias'],
                    'if_speed' => $interface['if_speed'],
                    'oper_status' => $interface['oper_status'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $last = $previous->get($index);
            $inBps = $outBps = 0;

            if ($last) {
                $seconds = max(1, $sampledAt->getTimestamp() - Carbon::parse($last->sampled_at)->getTimestamp());
                $inDelta = (int) $interface['in_octets'] - (int) $last->in_octets;
                $outDelta = (int) $interface['out_octets'] - (int) $last->out_octets;

                // Counter wrap/reset: ignore the interval rather than emit a spike.
                if ($inDelta >= 0) {
                    $inBps = (int) round(($inDelta * 8) / $seconds);
                }
                if ($outDelta >= 0) {
                    $outBps = (int) round(($outDelta * 8) / $seconds);
                }
            }

            $utilization = 0.0;
            if ($interface['if_speed'] > 0) {
                $utilization = round((max($inBps, $outBps) / $interface['if_speed']) * 100, 2);
            }

            $samples[] = [
                'admin_id' => $device->admin_id,
                'device_type' => 'network_device',
                'device_id' => $device->id,
                'if_index' => $index,
                'if_name' => $interface['if_name'],
                'sampled_at' => $sampledAt,
                'in_octets' => $interface['in_octets'],
                'out_octets' => $interface['out_octets'],
                'in_bps' => $inBps,
                'out_bps' => $outBps,
                'utilization' => $utilization,
            ];
        }

        return $samples;
    }

    private function pollHealth(NetworkDevice $device, string $community, int $timeout, Carbon $sampledAt): bool
    {
        $cpu = $this->firstNumeric($device->ip_address, $community, (array) config('monitoring.snmp.cpu_oids', []), $timeout);

        $free = $this->firstNumeric($device->ip_address, $community, (array) config('monitoring.snmp.memory_free_oids', []), $timeout);
        $total = $this->firstNumeric($device->ip_address, $community, (array) config('monitoring.snmp.memory_total_oids', []), $timeout);

        $memoryPercent = null;
        if ($free !== null && $total !== null && $total > 0) {
            $memoryPercent = round((($total - $free) / $total) * 100, 2);
        }

        $uptime = null;
        try {
            $ticks = $this->snmp->get($device->ip_address, $community, self::OID_SYS_UPTIME, $timeout);
            if (is_numeric($ticks)) {
                $uptime = (int) round((int) $ticks / 100);
            }
        } catch (\Throwable) {
            // uptime is optional
        }

        $temperature = null;
        try {
            $value = $this->snmp->get($device->ip_address, $community, self::OID_MT_TEMPERATURE, $timeout);
            if (is_numeric($value) && (int) $value > -50 && (int) $value < 200) {
                $temperature = (float) $value;
            }
        } catch (\Throwable) {
            // temperature is optional
        }

        if ($cpu === null && $memoryPercent === null && $uptime === null) {
            return false;
        }

        return $this->storage->storeHealthSamples([[
            'admin_id' => $device->admin_id,
            'device_type' => 'network_device',
            'device_id' => $device->id,
            'sampled_at' => $sampledAt,
            'cpu_percent' => $cpu,
            'memory_percent' => $memoryPercent,
            'uptime_seconds' => $uptime,
            'temperature' => $temperature,
            'raw' => ['community' => null],
        ]]) > 0;
    }

    /**
     * @param  array<int, string>  $oids
     */
    private function firstNumeric(string $host, string $community, array $oids, int $timeout): ?float
    {
        foreach ($oids as $oid) {
            try {
                $value = $this->snmp->get($host, $community, $oid, $timeout);
            } catch (\Throwable) {
                continue;
            }

            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    private function operStatus(mixed $value): string
    {
        return match ((int) $value) {
            1 => 'up',
            2 => 'down',
            3 => 'testing',
            default => 'unknown',
        };
    }
}
