<?php

namespace App\Services;

use App\Models\AccessPoint;
use App\Models\Client;
use App\Models\NetworkAlert;
use App\Models\NetworkDevice;
use App\Models\NetworkLink;
use App\Models\OltDevice;
use App\Models\PppoeActive;
use App\Models\Router;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Heart of the monitoring module.
 *
 * One pass = ping every monitored device, recompute every link from its two
 * endpoints, then mirror the PPPoE sessions off the routers and ping their
 * assigned addresses. A status that actually flips (up <-> down) is written
 * into network_alerts and pushed to Telegram immediately; the very first
 * probe only records a baseline so a fresh install does not spam "DOWN".
 */
class NetworkMonitorService
{
    public function __construct(
        private readonly NetworkPingService $ping,
        private readonly TelegramAlertService $telegram,
    ) {}

    // ------------------------------------------------------------------- pass

    /**
     * @return array{devices:array,links:array,sessions:array}
     */
    public function checkAll(bool $includeSessions = true): array
    {
        $deviceStats = ['checked' => 0, 'up' => 0, 'down' => 0, 'alerts' => 0];
        $linkStats = ['checked' => 0, 'up' => 0, 'down' => 0, 'alerts' => 0];

        $devices = NetworkDevice::query()
            ->where('is_monitored', true)
            ->orderBy('id')
            ->get();

        foreach ($devices as $device) {
            $result = $this->checkDevice($device);

            $deviceStats['checked']++;
            $deviceStats[$result['status'] === 'up' ? 'up' : 'down']++;
            $deviceStats['alerts'] += $result['alerted'] ? 1 : 0;
        }

        foreach (NetworkLink::query()
            ->where(fn ($query) => $query->whereNull('label')->orWhere('label', 'not like', 'DEMO ·%'))
            ->orderBy('id')
            ->get() as $link) {
            $result = $this->checkLink($link);

            $linkStats['checked']++;
            $linkStats[$result['status'] === 'up' ? 'up' : 'down']++;
            $linkStats['alerts'] += $result['alerted'] ? 1 : 0;
        }

        $sessionStats = $includeSessions
            ? $this->syncActiveSessions()
            : ['synced' => 0, 'reachable' => 0, 'routers' => 0, 'failed' => 0];

        return [
            'devices' => $deviceStats,
            'links' => $linkStats,
            'sessions' => $sessionStats,
        ];
    }

    /**
     * Probe one device and only alert on a real transition.
     *
     * @return array{status:string, alerted:bool, latency:?int}
     */
    public function checkDevice(NetworkDevice $device): array
    {
        if (! $device->is_monitored) {
            return ['status' => $device->status, 'alerted' => false, 'latency' => $device->latency_ms];
        }

        $probe = $this->ping->check(
            (string) $device->ip_address,
            (string) ($device->check_type ?: 'icmp'),
            $device->tcp_port
        );

        $previous = (string) $device->status;
        $status = $probe['online'] ? 'up' : 'down';
        $latency = $probe['online'] ? $probe['latency_ms'] : null;

        $device->forceFill([
            'status' => $status,
            'latency_ms' => $latency,
            'last_checked_at' => now(),
        ]);

        if ($status === 'up') {
            $device->last_up_at = now();
        } else {
            $device->last_down_at = now();
        }

        $device->save();

        $alerted = false;

        // 'unknown' is the baseline: the first ever result is stored silently.
        if ($previous !== 'unknown' && $previous !== $status) {
            $alerted = $this->alertDevice($device, $status, $latency);
        }

        return ['status' => $status, 'alerted' => $alerted, 'latency' => $latency];
    }

