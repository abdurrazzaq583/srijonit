<?php

namespace App\Services;

use App\Models\AiAlert;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\PppoeActive;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\UsageSnapshot;
use Illuminate\Support\Facades\DB;

class AiIntelligenceService
{
    private MikroTikService $mikrotikService;

    private PppoeService $pppoeService;

    public function __construct(MikroTikService $mikrotikService, PppoeService $pppoeService)
    {
        $this->mikrotikService = $mikrotikService;
        $this->pppoeService = $pppoeService;
    }

    /**
     * Run the full AI pass: sync, anomaly detection, churn scoring, router health.
     */
    public function run(): array
    {
        $networks = $this->pppoeService->syncActive();
        $anomalies = $this->detectAnomalies();
        $churn = $this->computeChurn();
        $health = $this->healthCheck();

        return [
            'networks_synced' => $networks,
            'anomalies' => $anomalies,
            'churn_alerts' => $churn,
            'health_alerts' => $health,
        ];
    }

    // ============================================================
    // 1. Anomaly / fraud detection
    // ============================================================

    public function detectAnomalies(): array
    {
        $alerts = [];

        $pppoeLimit = $this->threshold('pppoe_device_limit');

        // Multi-device PPPoE login (same client, multiple caller-id / addresses)
        $groups = PppoeActive::select('client_id', 'username')
            ->whereNotNull('client_id')
            ->whereDate('synced_at', today())
            ->selectRaw('COUNT(DISTINCT caller_id) as caller_count, COUNT(DISTINCT address) as addr_count')
            ->groupBy('client_id', 'username')
            ->havingRaw('COUNT(DISTINCT caller_id) > ? OR COUNT(DISTINCT address) > ?', [$pppoeLimit, $pppoeLimit])
            ->get();

        foreach ($groups as $group) {
            $client = Client::find($group->client_id);
            $ref = 'multi-device-'.$group->client_id;
            $this->alert(
                type: 'anomaly',
                severity: 'warning',
                clientId: $group->client_id,
                adminId: $client?->admin_id,
                routerId: $client?->router_id,
                reference: $ref,
                scope: 'pppoe',
                title: 'Multiple PPPoE devices detected',
                message: "{$group->username} is connected from {$group->caller_count} caller(s) and {$group->addr_count} IP(s) at once.",
                meta: ['caller_count' => $group->caller_count, 'addr_count' => $group->addr_count]
            );
            $alerts[] = $group->username;
        }

        $hotspotLimit = $this->threshold('hotspot_device_limit');

        // Multi-device hotspot login (mac-address spread)
        $hotspotGroups = HotspotActive::select('client_id')
            ->whereNotNull('client_id')
            ->selectRaw('COUNT(DISTINCT mac_address) as mac_count')
            ->groupBy('client_id')
            ->havingRaw('COUNT(DISTINCT mac_address) > ?', [$hotspotLimit])
            ->get();

        foreach ($hotspotGroups as $group) {
            $client = Client::find($group->client_id);
            $ref = 'multi-device-hotspot-'.$group->client_id;
            $this->alert(
                type: 'anomaly',
                severity: 'warning',
                clientId: $group->client_id,
                adminId: $client?->admin_id,
                routerId: $client?->router_id,
                reference: $ref,
                scope: 'hotspot',
                title: 'Multiple hotspot devices detected',
                message: "{$client?->username} is active from {$group->mac_count} different MAC addresses.",
                meta: ['mac_count' => $group->mac_count]
            );
            $alerts[] = $group->client_id;
        }

        // Extreme traffic burst (last snapshot delta vs a soft threshold)
        foreach ($this->usageRates() as $rate) {
            $alertThreshold = $this->threshold('bandwidth_burst_mbps');
            if ($rate['rate_mbps'] > $alertThreshold) {
                $client = Client::find($rate['client_id']);
                $ref = 'traffic-burst-'.$rate['client_id'];
                $this->alert(
                    type: 'traffic',
                    severity: 'info',
                    clientId: $rate['client_id'],
                    adminId: $client?->admin_id,
                    routerId: $client?->router_id,
                    reference: $ref,
                    scope: 'shared',
                    title: 'High bandwidth burst',
                    message: "{$rate['username']} spiked to ".number_format($rate['rate_mbps'], 1).' Mbps (> '.$alertThreshold.' Mbps).',
                    meta: ['rate_mbps' => round($rate['rate_mbps'], 1)]
                );
                $alerts[] = $rate['username'];
            }
        }

        return array_unique($alerts);
    }

    // ============================================================
    // 2. Churn prediction
    // ============================================================

