<?php

namespace App\Services\Radius;

use App\Models\RadAcct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Read model over FreeRADIUS `radacct`.
 *
 * radacct has no admin_id, so tenant isolation goes through the NAS address:
 * only sessions whose nasipaddress belongs to one of the tenant's routers are
 * visible. The daemon remains the only writer of radacct.
 */
class RadiusAccountingService
{
    /** @var array<int, array<string, int>> */
    private array $routerIpCache = [];

    /**
     * @return array{active:int, today_sessions:int, in_octets:int, out_octets:int, unique_users:int}
     */
    public function summary(?int $adminId = null): array
    {
        $base = $this->baseQuery($adminId);

        $active = (clone $base)->whereNull('acctstoptime')->count();

        $today = (clone $base)
            ->where(function ($query) {
                $query->where('acctstarttime', '>=', now()->startOfDay())
                    ->orWhere('acctupdatetime', '>=', now()->startOfDay())
                    ->orWhereNull('acctstoptime');
            });

        $totals = (clone $today)
            ->selectRaw('COALESCE(SUM(acctinputoctets), 0) AS in_octets, COALESCE(SUM(acctoutputoctets), 0) AS out_octets')
            ->first();

        return [
            'active' => $active,
            'today_sessions' => (clone $today)->count(),
            'in_octets' => (int) ($totals->in_octets ?? 0),
            'out_octets' => (int) ($totals->out_octets ?? 0),
            'unique_users' => (clone $today)->distinct('username')->count('username'),
        ];
    }

    /**
     * @param  array{username?:string, ip?:string, status?:string, from?:mixed, to?:mixed}  $filters
     * @return array{data:array<int, array<string, mixed>>, total:int, page:int, per_page:int}
     */
    public function sessions(?int $adminId, array $filters = [], int $perPage = 50, int $page = 1): array
    {
        $perPage = max(1, min(200, $perPage));
        $page = max(1, $page);

        $query = $this->baseQuery($adminId);

        if (! empty($filters['username'])) {
            $query->where('username', 'like', '%'.trim((string) $filters['username']).'%');
        }

        if (! empty($filters['ip'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('framedipaddress', 'like', '%'.trim((string) $filters['ip']).'%')
                    ->orWhere('callingstationid', 'like', '%'.trim((string) $filters['ip']).'%');
            });
        }

        if (($filters['status'] ?? '') === 'active') {
            $query->whereNull('acctstoptime');
        } elseif (($filters['status'] ?? '') === 'closed') {
            $query->whereNotNull('acctstoptime');
        }

        if ($from = $this->date($filters['from'] ?? null)) {
            $query->where('acctstarttime', '>=', $from);
        }

        if ($to = $this->date($filters['to'] ?? null)) {
            $query->where('acctstarttime', '<=', $to);
        }

        $total = (clone $query)->count();

        $data = $query->orderByDesc('acctstarttime')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (RadAcct $row) => $this->format($row))
            ->all();

