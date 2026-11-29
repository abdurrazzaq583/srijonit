<?php

namespace App\Services;

use App\Models\NetworkAlert;
use App\Models\NetworkDevice;
use App\Models\NetworkLink;
use App\Models\PppoeActive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates isolated, clearly marked demo records for the Network Monitor.
 * Demo equipment is never probed, and demo PPPoE sessions have no router ID.
 *
 * The topology mirrors a small Dhaka ISP:
 *   Core -> Border/Transit + Zone BNGs -> Aggregation switches -> OLTs -> Access points
 * plus a server farm hanging off the core.
 */
class NetworkMonitorDemoService
{
    private const DEVICE_MARKER = '[NETWORK-MONITOR-DEMO]';

    private const EXPECTED = [
        'devices' => 100,
        'links' => 106,
        'sessions' => 140,
        'alerts' => 13,
    ];

    public function counts(int $adminId): array
    {
        $deviceIds = $this->demoDeviceQuery($adminId)->pluck('id')->all();

        $counts = [
            'devices' => count($deviceIds),
            'links' => $deviceIds
                ? NetworkLink::withoutGlobalScope('admin')
                    ->where('admin_id', $adminId)
                    ->whereIn('source_device_id', $deviceIds)
                    ->count()
                : 0,
            'sessions' => PppoeActive::query()
                ->where('admin_id', $adminId)
                ->where('username', 'like', 'DEMO-%')
                ->count(),
            'alerts' => NetworkAlert::withoutGlobalScope('admin')
                ->where('admin_id', $adminId)
                ->where('channel', 'demo')
                ->count(),
        ];

        return $counts + ['total' => array_sum($counts)];
    }

    /**
     * Seed a complete demo ISP: 100 devices, 106 links, 140 PPPoE sessions
     * and 13 sample alerts. Running it again only re-creates missing pieces.
     *
     * @return array{devices:int,links:int,sessions:int,alerts:int,total:int,already_present:bool}
     */
    public function seed(int $adminId, ?int $branchId = null): array
    {
        $existing = $this->counts($adminId);

        if ($existing['devices'] === self::EXPECTED['devices']
            && $existing['links'] === self::EXPECTED['links']
            && $existing['sessions'] === self::EXPECTED['sessions']
            && $existing['alerts'] === self::EXPECTED['alerts']) {
            return $existing + ['already_present' => true];
        }

        if ($existing['total'] > 0) {
            $this->clear($adminId);
        }

        return DB::transaction(fn () => $this->build($adminId, $branchId));
    }

