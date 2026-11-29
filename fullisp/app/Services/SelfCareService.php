<?php

namespace App\Services;

use App\Models\Package;
use App\Models\PppoeActive;
use App\Models\PppoeSelfCareRequest;
use App\Models\PppoeSupportTicket;
use App\Models\PppoeUser;
use App\Models\PppProfile;
use App\Models\Router;
use App\Models\Setting;
use App\Models\UsageSnapshot;
use App\Support\SelfCareSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Builds the full data payload the PPPoE self-care app renders. Every value
 * is filtered through the ISP's per-content toggles
 * (App\Support\SelfCareSettings), so hidden content is never even sent to
 * the client.
 */
class SelfCareService
{
    private PppoeBillingService $billing;

    public function __construct(PppoeBillingService $billing)
    {
        $this->billing = $billing;
    }

    public function state(PppoeUser $user): array
    {
        $flags = SelfCareSettings::flags();

        $user->loadMissing(['router', 'invoices']);

        // pppoe_users.profile is a string column that shadows the profile()
        // relation, so the related PppProfile must be fetched explicitly.
        $profile = $user->profile_id ? $user->profile()->first() : null;
        $billing = $this->billing->recalc($user);

        $expireDate = $billing['nextExpireDate'];
        $daysLeft = $expireDate ? (int) Carbon::today()->diffInDays(Carbon::parse($expireDate), false) : null;

        $state = [
            'flags' => $flags,
            'brand' => [
                'name' => Setting::get('company_name', Setting::get('site_name', config('app.name'))),
                'tagline' => Setting::get('selfcare_tagline', 'High Speed Fiber'),
                'address' => Setting::get('selfcare_address', Setting::get('address', '')),
                'logo' => Setting::get('logo_url'),
            ],
            'user' => [
                'name' => $user->client_name ?: $user->username,
                'client_id' => (string) ($user->software_client_id ?: $user->id),
                'username' => $user->username,
                'photo' => $user->client_photo,
                'phone' => $user->phone_number,
                'disabled' => (bool) $user->is_disabled,
            ],
            'billing' => [
                'due' => round((float) $billing['totalDue'], 2),
                'credit' => max(0, round((float) $user->invoices->sum('paid_amount') - (float) $user->invoices->sum('amount'), 2)),
                'status' => $billing['status'],
                'payment_status' => $billing['paymentStatus'],
                'blocked' => $billing['isBlocked'],
                'expire_date' => $expireDate,
                'days_left' => $daysLeft,
                'package_name' => $profile?->name ?: $user->profile_alias ?: $user->profile ?: '—',
                'package_price' => round((float) $user->monthly_bill, 2),
                'rate_limit' => $profile?->rate_limit ?? '',
            ],
        ];

        if ($flags['show_password']) {
            $state['password'] = $user->password;
        }

        if ($flags['show_news']) {
            $state['notice'] = [
                'title' => SelfCareSettings::noticeTitle(),
                'body' => SelfCareSettings::noticeBody(),
            ];
        }

        if ($flags['show_recharge'] || $flags['show_pay_now']) {
            $state['gateways'] = $this->gateways();
            $state['support_phone'] = SelfCareSettings::supportPhone();
        } elseif (SelfCareSettings::supportPhone()) {
            $state['support_phone'] = SelfCareSettings::supportPhone();
        }

        if ($flags['show_packages'] || $flags['show_change_package'] || $flags['show_nav_servers']) {
            $state['packages'] = $this->packages($user);
        }

        if ($flags['show_history'] || $flags['show_nav_history']) {
            $state['history'] = $this->history($user);
        }

        if ($flags['show_ticket'] || $flags['show_nav_support']) {
            $state['tickets'] = $this->tickets($user);
        }

        if ($flags['show_router']) {
            $state['router'] = $this->routerInfo($user);
        }

        if ($flags['show_traffic']) {
            $state['traffic'] = $this->traffic($user);
        }

        if ($flags['show_subscription']) {
            $state['requests'] = $this->requests($user);
        }

        return $state;
    }