        return ['data' => $data, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    /**
     * Sessions for one subscriber, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function history(string $username, ?int $adminId = null, int $limit = 100): array
    {
        return $this->baseQuery($adminId)
            ->where('username', $username)
            ->orderByDesc('acctstarttime')
            ->limit(max(1, min(500, $limit)))
            ->get()
            ->map(fn (RadAcct $row) => $this->format($row))
            ->all();
    }

    /**
     * Mirror live RADIUS sessions into pppoe_actives so the existing PPPoE pages
     * and the dashboard see accounting octets even when MikroTik API polling is
     * unavailable. Existing rows are updated; new rows are never invented here.
     *
     * @return array{seen:int, updated:int, skipped:int}
     */
    public function syncActiveSessions(?int $adminId = null): array
    {
        $result = ['seen' => 0, 'updated' => 0, 'skipped' => 0];
        $routerMap = $this->routerIps($adminId);

        if ($routerMap === []) {
            return $result;
        }

        RadAcct::query()
            ->whereIn('nasipaddress', array_keys($routerMap))
            ->whereNull('acctstoptime')
            ->orderBy('radacctid')
            ->chunk(500, function ($sessions) use ($routerMap, &$result) {
                foreach ($sessions as $session) {
                    /** @var RadAcct $session */
                    $result['seen']++;
                    $routerId = $routerMap[$session->nasipaddress] ?? null;

                    if (! $routerId) {
                        $result['skipped']++;

                        continue;
                    }

                    $updated = DB::table('pppoe_actives')
                        ->where('router_id', $routerId)
                        ->where('username', $session->username)
                        ->update([
                            'session_id' => $session->acctsessionid ?: $session->acctuniqueid,
                            'address' => $session->framedipaddress,
                            'caller_id' => $session->callingstationid,
                            'bytes_in' => (int) $session->acctinputoctets,
                            'bytes_out' => (int) $session->acctoutputoctets,
                            'started_at' => $session->acctstarttime,
                            'synced_at' => now(),
                            'updated_at' => now(),
                        ]);

                    if ($updated > 0) {
                        $result['updated']++;
                    } else {
                        $result['skipped']++;
                    }
                }
            });

        Log::info('RADIUS accounting sync', $result);

        return $result;
    }

    /**
     * Top users by octets within a window.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topUsers(?int $adminId, mixed $from = null, mixed $to = null, int $limit = 20): array
    {
        $from = $this->date($from) ?? now()->startOfDay();
        $to = $this->date($to) ?? now();

        return $this->baseQuery($adminId)
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('acctstarttime', [$from, $to])
                    ->orWhere(function ($q) use ($from, $to) {
                        $q->where('acctstarttime', '<=', $to)->whereNull('acctstoptime');
                    });
            })
            ->selectRaw('username, MAX(framedipaddress) AS ip, SUM(acctinputoctets) AS in_octets, SUM(acctoutputoctets) AS out_octets, COUNT(*) AS sessions')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->groupBy('username')
            ->orderByRaw('SUM(acctinputoctets + acctoutputoctets) DESC')
            ->limit(max(1, min(100, $limit)))
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    /**
     * @return array<string, int> nasipaddress => router id
     */
    public function routerIps(?int $adminId = null): array
    {
        $key = $adminId ?? 0;

        if (isset($this->routerIpCache[$key])) {
            return $this->routerIpCache[$key];
        }

        $map = DB::table('routers')
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->whereNotNull('ip_address')
            ->pluck('id', 'ip_address')
            ->mapWithKeys(fn ($id, $ip) => [(string) $ip => (int) $id])
            ->all();

        return $this->routerIpCache[$key] = $map;
    }

    private function baseQuery(?int $adminId): Builder
    {
        $query = RadAcct::query();
        $ips = array_keys($this->routerIps($adminId));

        // An admin with no routers must see nothing rather than every tenant's
        // accounting data, so an empty NAS list returns an impossible match.
        if ($adminId !== null || $ips !== []) {
            $query->whereIn('nasipaddress', $ips ?: ['0.0.0.0']);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function format(RadAcct $row): array
    {
        return [
            'radacctid' => $row->radacctid,
            'username' => $row->username,
            'session_id' => $row->acctsessionid ?: $row->acctuniqueid,
            'nas_ip' => $row->nasipaddress,
            'ip' => $row->framedipaddress,
            'mac' => $row->callingstationid,
            'started_at' => optional($row->acctstarttime)->toIso8601String(),
            'updated_at' => optional($row->acctupdatetime)->toIso8601String(),
            'stopped_at' => optional($row->acctstoptime)->toIso8601String(),
            'session_seconds' => (int) $row->acctsessiontime,
            'in_octets' => (int) $row->acctinputoctets,
            'out_octets' => (int) $row->acctoutputoctets,
            'terminate_cause' => $row->acctterminatecause,
            'status' => $row->acctstoptime === null ? 'active' : 'closed',
        ];
    }

    private function date(mixed $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