    private function build(int $adminId, ?int $branchId): array
    {
        $now = now();
        $specs = [];

        $make = function (string $key, string $name, string $type, string $vendor, string $model, string $location, string $ip, ?string $parent) use (&$specs) {
            $specs[] = compact('key', 'name', 'type', 'vendor', 'model', 'location', 'ip', 'parent');
        };

        // ---- Core & transit -------------------------------------------------
        $make('core', 'DHK-CORE-01', 'core_router', 'MikroTik', 'CCR2004-1G-12S+2XS', 'Dhaka · Core POP', '10.50.0.1', null);
        $make('border1', 'DHK-BORDER-01', 'router', 'MikroTik', 'CCR1036-8G-2S+', 'Dhaka · Transit A', '10.50.0.2', 'core');
        $make('border2', 'DHK-BORDER-02', 'router', 'MikroTik', 'CCR1036-8G-2S+', 'Dhaka · Transit B', '10.50.0.3', 'core');

        // ---- Six access zones ----------------------------------------------
        $zones = [
            ['code' => 'MIRPUR', 'name' => 'Mirpur', 'switch' => ['Cisco', 'Catalyst 9300'], 'olts' => [['Huawei', 'MA5800-X7'], ['ZTE', 'C320'], ['FiberHome', 'AN5516-06']], 'aps' => [['Ubiquiti', 'LTU Rocket'], ['TP-Link', 'EAP660 HD'], ['MikroTik', 'wAP ac']]],
            ['code' => 'UTTARA', 'name' => 'Uttara', 'switch' => ['Huawei', 'S5735-L24T4S'], 'olts' => [['ZTE', 'C320'], ['Huawei', 'MA5800-X7'], ['FiberHome', 'AN5516-06']], 'aps' => [['Ubiquiti', 'LTU Rocket'], ['Cambium', 'ePMP 3000'], ['TP-Link', 'EAP660 HD']]],
            ['code' => 'DHANMONDI', 'name' => 'Dhanmondi', 'switch' => ['Cisco', 'Catalyst 9300'], 'olts' => [['Huawei', 'MA5800-X7'], ['ZTE', 'C320'], ['HSGQ', 'E04']], 'aps' => [['TP-Link', 'EAP660 HD'], ['Ubiquiti', 'LTU Rocket'], ['MikroTik', 'wAP ac']]],
            ['code' => 'SAVAR', 'name' => 'Savar', 'switch' => ['Huawei', 'S5735-L24T4S'], 'olts' => [['ZTE', 'C320'], ['FiberHome', 'AN5516-06'], ['Huawei', 'MA5800-X7']], 'aps' => [['MikroTik', 'wAP ac'], ['Ubiquiti', 'LTU Rocket'], ['TP-Link', 'EAP660 HD']]],
            ['code' => 'GAZIPUR', 'name' => 'Gazipur', 'switch' => ['Cisco', 'Catalyst 9300'], 'olts' => [['FiberHome', 'AN5516-06'], ['Huawei', 'MA5800-X7'], ['ZTE', 'C320']], 'aps' => [['Ubiquiti', 'LTU Rocket'], ['TP-Link', 'EAP660 HD'], ['Cambium', 'ePMP 3000']]],
            ['code' => 'NARAYANGANJ', 'name' => 'Narayanganj', 'switch' => ['Huawei', 'S5735-L24T4S'], 'olts' => [['Huawei', 'MA5800-X7'], ['FiberHome', 'AN5516-06'], ['ZTE', 'C320']], 'aps' => [['TP-Link', 'EAP660 HD'], ['MikroTik', 'wAP ac'], ['Ubiquiti', 'LTU Rocket']]],
        ];

        foreach ($zones as $zi => $zone) {
            $zoneKey = 'zr'.$zi;
            $switchKey = 'sw'.$zi;

            $make($zoneKey, 'BNG-'.$zone['code'].'-01', 'router', 'MikroTik', 'CCR2004-1G-12S+2XS', 'Dhaka · '.$zone['name'], '10.50.0.'.(11 + $zi), 'core');
            $make($switchKey, 'SW-'.$zone['code'].'-AGG-01', 'switch', $zone['switch'][0], $zone['switch'][1], $zone['name'].' · Aggregation', '10.50.1.'.($zi + 1), $zoneKey);

            foreach ($zone['olts'] as $oi => $oltVendor) {
                $oltKey = 'olt'.$zi.'_'.($oi + 1);
                $make($oltKey, 'OLT-'.$zone['code'].'-0'.($oi + 1), 'olt', $oltVendor[0], $oltVendor[1], $zone['name'].' · PON '.($oi + 1), '10.50.3.'.($zi * 3 + $oi + 1), $switchKey);

                for ($ai = 1; $ai <= 3; $ai++) {
                    $apVendor = $zone['aps'][($oi + $ai) % 3];
                    $sector = ($oi * 3) + $ai;
                    $make(
                        'ap'.$zi.'_'.($oi + 1).'_'.$ai,
                        'AP-'.$zone['code'].'-'.sprintf('%02d', $sector),
                        'ap',
                        $apVendor[0],
                        $apVendor[1],
                        $zone['name'].' · Sector '.$sector,
                        '10.50.4.'.($zi * 9 + $sector),
                        $oltKey
                    );
                }
            }
        }

        // ---- Server farm ----------------------------------------------------
        $servers = [
            ['SRV-RADIUS-01', 'Dell', 'PowerEdge R650', 'RADIUS AAA'],
            ['SRV-RADIUS-02', 'Dell', 'PowerEdge R650', 'RADIUS AAA (standby)'],
            ['SRV-BILLING-01', 'Supermicro', 'SYS-1029P', 'Billing & invoicing'],
            ['SRV-BTRC-LOG-01', 'Dell', 'PowerEdge R450', 'BTRC log server'],
            ['SRV-SYSLOG-01', 'Dell', 'PowerEdge R450', 'Syslog collector'],
            ['SRV-DNS-CACHE-01', 'HP', 'ProLiant DL360', 'DNS resolver'],
            ['SRV-WEB-CACHE-01', 'Supermicro', 'SYS-1029P', 'Web cache / CDN'],
            ['SRV-NMS-01', 'Dell', 'PowerEdge R350', 'NMS & monitoring'],
            ['SRV-BACKUP-01', 'Supermicro', 'SYS-6029P', 'Backup storage'],
            ['SRV-VPN-01', 'HP', 'ProLiant DL360', 'VPN concentrator'],
            ['SRV-VOIP-01', 'Dell', 'PowerEdge R350', 'VoIP / SIP'],
            ['SRV-STREAM-01', 'Supermicro', 'SYS-1029P', 'Media streaming'],
            ['SRV-MAIL-01', 'Dell', 'PowerEdge R350', 'Mail relay'],
        ];

        foreach ($servers as $si => $server) {
            $make('srv'.$si, $server[0], 'server', $server[1], $server[2], 'Dhaka · Server room', '10.50.2.'.($si + 1), 'core');
        }

        // ---- Create devices -------------------------------------------------
        $downNames = [
            'OLT-SAVAR-03', 'OLT-GAZIPUR-02', 'SW-SAVAR-AGG-01', 'SRV-BACKUP-01',
            'AP-MIRPUR-08', 'AP-UTTARA-05', 'AP-DHANMONDI-04', 'AP-NARAYANGANJ-09',
        ];
        $unknownNames = ['AP-SAVAR-02', 'AP-GAZIPUR-06', 'AP-NARAYANGANJ-03', 'AP-MIRPUR-09'];

        $devices = [];
        $total = count($specs);

        foreach ($specs as $i => $spec) {
            $status = in_array($spec['name'], $downNames, true)
                ? 'down'
                : (in_array($spec['name'], $unknownNames, true) ? 'unknown' : 'up');
            $isUp = $status === 'up';

            $latency = match ($spec['type']) {
                'core_router' => 1,
                'router' => 2 + ($i % 4),
                'switch' => 3 + ($i % 5),
                'olt' => 5 + ($i % 9),
                'ap' => 8 + ($i % 26),
                'server' => 1 + ($i % 3),
                default => null,
            };

            $device = NetworkDevice::withoutGlobalScope('admin')->create([
                'admin_id' => $adminId,
                'branch_id' => $branchId,
                'name' => $spec['name'],
                'type' => $spec['type'],
                'ip_address' => $spec['ip'],
                'mac_address' => sprintf('02:5A:C0:%02X:%02X:%02X', intdiv($i + 1, 65536) % 256, intdiv($i + 1, 256) % 256, ($i + 1) % 256),
                'vendor' => $spec['vendor'],
                'model' => $spec['model'],
                'location' => $spec['location'],
                'parent_id' => $spec['parent'] ? ($devices[$spec['parent']]->id ?? null) : null,
                'check_type' => 'icmp',
                'is_monitored' => false,
                'status' => $status,
                'latency_ms' => $isUp ? $latency : null,
                'last_checked_at' => $now->copy()->subMinutes($i % 9),
                'last_up_at' => $isUp ? $now->copy()->subMinutes($i % 21) : null,
                'last_down_at' => $status === 'down' ? $now->copy()->subMinutes(3 + ($i % 47)) : null,
                'notes' => self::DEVICE_MARKER.' Demo ISP equipment ('.$total.' nodes); excluded from live probes.',
            ]);

            $devices[$spec['key']] = $device;
        }

        // ---- Links ----------------------------------------------------------
        $linkIndex = 0;
        $link = function (NetworkDevice $from, NetworkDevice $to, string $label, string $medium, bool $forceDown = false) use (&$linkIndex, $adminId, $branchId, $now) {
            $status = 'up';
            if ($forceDown || $from->status === 'down' || $to->status === 'down') {
                $status = 'down';
            } elseif ($from->status === 'unknown' || $to->status === 'unknown') {
                $status = 'unknown';
            }

            NetworkLink::withoutGlobalScope('admin')->create([
                'admin_id' => $adminId,
                'branch_id' => $branchId,
                'source_device_id' => $from->id,
                'target_device_id' => $to->id,
                'label' => $label,
                'medium' => $medium,
                'status' => $status,
                'utilization' => match ($status) {
                    'up' => (float) (12 + (($linkIndex * 17) % 63)),
                    'down' => 0.0,
                    default => null,
                },
                'last_checked_at' => $now->copy()->subMinutes($linkIndex % 6),
            ]);

            $linkIndex++;
        };

        $link($devices['core'], $devices['border1'], '10G Transit Uplink', 'fiber');
        $link($devices['core'], $devices['border2'], '10G Transit Uplink', 'fiber');
        $link($devices['border1'], $devices['border2'], '10G IX Peering (redundant)', 'fiber');

        foreach ($zones as $zi => $zone) {
            $link($devices['core'], $devices['zr'.$zi], '40G Backbone', 'fiber');
            $link($devices['zr'.$zi], $devices['sw'.$zi], '10G Aggregation', 'fiber');

            for ($oi = 1; $oi <= 3; $oi++) {
                $olt = $devices['olt'.$zi.'_'.$oi];
                $forceDown = $zone['code'] === 'DHANMONDI' && $oi === 2;
                $link($devices['sw'.$zi], $olt, 'GPON Feeder Uplink', 'fiber', $forceDown);

                for ($ai = 1; $ai <= 3; $ai++) {
                    $link(
                        $olt,
                        $devices['ap'.$zi.'_'.$oi.'_'.$ai],
                        $ai === 2 ? 'PtP Wireless Backhaul' : 'Access Fiber',
                        $ai === 2 ? 'wireless' : 'ethernet'
                    );
                }
            }
        }

        // Protected ring between zone BNGs (Savar -> Gazipur link is cut in the demo).
        for ($zi = 0; $zi < count($zones); $zi++) {
            $next = ($zi + 1) % count($zones);
            $link(
                $devices['zr'.$zi],
                $devices['zr'.$next],
                '20G Ring Protection',
                'fiber',
                $zi === 3
            );
        }

        foreach ($servers as $si => $server) {
            $link($devices['core'], $devices['srv'.$si], '1G Management', 'ethernet');
        }

        // ---- Demo PPPoE sessions -------------------------------------------
        $hasPingMs = Schema::hasColumn('pppoe_actives', 'ping_ms');
        $hasReachable = Schema::hasColumn('pppoe_actives', 'is_reachable');
        $hasLastPing = Schema::hasColumn('pppoe_actives', 'last_ping_at');

        $profiles = ['Home-10M', 'Home-20M', 'Home-30M', 'Home-50M', 'Business-50M', 'Business-100M', 'Corporate-200M'];
        $offline = [7, 19, 31, 43, 58, 66, 79, 88, 97, 109, 121, 133];

        for ($i = 1; $i <= self::EXPECTED['sessions']; $i++) {
            $reachable = ! in_array($i, $offline, true);
            $hours = 3 + (($i * 23) % 320);
            $started = $now->copy()->subHours($hours)->subMinutes(($i * 11) % 60);

            $session = new PppoeActive;
            $fields = [
                'admin_id' => $adminId,
                'router_id' => null,
                'client_id' => null,
                'username' => sprintf('DEMO-sub-%03d', $i),
                'profile' => $profiles[($i - 1) % count($profiles)],
                'service_name' => 'pppoe',
                'caller_id' => sprintf('02:88:00:%02X:%02X:%02X', intdiv($i, 256), $i % 256, ($i * 7) % 256),
                'address' => '100.72.'.(intdiv($i, 200) + 1).'.'.(($i % 200) + 1),
                'uptime' => sprintf('%dd %02dh %02dm', intdiv($hours, 24), $hours % 24, ($i * 13) % 60),
                'bytes_in' => 9000000 + ($i * 2531047),
                'bytes_out' => 15000000 + ($i * 3920871),
                'session_id' => sprintf('DEMO-SESSION-%03d', $i),
                'started_at' => $started,
                'synced_at' => $now->copy()->subSeconds($i * 17),
            ];

            if ($hasPingMs) {
                $fields['ping_ms'] = $reachable ? 4 + (($i * 7) % 31) : null;
            }
            if ($hasReachable) {
                $fields['is_reachable'] = $reachable;
            }
            if ($hasLastPing) {
                $fields['last_ping_at'] = $now->copy()->subSeconds($i * 17);
            }

            $session->forceFill($fields)->save();
        }

        // ---- Demo alerts ----------------------------------------------------
        $alertSamples = [
            ['device_down', 'critical', 'OLT-SAVAR-03 optical signal loss', 'Sample PON outage on the Savar access segment.'],
            ['link_down', 'critical', 'Savar → Gazipur ring cut', 'Sample protection path is carrying traffic after a fiber fault.'],
            ['pppoe_down', 'warning', 'Subscriber session dropped', 'Sample PPPoE reconnect event on the Uttara access network.'],
            ['device_up', 'info', 'DHK-BORDER-02 recovered', 'Sample recovery recorded after a brief transit router restart.'],
            ['link_up', 'info', 'Mirpur backbone link restored', 'Sample 40G backbone returned to service.'],
            ['device_down', 'warning', 'AP-MIRPUR-08 not responding', 'Sample access point outage; nearby customers moved to AP-MIRPUR-07.'],
            ['pppoe_down', 'warning', 'Twelve sessions exceeded retry limit', 'Sample subscriber sessions are awaiting automatic reconnection.'],
            ['device_up', 'info', 'OLT-DHANMONDI-01 temperature normal', 'Sample OLT returned to its normal operating range.'],
            ['link_down', 'warning', 'Dhanmondi feeder interruption', 'Sample GPON feeder interruption affected a small access segment.'],
            ['pppoe_down', 'info', 'Business-100M session renewed', 'Sample business subscriber re-authenticated successfully.'],
            ['device_up', 'info', 'Core route convergence complete', 'Sample routing reconvergence completed after a redundant path change.'],
            ['device_down', 'warning', 'SW-SAVAR-AGG-01 uplink flapping', 'Sample aggregation switch is dropping management connectivity.'],
            ['device_up', 'info', 'SRV-BACKUP-01 back online', 'Sample backup node rejoined the management VLAN.'],
        ];

        foreach ($alertSamples as $index => [$event, $severity, $title, $message]) {
            $sentAt = $now->copy()->subMinutes(17 + ($index * 41));

            $alert = NetworkAlert::withoutGlobalScope('admin')->create([
                'admin_id' => $adminId,
                'event' => $event,
                'severity' => $severity,
                'title' => $title,
                'message' => self::DEVICE_MARKER.' '.$message,
                'channel' => 'demo',
                'status' => 'skipped',
                'sent_at' => null,
            ]);

            $alert->forceFill(['created_at' => $sentAt, 'updated_at' => $sentAt])->save();
        }

        return $this->counts($adminId) + ['already_present' => false];
    }

