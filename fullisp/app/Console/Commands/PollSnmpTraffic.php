<?php

namespace App\Console\Commands;

use App\Models\NetworkDevice;
use App\Services\Traffic\TrafficPollingService;
use Illuminate\Console\Command;

class PollSnmpTraffic extends Command
{
    protected $signature = 'snmp:poll
        {--device= : Poll a single network_devices id}
        {--loop= : Keep polling every N seconds (10-30 recommended)}
        {--admin= : Restrict to one admin id}
        {--limit= : Maximum number of devices per pass}';

    protected $description = 'Poll interface traffic (ifHCInOctets/ifHCOutOctets) and CPU/RAM over SNMP';

    public function handle(TrafficPollingService $poller): int
    {
        if (! config('monitoring.snmp.enabled', true)) {
            $this->warn('SNMP polling is disabled (SNMP_POLL_ENABLED=false).');

            return self::SUCCESS;
        }

        $loop = $this->option('loop') !== null ? max(5, (int) $this->option('loop')) : 0;
        $adminId = $this->option('admin') !== null ? (int) $this->option('admin') : null;
        $limit = (int) ($this->option('limit') ?? 0);

        do {
            $startedAt = microtime(true);

            if ($deviceId = $this->option('device')) {
                $device = NetworkDevice::find((int) $deviceId);
                if (! $device) {
                    $this->error('Device not found: '.$deviceId);

                    return self::FAILURE;
                }

                $result = $poller->pollDevice($device, force: true);
                $this->line(sprintf(
                    '[%s] %s: %s — %d interfaces, %d samples, health %s',
                    now()->format('H:i:s'),
                    $device->name,
                    $result['message'],
                    $result['interfaces'],
                    $result['stored'],
                    $result['health'] ? 'yes' : 'no'
                ));
            } else {
                $result = $poller->pollAll($adminId, $limit);
                $this->line(sprintf(
                    '[%s] devices %d, polled %d, failed %d, samples %d, health %d (driver: %s)',
                    now()->format('H:i:s'),
                    $result['devices'],
                    $result['polled'],
                    $result['failed'],
                    $result['samples'],
                    $result['health'],
                    config('clickhouse.enabled') ? 'clickhouse' : 'mysql'
                ));
            }

            if ($loop === 0) {
                break;
            }

            $elapsed = microtime(true) - $startedAt;
            $sleep = (int) max(1, $loop - $elapsed);
            sleep($sleep);
        } while (true);

        return self::SUCCESS;
    }
}