    /**
     * Gateways the ISP has actually switched on and configured, offered in
     * the app's payment picker.
     *
     * @return array<int, string>
     */
    public function gateways(): array
    {
        $service = app(PaymentService::class);
        $available = [];

        foreach (['bkash', 'nagad', 'rocket', 'dgepay', 'eps', 'paystation', 'demo'] as $gateway) {
            try {
                if ($service->isEnabled($gateway) && $service->isConfigured($gateway)) {
                    $available[] = $gateway;
                }
            } catch (\Throwable) {
                // A broken gateway config must never break the app.
            }
        }

        return $available;
    }

    /**
     * Selectable PPPoE speed profiles on the subscriber's router.
     *
     * @return array<int, array{profile_id: ?int, name: string, rate_limit: string, price: ?float, current: bool}>
     */
    public function packages(PppoeUser $user): array
    {
        $profiles = $user->router_id
            ? PppProfile::where('router_id', $user->router_id)->orderBy('name')->get()
            : collect();

        $prices = Package::where('admin_id', $user->admin_id)
            ->where('status', true)
            ->pluck('price', 'user_profile');

        $currentName = $user->profile_id
            ? $user->profile()->value('name')
            : ($user->profile_alias ?: $user->profile);

        return $profiles->map(fn ($profile) => [
            'profile_id' => $profile->id,
            'name' => $profile->name,
            'rate_limit' => $profile->rate_limit ?? '',
            'price' => isset($prices[$profile->name]) ? round((float) $prices[$profile->name], 2) : null,
            'current' => $currentName === $profile->name,
        ])->values()->all();
    }