    public function computeChurn(): array
    {
        $atRisk = [];
        $clients = Client::with(['sellingPackage', 'subscriptions'])
            ->where('status', 'active')
            ->whereNotNull('expire_at')
            ->where('expire_at', '>', now())
            ->get();

        foreach ($clients as $client) {
            $daysLeft = max(0, (int) now()->diffInDays($client->expire_at));

            $lastLoginDays = $client->last_login
                ? (int) $client->last_login->diffInDays(now())
                : 999;

            $recentSessions = PppoeActive::where('client_id', $client->id)->count()
                + HotspotActive::where('client_id', $client->id)->count();

            $recentUsage = UsageSnapshot::where('client_id', $client->id)
                ->where('created_at', '>=', now()->subDays(7))
                ->exists();

            $score = 0;
            if ($daysLeft <= 3) {
                $score += 45;
            } elseif ($daysLeft <= 7) {
                $score += 30;
            }
            if ($lastLoginDays >= 14) {
                $score += 30;
            } elseif ($lastLoginDays >= 7) {
                $score += 15;
            }
            if (! $recentSessions && ! $recentUsage) {
                $score += 25;
            }
            if (! $client->sellingPackage) {
                $score += 10;
            }

            if ($score >= $this->threshold('churn_score_threshold')) {
                $ref = 'churn-'.$client->id;
                $scope = $this->resolveScope($client);
                $this->alert(
                    type: 'churn',
                    severity: $score >= 75 ? 'critical' : 'warning',
                    clientId: $client->id,
                    adminId: $client->admin_id,
                    routerId: $client->router_id,
                    reference: $ref,
                    scope: $scope,
                    title: 'High churn risk ('.$score.'%)',
                    message: "{$client->username} expires in {$daysLeft} day(s), last login {$lastLoginDays} day(s) ago.",
                    meta: ['score' => $score, 'days_left' => $daysLeft, 'last_login_days' => $lastLoginDays, 'service' => $scope]
                );
                $atRisk[] = ['username' => $client->username, 'score' => $score, 'scope' => $scope];
            }
        }

        return $atRisk;
    }

    // ============================================================
    // 3. Bandwidth usage rate (for prediction / recommendations)
    // ============================================================

    public function usageRates(): array
    {
        $cutoff = now()->subMinutes($this->threshold('window_minutes'));

        $rows = DB::table('usage_snapshots as a')
            ->join('usage_snapshots as b', function ($join) {
                $join->on('a.client_id', '=', 'b.client_id')
                    ->on('a.id', '<', 'b.id');
            })
            ->where('a.created_at', '>=', $cutoff)
            // A column comparison has to be raw: passing 'a.created_at' as the
            // value would bind it as a literal string and match nothing.
            ->whereRaw('b.created_at >= a.created_at')
            ->whereNotNull('a.client_id')
            ->whereNotNull('b.client_id')
            ->select('a.username')
            ->selectRaw('a.client_id')
            ->selectRaw('MIN(a.id) as first_id')
            ->selectRaw('MAX(b.id) as last_id')
            ->groupBy('a.client_id', 'a.username')
            ->get();

        $rates = [];

        foreach ($rows as $row) {
            $first = UsageSnapshot::find($row->first_id);
            $last = UsageSnapshot::find($row->last_id);

            if (! $first || ! $last) {
                continue;
            }

            // Absolute difference: Carbon 3 returns a signed value here, and
            // asking last-minus-first the wrong way round would clamp every
            // window to one second and inflate the Mbps by the window length.
            $elapsed = max(1, (int) abs($first->created_at->diffInSeconds($last->created_at)));
            $delta = ($last->bytes_in + $last->bytes_out) - ($first->bytes_in + $first->bytes_out);

            $rates[] = [
                'client_id' => $row->client_id,
                'username' => $first->username,
                'bytes' => max(0, $delta),
                'rate_mbps' => $delta > 0 ? round(($delta * 8) / $elapsed / 1_000_000, 2) : 0,
                'window_seconds' => $elapsed,
            ];
        }

        return collect($rates)->sortByDesc('rate_mbps')->values()->all();
    }