    /**
     * A link is UP only when both endpoints answered their own ping.
     *
     * @return array{status:string, alerted:bool}
     */
    public function checkLink(NetworkLink $link): array
    {
        $link->loadMissing(['source', 'target']);

        $sourceUp = $link->source && $link->source->status === 'up';
        $targetUp = $link->target && $link->target->status === 'up';
        $status = $sourceUp && $targetUp ? 'up' : 'down';

        $previous = (string) $link->status;

        $link->forceFill([
            'status' => $status,
            'last_checked_at' => now(),
        ])->save();

        $alerted = false;

        if ($previous !== 'unknown' && $previous !== $status) {
            $alerted = $this->alertLink($link, $status);
        }

        return ['status' => $status, 'alerted' => $alerted];
    }

    // ---------------------------------------------------------------- alerts

    private function alertDevice(NetworkDevice $device, string $status, ?int $latency): bool
    {
        $up = $status === 'up';
        $title = $device->name.' is '.($up ? 'UP' : 'DOWN');

        $lines = [
            $up ? '🟢 <b>DEVICE UP</b>' : '🔴 <b>DEVICE DOWN</b>',
            '<b>'.e($device->name).'</b> ('.e($device->type_label).')',
            'IP: <code>'.e((string) $device->ip_address).'</code>',
        ];

        if ($device->location) {
            $lines[] = 'Location: '.e($device->location);
        }

        $lines[] = $up
            ? 'Latency: '.($latency !== null ? $latency.' ms' : 'n/a')
            : 'No ICMP/TCP response.';

        $lines[] = 'Time: '.now()->format('d M Y H:i:s');

        return $this->alert(
            $up ? 'device_up' : 'device_down',
            $up ? 'info' : 'critical',
            $title,
            implode("\n", $lines),
            ['admin_id' => $device->admin_id, 'device_id' => $device->id]
        );
    }

    private function alertLink(NetworkLink $link, string $status): bool
    {
        $up = $status === 'up';
        $source = $link->source?->name ?? 'Source';
        $target = $link->target?->name ?? 'Target';
        $title = $source.' ⇄ '.$target.' link '.($up ? 'UP' : 'DOWN');

        $lines = [
            $up ? '🟢 <b>LINK UP</b>' : '🔴 <b>LINK DOWN</b>',
            '<b>'.e($source).'</b> ⇄ <b>'.e($target).'</b>',
            'Medium: '.e($link->medium_label).($link->label ? ' — '.e($link->label) : ''),
            'Time: '.now()->format('d M Y H:i:s'),
        ];

        return $this->alert(
            $up ? 'link_up' : 'link_down',
            $up ? 'info' : 'critical',
            $title,
            implode("\n", $lines),
            [
                'admin_id' => $link->admin_id,
                'device_id' => $link->target_device_id,
                'link_id' => $link->id,
            ]
        );
    }

    private function alert(string $event, string $severity, string $title, string $message, array $context): bool
    {
        try {
            $result = $this->telegram->send($message, array_merge($context, [
                'event' => $event,
                'severity' => $severity,
                'title' => $title,
            ]));

            return (bool) ($result['ok'] ?? false);
        } catch (\Throwable $e) {
            Log::error('Network alert failed: '.$e->getMessage());

            return false;
        }
    }

    // -------------------------------------------------------------- pppoe live