    /**
     * Paid bill history (newest first) for the history modal.
     *
     * @return array<int, array{month: string, amount: float, method: string, paid_at: string}>
     */
    public function history(PppoeUser $user): array
    {
        return $this->billing->history($user)
            ->map(fn ($payment) => [
                'month' => $payment->invoice?->monthName() ?? $payment->paid_at?->format('F Y'),
                'amount' => round((float) $payment->amount, 2),
                'method' => ucfirst($payment->method ?: 'cash'),
                'paid_at' => $payment->paid_at?->format('d M Y'),
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, subject: string, status: string, message: string, reply: ?string, replied_at: ?string}>
     */
    public function tickets(PppoeUser $user): array
    {
        return PppoeSupportTicket::where('pppoe_user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($ticket) => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'message' => $ticket->message,
                'reply' => $ticket->admin_reply,
                'replied_at' => $ticket->replied_at?->format('d M Y H:i'),
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, type: string, type_label: string, value: ?string, status: string, status_label: string, decided_at: ?string}>
     */
    public function requests(PppoeUser $user): array
    {
        return PppoeSelfCareRequest::where('pppoe_user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($request) => [
                'id' => $request->id,
                'type' => $request->type,
                'type_label' => $request->typeLabel(),
                'value' => $request->requested_value,
                'status' => $request->status,
                'status_label' => $request->statusLabel(),
                'decided_at' => $request->decided_at?->format('d M Y'),
            ])
            ->all();
    }

    /**
     * Router connectivity facts for the diagnostics card.
     *
     * @return array{gateway: string, client_ip: string, router: string, online: bool, latency_ms: ?int}
     */
    public function routerInfo(PppoeUser $user): array
    {
        $router = $user->router;
        $active = $this->activeSession($user);

        return [
            'gateway' => $router?->gateway ?: $router?->ip_address ?: '—',
            'client_ip' => $active?->address ?: $user->allocated_ip ?: $user->remote_address ?: '—',
            'router' => $router?->name ?? '—',
            'online' => (bool) ($router?->status === 'online'),
            'latency_ms' => null,
        ];
    }

    /**
     * Session traffic: totals from the live PPP session plus a chart built
     * from consecutive usage snapshots.
     *
     * @return array{uptime: string, upload: int, download: int, online: bool, live_up: ?string, live_down: ?string, chart: array<int, array{label: string, up: int, down: int}>}
     */
    public function traffic(PppoeUser $user): array
    {
        $active = $this->activeSession($user);

        $chart = $this->chart($user);

        $liveUp = null;
        $liveDown = null;

        if (count($chart) >= 2) {
            $last = $chart[count($chart) - 1];
            $prev = $chart[count($chart) - 2];
            $gap = max(1, $last['seconds']);

            $liveUp = self::formatBytes((int) ($last['up'] / $gap)).'/s';
            $liveDown = self::formatBytes((int) ($last['down'] / $gap)).'/s';
        }

        return [
            'uptime' => $active?->uptime ?? '—',
            'upload' => (int) ($active?->bytes_in ?? 0),
            'download' => (int) ($active?->bytes_out ?? 0),
            'online' => (bool) $active,
            'live_up' => $liveUp,
            'live_down' => $liveDown,
            'chart' => $chart,
        ];
    }

    /**
     * Best-effort refresh of the router session data used by the app, called
     * from the polling endpoint only (never on the first page paint) and
     * rate-limited so an unreachable router cannot slow the app down.
     */
    public function refreshLive(PppoeUser $user): void
    {
        $router = $user->router;

        if (! $router) {
            return;
        }

        $stale = UsageSnapshot::where('username', $user->username)
            ->where('pppoe', true)
            ->latest('created_at')
            ->value('created_at');

        if ($stale && Carbon::parse($stale)->diffInSeconds(now()) < 90) {
            return;
        }

        try {
            Cache::lock('pppoe:selfcare:sync:'.$router->id, 5)->block(0.1, function () use ($router) {
                app(PppoeService::class)->syncActive($router);
            });
        } catch (\Throwable $e) {
            Log::info('Self-care live refresh skipped: '.$e->getMessage());
        }
    }

    /**
     * Latency probe towards the subscriber's router (TCP connect timing).
     *
     * @return array{ok: bool, ms: ?int, message: string}
     */
    public function ping(PppoeUser $user): array
    {
        $router = $user->router;

        if (! $router || ! $router->ip_address) {
            return ['ok' => false, 'ms' => null, 'message' => 'No router assigned'];
        }

        $port = (int) ($router->api_port ?: 8729);
        $start = microtime(true);
        $socket = @fsockopen($router->ip_address, $port, $errno, $errstr, 1.5);

        if (! $socket) {
            return ['ok' => false, 'ms' => null, 'message' => $errstr ?: 'Unreachable'];
        }

        fclose($socket);

        $ms = (int) round((microtime(true) - $start) * 1000);

        return ['ok' => true, 'ms' => $ms, 'message' => 'OK'];
    }

    private function activeSession(PppoeUser $user): ?PppoeActive
    {
        if (! $user->username) {
            return null;
        }

        $query = PppoeActive::where('username', $user->username);

        if ($user->router_id) {
            $query->where('router_id', $user->router_id);
        }

        return $query->first();
    }

    /**
     * Differentials between consecutive usage snapshots -> per-interval
     * upload / download series for the impulse chart.
     *
     * @return array<int, array{label: string, up: int, down: int, seconds: int}>
     */
    private function chart(PppoeUser $user): array
    {
        $snapshots = UsageSnapshot::where('username', $user->username)
            ->where('pppoe', true)
            ->where('created_at', '>=', now()->subDay())
            ->orderBy('created_at')
            ->get(['created_at', 'bytes_in', 'bytes_out']);

        $points = [];

        for ($i = 1; $i < $snapshots->count(); $i++) {
            $prev = $snapshots[$i - 1];
            $curr = $snapshots[$i];

            $seconds = max(1, $prev->created_at->diffInSeconds($curr->created_at));

            $points[] = [
                'label' => $curr->created_at->format('H:i'),
                'up' => max(0, (int) $curr->bytes_in - (int) $prev->bytes_in),
                'down' => max(0, (int) $curr->bytes_out - (int) $prev->bytes_out),
                'seconds' => $seconds,
            ];
        }

        return array_slice($points, -40);
    }

    public static function formatBytes(int $bytes): string
    {
        $units = ['B', 'Kb', 'Mb', 'Gb', 'Tb'];
        $index = 0;
        $value = (float) $bytes;

        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }

        return round($value, 1).' '.$units[$index];
    }
}