    /**
     * Recommend a package tier based on measured usage (simple rule engine).
     */
    public function recommendPackage(Client $client): array
    {
        $rates = collect($this->usageRates())->firstWhere('client_id', $client->id);

        $currentMax = (int) ($client->speed_profile ?: 10);
        $observed = (int) round($rates['rate_mbps'] ?? 0);

        if ($rates && $observed > 0 && $observed >= $currentMax * 0.8) {
            return [
                'action' => 'upgrade',
                'recommended_mbps' => max($currentMax * 2, 20),
                'message' => "User {$client->username} is hitting ~{$observed} Mbps (".
                    round(($observed / max(1, $currentMax)) * 100)."% of their {$currentMax} Mbps profile). Offer an upgrade.",
                'confidence' => min(95, 50 + ($observed / max(1, $currentMax)) * 20),
            ];
        }

        if ($rates && $observed > 0 && $observed < $currentMax * 0.15) {
            return [
                'action' => 'downgrade',
                'recommended_mbps' => max(5, (int) round($currentMax / 2)),
                'message' => "User {$client->username} only uses ~{$observed} Mbps avg. A cheaper tier saves them money.",
                'confidence' => min(95, 40 + (1 - $observed / max(1, $currentMax)) * 15),
            ];
        }

        return [
            'action' => 'keep',
            'recommended_mbps' => $currentMax,
            'message' => "User {$client->username} usage is within their {$currentMax} Mbps profile.",
            'confidence' => 60,
        ];
    }

    // ============================================================
    // 4. Router health check
    // ============================================================

    public function healthCheck(): array
    {
        $issues = [];
        $routers = Router::all();

        $staleMinutes = $this->threshold('router_stale_minutes');
        $cpuThreshold = $this->threshold('router_cpu_threshold');

        foreach ($routers as $router) {
            if ($router->status !== 'online') {
                $ref = 'health-offline-'.$router->id;
                $this->alert(
                    type: 'health',
                    severity: 'critical',
                    routerId: $router->id,
                    adminId: $router->admin_id,
                    reference: $ref,
                    scope: 'shared',
                    title: 'Router offline',
                    message: "Router {$router->name} ({$router->ip_address}) is offline",
                    meta: ['last_sync' => $router->last_sync?->toDateTimeString()]
                );
                $issues[] = $router->name.' offline';

                continue;
            }

            if ($router->last_sync && $router->last_sync->diffInMinutes(now()) > $staleMinutes) {
                $ref = 'health-stale-'.$router->id;
                $this->alert(
                    type: 'health',
                    severity: 'warning',
                    routerId: $router->id,
                    adminId: $router->admin_id,
                    reference: $ref,
                    scope: 'shared',
                    title: 'Stale router sync',
                    message: "Router {$router->name} last synced ".$router->last_sync->diffForHumans().'.',
                    meta: ['last_sync_minutes' => $router->last_sync->diffInMinutes(now())]
                );
                $issues[] = $router->name.' not synced recently';
            }

            $cpu = (int) ($router->system_info['cpu-load'] ?? 0);
            if ($cpu >= $cpuThreshold) {
                $ref = 'health-cpu-'.$router->id;
                $this->alert(
                    type: 'health',
                    severity: 'warning',
                    routerId: $router->id,
                    adminId: $router->admin_id,
                    reference: $ref,
                    scope: 'shared',
                    title: 'High router CPU',
                    message: "Router {$router->name} CPU is at {$cpu}%. Consider maintenance or reboot.",
                    meta: ['cpu' => $cpu]
                );
                $issues[] = $router->name.' high CPU';
            }
        }

        return $issues;
    }

    // ============================================================
    // 5. AI diagnostics (chatbot-style answer)
    // ============================================================

    public function diagnostics(string $phoneOrUsername): array
    {
        $client = Client::with('router', 'sellingPackage')
            ->where(function ($q) use ($phoneOrUsername) {
                $q->where('phone', $phoneOrUsername)
                    ->orWhere('username', $phoneOrUsername);
            })
            ->first();

        if (! $client) {
            return [
                'found' => false,
                'reply' => "No account found for '{$phoneOrUsername}'. Buy a new package from the WiFi portal.",
            ];
        }

        $answer = [];
        $answer[] = 'User: '.$client->username.' ('.$client->full_name.')';

        if ($client->expire_at) {
            $answer[] = 'Status: '.$client->status.', expires '.$client->expire_at->format('d M Y, h:i A').' ('.max(0, (int) now()->diffInDays($client->expire_at)).' day(s) left)';
        } else {
            $answer[] = 'Status: '.$client->status;
        }

        $answer[] = 'Package: '.($client->sellingPackage?->name ?: $client->speed_profile ?: 'default');

        // Live PPPoE session?
        $ppp = PppoeActive::where('client_id', $client->id)->latest('synced_at')->first();
        if ($ppp) {
            $answer[] = 'PPPoE: online @ '.$ppp->address.' ('.($ppp->caller_id ?: 'unknown').')';
            $answer[] = 'Uptime: '.($ppp->uptime ?: 'n/a');
            $answer[] = 'Traffic: '.number_format(($ppp->bytes_in + $ppp->bytes_out) / 1_024 / 1_024, 1).' MB';
        } else {
            $answer[] = 'PPPoE: offline (no active session)';
        }

        // Recommendation
        $rec = $this->recommendPackage($client);
        $answer[] = 'AI suggestion: '.$rec['message'];

        return [
            'found' => true,
            'client_id' => $client->id,
            'reply' => implode("\n", $answer),
        ];
    }

