<?php

namespace App\Services;

use App\Models\Client;
use App\Models\PppoeActive;
use App\Models\Router;
use App\Models\UsageSnapshot;
use Illuminate\Support\Facades\Log;

class PppoeService
{
    private MikroTikService $mikrotikService;

    public function __construct(MikroTikService $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    /**
     * Provision (create/refresh) a PPPoE secret for a client on the router.
     * Kicks any live session first so the client re-authenticates (auto-reconnect).
     */
    public function provision(Client $client, ?string $plainPassword = null): array
    {
        $router = $client->router;

        if (! $router || $router->status !== 'online') {
            return ['success' => false, 'message' => 'Router not available'];
        }

        if (! $this->mikrotikService->connect($router)) {
            return ['success' => false, 'message' => 'Cannot connect to router'];
        }

        $password = $plainPassword ?: $client->password;
        if (! $password) {
            $password = 'net'.substr($client->phone, -4) ?: 'net1234';
        }

        $profile = $this->resolveProfile($client, $router);
        $service = 'pppoe';

        $this->mikrotikService->kickPppActive($client->username);

        $result = $this->mikrotikService->updatePppSecret(
            $client->username,
            $password,
            $profile,
            $service,
            $router->dhcp_pool_start ?: null
        );

        $this->mikrotikService->disconnect($router->ip_address);

        if ($result === false) {
            return ['success' => false, 'message' => 'Failed to provision PPPoE secret on MikroTik'];
        }

        $client->update([
            'mikrotik_bound' => true,
            'is_active' => true,
        ]);

        return [
            'success' => true,
            'message' => 'PPPoE user provisioned successfully',
            'username' => $client->username,
            'password' => $password,
            'profile' => $profile,
        ];
    }

    public function deprovision(Client $client): bool
    {
        $router = $client->router;
        if (! $router || ! $this->mikrotikService->connect($router)) {
            return false;
        }

        $this->mikrotikService->kickPppActive($client->username);
        $ok = $this->mikrotikService->removePppSecret($client->username);

        $this->mikrotikService->disconnect($router->ip_address);

        $client->update(['is_active' => false, 'mikrotik_bound' => false]);

        return $ok;
    }

    /**
     * Sync PPPoE active sessions from every online router into pppoe_actives.
     */
    public function syncActive(?Router $router = null): array
    {
        $routers = $router ? collect([$router]) : Router::where('status', 'online')->get();
        $summary = [];
        $now = now();

        foreach ($routers as $each) {
            if (! $this->mikrotikService->connect($each)) {
                $summary[$each->id] = ['synced' => false, 'message' => 'connection failed'];

                continue;
            }

            $actives = $this->mikrotikService->getPppActive();

            if (! is_array($actives)) {
                $this->mikrotikService->disconnect($each->ip_address);
                $summary[$each->id] = ['synced' => false, 'message' => 'no ppp active data'];

                continue;
            }

            PppoeActive::where('router_id', $each->id)->delete();

            $count = 0;
            $clientIds = Client::pluck('id', 'username');

            foreach ($actives as $session) {
                $username = $session['name'] ?? $session['user'] ?? '';
                if ($username === '') {
                    continue;
                }

                $clientId = $clientIds[$username] ?? null;

                PppoeActive::create([
                    'admin_id' => $each->admin_id,
                    'router_id' => $each->id,
                    'client_id' => $clientId,
                    'username' => $username,
                    'profile' => $session['profile'] ?? null,
                    'service_name' => $session['service-name'] ?? null,
                    'caller_id' => $session['caller-id'] ?? null,
                    'address' => $session['address'] ?? null,
                    'uptime' => $session['uptime'] ?? null,
                    'bytes_in' => (int) ($session['bytes-in'] ?? 0),
                    'bytes_out' => (int) ($session['bytes-out'] ?? 0),
                    'session_id' => $session['.id'] ?? null,
                    'started_at' => $session['session-time-start'] ?? $now,
                    'synced_at' => $now,
                ]);

                if ($clientId) {
                    UsageSnapshot::create([
                        'admin_id' => $each->admin_id,
                        'router_id' => $each->id,
                        'client_id' => $clientId,
                        'username' => $username,
                        'event' => 'update',
                        'bytes_in' => (int) ($session['bytes-in'] ?? 0),
                        'bytes_out' => (int) ($session['bytes-out'] ?? 0),
                        'pppoe' => true,
                    ]);
                }

                $count++;
            }

            $this->mikrotikService->disconnect($each->ip_address);

            $summary[$each->id] = ['synced' => true, 'active' => $count];
        }

        return $summary;
    }

    /**
     * Watchdog: every online, non-expired client with a router should have a
     * PPPoE secret. If the secret is missing or disabled, re-provision it so the
     * user can reconnect automatically.
     */
    public function watchdog(): array
    {
        $reprovisioned = 0;
        $alreadyActive = collect();

        $clients = Client::with('router')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expire_at')->orWhere('expire_at', '>', now());
            })
            ->get();

        $routers = Router::where('status', 'online')->get();

        foreach ($routers as $router) {
            if (! $this->mikrotikService->connect($router)) {
                continue;
            }

            $actives = $this->mikrotikService->getPppActive();
            if (is_array($actives)) {
                foreach ($actives as $session) {
                    if (! empty($session['name'])) {
                        $alreadyActive->push($session['name']);
                    }
                }
            }

            $secrets = $this->mikrotikService->getPppSecrets();
            $secretNames = [];
            if (is_array($secrets)) {
                foreach ($secrets as $secret) {
                    $disabled = ($secret['disabled'] ?? 'false') === 'true';
                    if ($disabled) {
                        continue;
                    }
                    $secretNames[] = $secret['name'] ?? '';
                }
            }
            $secretNames = array_filter($secretNames);

            $this->mikrotikService->disconnect($router->ip_address);

            foreach ($clients as $client) {
                if (! $client->router || $client->router->id !== $router->id) {
                    continue;
                }

                $isLive = $alreadyActive->contains($client->username);
                $hasSecret = in_array($client->username, $secretNames, true);

                if (! $isLive && ! $hasSecret) {
                    $provision = $this->provision($client);
                    if ($provision['success']) {
                        $reprovisioned++;
                    }
                }
            }
        }

        return ['reprovisioned' => $reprovisioned];
    }

    private function resolveProfile(Client $client, Router $router): string
    {
        $profile = $client->speed_profile ?: 'default';

        if (! $this->mikrotikService->connect($router)) {
            return $profile;
        }

        $available = $this->mikrotikService->getPppProfiles();
        if (is_array($available) && ! empty($available)) {
            $names = array_column($available, 'name');
            if (! in_array($profile, $names, true)) {
                Log::warning("PPPoE profile '{$profile}' not found on router {$router->name}. Falling back to ".($names[0] ?? 'default'));
                $profile = $names[0] ?? 'default';
            }
        }

        $this->mikrotikService->disconnect($router->ip_address);

        return $profile;
    }
}