    /**
     * Mirror /ppp/active from every router and ping each assigned address.
     *
     * @return array{synced:int, reachable:int, routers:int, failed:int}
     */
    public function syncActiveSessions(): array
    {
        $limit = max(0, (int) Setting::get('monitor_session_ping_limit', 120));
        $pinged = 0;

        $stats = ['synced' => 0, 'reachable' => 0, 'routers' => 0, 'failed' => 0];
        $now = now();

        $routers = Router::query()->orderBy('id')->get();
        $clientIds = Client::query()->pluck('id', 'username');

        foreach ($routers as $router) {
            $stats['routers']++;

            $mt = new PppoeMikrotikService;
            $connected = $mt->connect(
                $router->ip_address,
                $router->username,
                $router->password,
                $router->api_port
            );

            if (! $connected) {
                $stats['failed']++;

                // The router itself failed to answer, so every session on it is
                // effectively unreachable. Keep the row (history/billing needs
                // it) but flag the reachability so the dashboard tells the truth.
                PppoeActive::where('router_id', $router->id)->update([
                    'is_reachable' => false,
                    'last_ping_at' => $now,
                ]);

                continue;
            }

            $sessions = $mt->getActiveConnections();
            $mt->disconnect();

            $seen = [];

            foreach ($sessions as $session) {
                $username = trim((string) ($session['name'] ?? $session['user'] ?? ''));

                if ($username === '') {
                    continue;
                }

                $seen[] = $username;

                $row = PppoeActive::updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'username' => $username,
                    ],
                    [
                        'admin_id' => $router->admin_id,
                        'client_id' => $clientIds[$username] ?? null,
                        'profile' => $session['profile'] ?? null,
                        'service_name' => $session['service-name'] ?? null,
                        'caller_id' => $session['caller-id'] ?? null,
                        'address' => $session['address'] ?? null,
                        'uptime' => $session['uptime'] ?? null,
                        'bytes_in' => (int) ($session['bytes-in'] ?? 0),
                        'bytes_out' => (int) ($session['bytes-out'] ?? 0),
                        'session_id' => $session['.id'] ?? null,
                        'started_at' => $session['session-time-start'] ?? $row->started_at ?? $now,
                        'synced_at' => $now,
                    ]
                );

                $stats['synced']++;

                if ($pinged >= $limit) {
                    continue;
                }

                $address = trim((string) $row->address);

                if ($address === '') {
                    continue;
                }

                $probe = $this->ping->ping($address, 900);
                $pinged++;

                $row->forceFill([
                    'is_reachable' => $probe['online'],
                    'ping_ms' => $probe['online'] ? $probe['latency_ms'] : null,
                    'last_ping_at' => $now,
                ])->save();

                if ($probe['online']) {
                    $stats['reachable']++;
                }
            }