    // ============================================================

    /**
     * Detection threshold, overridable from the admin AI settings screen.
     *
     * Every limit the engine applies used to be a literal buried in the middle
     * of a method, which meant an operator who wanted a different multi-device
     * limit had to edit code. Each one is now stored in the settings table as
     * 'ai_<key>' and falls back to config('ai.thresholds.<key>'), which reads the
     * environment for a fresh install.
     */
    public function threshold(string $key): int
    {
        $default = (int) config('ai.thresholds.'.$key, 0);

        if ($default < 1) {
            $default = 1;
        }

        return max(1, (int) Setting::get('ai_'.$key, $default));
    }

    /**
     * Every tunable limit, with its current effective value, for display.
     *
     * @return array<string, array{label:string,default:int,value:int,hint:string}>
     */
    public function availableThresholds(): array
    {
        return collect(config('ai.thresholds', []))
            ->map(fn ($default, $key) => [
                'label' => $this->thresholdLabels()[$key] ?? $key,
                'default' => (int) $default,
                'value' => $this->threshold($key),
                'hint' => $this->thresholdHints()[$key] ?? '',
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function thresholdLabels(): array
    {
        return [
            'hotspot_device_limit' => 'Hotspot devices per account',
            'pppoe_device_limit' => 'PPPoE lines per account',
            'churn_score_threshold' => 'Churn score to report at risk',
            'router_cpu_threshold' => 'Router CPU alert at (%)',
            'router_stale_minutes' => 'Router considered stale after (minutes)',
            'dedupe_minutes' => 'Repeat alert suppressed within (minutes)',
            'bandwidth_burst_mbps' => 'Bandwidth burst above (Mbps)',
            'window_minutes' => 'Traffic measurement window (minutes)',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function thresholdHints(): array
    {
        return [
            'hotspot_device_limit' => 'Raise it if customers legitimately share a login across several phones and tablets.',
            'pppoe_device_limit' => 'A home may have several lines, so this is normally left at 1.',
            'churn_score_threshold' => 'Lower it to see more at-risk subscribers, raise it to reduce noise.',
            'router_cpu_threshold' => 'RouterOS reports cpu-load as a percentage. Sustained 90% or more needs attention.',
            'router_stale_minutes' => 'How long an online router may go without a sync before it is flagged.',
            'dedupe_minutes' => 'Raise it when scheduled runs repeat the same alert more often than you read it.',
            'bandwidth_burst_mbps' => 'Short peaks are normal; sustained transfer above this is worth noting.',
            'window_minutes' => 'Shorter windows react faster but are noisier.',
        ];
    }

    /**
     * Which side of the platform a subscriber belongs to.
     *
     * Alerts used to be filed as 'hotspot' no matter what the customer was on,
     * so a PPPoE subscriber's churn warning showed up on the hotspot screen and
     * a hotspot subscriber's showed up on the PPPoE one. A subscriber running
     * both services at once is genuinely a shared concern.
     */
    private function resolveScope(Client $client): string
    {
        $types = $client->relationLoaded('subscriptions')
            ? $client->getRelation('subscriptions')
            : $client->subscriptions()->get();

        $serviceTypes = collect($types)
            ->map(fn ($subscription) => $subscription->service_type)
            ->filter()
            ->unique()
            ->values();

        if ($serviceTypes->count() === 1) {
            return in_array($serviceTypes->first(), [Subscription::SERVICE_HOTSPOT, Subscription::SERVICE_PPPOE], true)
                ? $serviceTypes->first()
                : 'shared';
        }

        return 'shared';
    }

    private function alert(
        string $type,
        string $severity,
        ?int $clientId = null,
        ?int $adminId = null,
        ?int $routerId = null,
        ?string $reference = null,
        ?string $scope = null,
        ?string $title = null,
        ?string $message = null,
        array $meta = []
    ): void {
        $reference = $reference ?: ('gen-'.md5($title.'-'.$clientId));

        $recent = AiAlert::where('type', $type)
            ->where('reference', $reference)
            ->where('status', 'open')
            ->where('created_at', '>', now()->subMinutes($this->threshold('dedupe_minutes')))
            ->exists();

        if ($recent) {
            return;
        }

        AiAlert::create([
            'type' => $type,
            'scope' => $scope,
            'severity' => $severity,
            'client_id' => $clientId,
            'admin_id' => $adminId,
            'router_id' => $routerId,
            'reference' => $reference,
            'title' => $title ?: $type,
            'message' => $message,
            'meta' => $meta ?: null,
            'status' => 'open',
        ]);
    }
}