    public function clear(int $adminId): int
    {
        $counts = $this->counts($adminId);
        $deviceIds = $this->demoDeviceQuery($adminId)->pluck('id')->all();

        DB::transaction(function () use ($adminId, $deviceIds) {
            NetworkAlert::withoutGlobalScope('admin')
                ->where('admin_id', $adminId)
                ->where('channel', 'demo')
                ->delete();

            PppoeActive::query()
                ->where('admin_id', $adminId)
                ->where('username', 'like', 'DEMO-%')
                ->delete();

            if ($deviceIds) {
                NetworkLink::withoutGlobalScope('admin')
                    ->where('admin_id', $adminId)
                    ->where(function ($query) use ($deviceIds) {
                        $query->whereIn('source_device_id', $deviceIds)
                            ->orWhereIn('target_device_id', $deviceIds);
                    })
                    ->delete();

                NetworkDevice::withoutGlobalScope('admin')
                    ->whereIn('id', $deviceIds)
                    ->delete();
            }
        });

        return $counts['total'];
    }

    private function demoDeviceQuery(int $adminId)
    {
        return NetworkDevice::withoutGlobalScope('admin')
            ->where('admin_id', $adminId)
            ->where(function ($query) {
                $query->where('notes', 'like', '%'.self::DEVICE_MARKER.'%')
                    ->orWhere('notes', 'like', '%demo-seed%');
            });
    }
}