            // Sessions that vanished from the router are terminated sessions.
            PppoeActive::where('router_id', $router->id)
                ->when($seen !== [], fn ($q) => $q->whereNotIn('username', $seen))
                ->delete();
        }

        return $stats;
    }

    // ---------------------------------------------------------------- import

    /**
     * Build/refresh the topology from Routers, OLTs and Access Points.
     *
     * @return array{devices:int, links:int, routers:int, olts:int, aps:int}
     */
    public function importInfrastructure(?int $adminId = null): array
    {
        $routers = Router::query()
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->orderBy('id')
            ->get();

        $olts = OltDevice::query()
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->orderBy('id')
            ->get();

        $aps = AccessPoint::query()
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->orderBy('id')
            ->get();

        $created = 0;
        $links = 0;

        // Prefer the router already flagged as the core router, otherwise the
        // oldest router becomes the core so the map has a proper root node.
        $coreDevice = NetworkDevice::withoutGlobalScope('admin')
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->where('type', 'core_router')
            ->first();

        $core = $coreDevice
            ? $routers->first(fn (Router $router) => $router->ip_address === $coreDevice->ip_address)
            : null;
        $core ??= $routers->first();

        $routerDevices = [];

        foreach ($routers as $router) {
            $type = $core && $core->id === $router->id ? 'core_router' : 'router';

            $device = $this->upsertDevice($router->admin_id, [
                'branch_id' => $router->branch_id,
                'name' => $router->name ?: $router->ip_address,
                'type' => $type,
                'ip_address' => $router->ip_address,
                'location' => $router->location,
                'check_type' => 'tcp',
                'tcp_port' => $router->api_port ?: 8728,
                'is_monitored' => true,
            ]);

            $routerDevices[$router->id] = $device;
            $created++;
        }

        $coreDevice = $core ? ($routerDevices[$core->id] ?? null) : null;

        foreach ($olts as $olt) {
            // OLT normally sits behind the MikroTik with a dst-nat (telnet port forward),
            // so the stored host is the MikroTik IP. ICMP would only prove the router is up,
            // therefore we probe the forwarded telnet port with a TCP connect instead.
            $device = $this->upsertDevice($olt->admin_id, [
                'name' => $olt->name,
                'type' => 'olt',
                'ip_address' => $olt->host,
                'vendor' => $olt->vendor,
                'location' => null,
                'check_type' => 'tcp',
                'tcp_port' => $olt->port ?: 23,
                'is_monitored' => true,
            ]);

            $created++;

            if ($coreDevice) {
                $links += $this->upsertLink($olt->admin_id, $coreDevice, $device, 'fiber', 'Uplink');
            }
        }

        foreach ($aps as $ap) {
            $parent = $ap->router_id ? ($routerDevices[$ap->router_id] ?? $coreDevice) : $coreDevice;

            $device = $this->upsertDevice($ap->admin_id, [
                'name' => $ap->name,
                'type' => 'ap',
                'ip_address' => $ap->ip_address,
                'mac_address' => $ap->mac_address,
                'model' => $ap->model,
                'location' => $ap->location,
                'parent_id' => $parent?->id,
                'check_type' => 'icmp',
                'tcp_port' => null,
                'is_monitored' => true,
            ]);

            $created++;

            if ($parent) {
                $links += $this->upsertLink($ap->admin_id, $parent, $device, 'wireless', 'Wireless');
            }
        }

        return [
            'devices' => $created,
            'links' => $links,
            'routers' => $routers->count(),
            'olts' => $olts->count(),
            'aps' => $aps->count(),
        ];
    }

    private function upsertDevice(?int $adminId, array $attributes): NetworkDevice
    {
        $ip = trim((string) ($attributes['ip_address'] ?? ''));

        $device = NetworkDevice::withoutGlobalScope('admin')
            ->where('admin_id', $adminId)
            ->where('ip_address', $ip)
            ->first();

        if (! $device) {
            $device = new NetworkDevice;
            $device->admin_id = $adminId;
            $device->ip_address = $ip;
            $device->status = 'unknown';
        }

        $device->fill($attributes);
        $device->save();

        return $device;
    }

    private function upsertLink(?int $adminId, NetworkDevice $source, NetworkDevice $target, string $medium, ?string $label): int
    {
        if (! $source->exists || ! $target->exists || $source->id === $target->id) {
            return 0;
        }

        $link = NetworkLink::withoutGlobalScope('admin')
            ->where('admin_id', $adminId)
            ->where('source_device_id', $source->id)
            ->where('target_device_id', $target->id)
            ->first();

        if ($link) {
            $link->fill(['medium' => $medium, 'label' => $label]);
            $link->save();

            return 0;
        }

        NetworkLink::withoutGlobalScope('admin')->create([
            'admin_id' => $adminId,
            'branch_id' => $target->branch_id ?? $source->branch_id,
            'source_device_id' => $source->id,
            'target_device_id' => $target->id,
            'label' => $label,
            'medium' => $medium,
            'status' => 'unknown',
        ]);

        return 1;
    }

    // ----------------------------------------------------------------- payload

    /**
     * Everything the topology canvas and its side panels poll for.
     */
    public function payload(): array
    {
        $devices = NetworkDevice::query()->orderBy('name')->get();
        $links = NetworkLink::query()->with(['source:id,name,status,notes', 'target:id,name,status,notes'])->get();

        $nodes = $devices->map(fn (NetworkDevice $device) => [
            'id' => $device->id,
            'label' => $device->name,
            'type' => $device->type,
            'type_label' => $device->type_label,
            'ip' => $device->ip_address,
            'status' => $device->status,
            'is_demo' => $device->is_demo,
            'latency' => $device->latency_ms,
            'location' => $device->location,
            'x' => $device->map_x,
            'y' => $device->map_y,
            'last_checked' => optional($device->last_checked_at)->diffForHumans(),
        ])->values();

        $edges = $links->map(fn (NetworkLink $link) => [
            'id' => $link->id,
            'from' => $link->source_device_id,
            'to' => $link->target_device_id,
            'label' => $link->label ?: $link->medium_label,
            'medium' => $link->medium,
            'status' => $link->status,
            'is_demo' => $link->is_demo,
            'source' => $link->source?->name,
            'target' => $link->target?->name,
        ])->values();

        $adminId = auth('admin')->id();
        $sessions = PppoeActive::query()
            ->when($adminId, fn ($query) => $query->where('admin_id', $adminId))
            ->with('router:id,name')
            ->orderByRaw('is_reachable is null')
            ->orderBy('username')
            ->limit(200)
            ->get()
            ->map(fn (PppoeActive $active) => [
                'id' => $active->id,
                'username' => $active->username,
                'profile' => $active->profile,
                'address' => $active->address,
                'router' => str_starts_with((string) $active->username, 'DEMO-')
                    ? 'DEMO BRAS-01'
                    : $active->router?->name,
                'router_id' => $active->router_id,
                'uptime' => $active->uptime,
                'ping_ms' => $active->ping_ms,
                'reachable' => $active->is_reachable,
                'is_demo' => str_starts_with((string) $active->username, 'DEMO-'),
                'last_ping' => optional($active->last_ping_at)->diffForHumans(),
            ]);

        $alertQuery = NetworkAlert::query();

        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'sessions' => $sessions,
            'stats' => [
                'devices' => $devices->count(),
                'devices_up' => $devices->where('status', 'up')->count(),
                'devices_down' => $devices->where('status', 'down')->count(),
                'devices_unknown' => $devices->where('status', 'unknown')->count(),
                'links' => $links->count(),
                'links_up' => $links->where('status', 'up')->count(),
                'links_down' => $links->where('status', 'down')->count(),
                'sessions' => $sessions->count(),
                'sessions_reachable' => $sessions->where('reachable', true)->count(),
                'alerts_today' => (clone $alertQuery)->where('created_at', '>=', now()->startOfDay())->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Persist dragged node positions coming from the map.
     *
     * @param  array<int|string, array{x?:float|int|null, y?:float|int|null}>  $positions
     */
    public function saveLayout(array $positions): int
    {
        $saved = 0;

        foreach ($positions as $id => $point) {
            if (! is_array($point)) {
                continue;
            }

            $device = NetworkDevice::find((int) $id);

            if (! $device) {
                continue;
            }

            $device->forceFill([
                'map_x' => isset($point['x']) ? round((float) $point['x'], 2) : null,
                'map_y' => isset($point['y']) ? round((float) $point['y'], 2) : null,
            ])->save();

            $saved++;
        }

        return $saved;
    }

    /**
     * Prune alert history so the table cannot grow without bound.
     */
    public function pruneAlerts(int $days = 30): int
    {
        return NetworkAlert::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }

    /**
     * Cheap aggregate for the dashboard cards.
     */
    public function summary(): array
    {
        $devices = NetworkDevice::query()->get(['status']);
        $links = NetworkLink::query()->get(['status']);
        $adminId = auth('admin')->id();
        $sessions = PppoeActive::query()
            ->when($adminId, fn ($query) => $query->where('admin_id', $adminId));

        return [
            'devices' => $devices->count(),
            'devices_up' => $devices->where('status', 'up')->count(),
            'devices_down' => $devices->where('status', 'down')->count(),
            'links' => $links->count(),
            'links_down' => $links->where('status', 'down')->count(),
            'sessions' => (clone $sessions)->count(),
            'sessions_online' => (clone $sessions)->where('is_reachable', true)->count(),
        ];
    }

    /**
     * Grouping helper used by the command so a slow sweep can be split per ISP.
     */
    public function adminIds(): array
    {
        return NetworkDevice::withoutGlobalScope('admin')
            ->whereNotNull('admin_id')
            ->distinct()
            ->pluck('admin_id')
            ->merge(
                Router::withoutGlobalScope('admin')->whereNotNull('admin_id')->distinct()->pluck('admin_id')
            )
            ->unique()
            ->values()
            ->all();
    }
}
