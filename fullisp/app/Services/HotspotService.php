<?php

namespace App\Services;

use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\Voucher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HotspotService
{
    private MikroTikService $mikrotikService;

    private ClientDisconnectService $disconnect;

    public function __construct(MikroTikService $mikrotikService, ClientDisconnectService $disconnect)
    {
        $this->mikrotikService = $mikrotikService;
        $this->disconnect = $disconnect;
    }

    public function handleLogin(string $username, string $password, ?string $mac = null, ?string $ip = null): array
    {
        $client = Client::where('username', $username)->first();

        if (! $client) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if (! Hash::check($password, $client->password)) {
            return ['success' => false, 'message' => 'Invalid password'];
        }

        if ($client->status !== 'active') {
            return ['success' => false, 'message' => 'Account is '.$client->status];
        }

        if ($client->isExpired()) {
            $client->update(['status' => 'expired', 'is_active' => false]);

            return ['success' => false, 'message' => 'Account has expired'];
        }

        if ($mac) {
            $client->update(['mac_address' => $mac]);
        }

        $router = $client->router;
        if (! $router || $router->status !== 'online') {
            return ['success' => false, 'message' => 'Router not available'];
        }

        $loginResult = $this->processHotspotLogin($client->id, $router->id, $password);

        if (! $loginResult['success']) {
            return $loginResult;
        }

        $client->update([
            'last_login' => now(),
            'is_active' => true,
            'mikrotik_bound' => true,
        ]);

        return [
            'success' => true,
            'message' => 'Login successful',
            'client' => $client,
            'expire_at' => $client->expire_at,
        ];
    }

    public function handleVoucherLogin(string $code): array
    {
        $voucher = Voucher::where('voucher_code', $code)
            ->orWhere('scratch_code', $code)
            ->with(['package', 'sellingPackage.basePackage'])
            ->first();

        if (! $voucher) {
            return ['success' => false, 'message' => 'Invalid voucher code'];
        }

        if ($voucher->status !== 'available') {
            return ['success' => false, 'message' => 'Voucher already used or expired'];
        }

        if ($voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);

            return ['success' => false, 'message' => 'Voucher has expired'];
        }

        $sellingPackage = $voucher->sellingPackage;
        $package = $sellingPackage?->basePackage ?? $voucher->package;

        if (! $package) {
            return ['success' => false, 'message' => 'Package not found'];
        }

        $expireAt = now()->addMinutes($sellingPackage?->duration_value ?? $package->duration_value ?? 1440);
        $server = $sellingPackage?->router?->hotspot_server ?? $voucher->router?->hotspot_server ?? 'hotspot1';

        $client = Client::create([
            'username' => 'guest-'.Str::lower(Str::random(8)),
            'password' => Str::random(12),
            'full_name' => 'Guest User',
            'registered_by' => 'voucher',
            'status' => 'active',
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $package->id,
            'router_id' => $voucher->router_id,
            'hotspot_server' => $server,
            'voucher_id' => $voucher->id,
            'speed_profile' => $package->user_profile,
            'expire_at' => $expireAt,
        ]);

        $voucher->update([
            'status' => 'used',
            'used_by' => $client->id,
            'used_at' => now(),
        ]);

        $package->increment('total_sold');
        $package->increment('total_revenue', $voucher->price);

        if ($sellingPackage) {
            $sellingPackage->increment('total_sold');
            $sellingPackage->increment('total_revenue', $voucher->price);
        }

        if ($voucher->router_id) {
            $router = Router::find($voucher->router_id);
            if ($router && $router->status === 'online') {
                $this->processHotspotLogin($client->id, $router->id);
            }
        }

        return [
            'success' => true,
            'message' => 'Voucher redeemed successfully',
            'client' => $client,
            'package' => $sellingPackage ?? $package,
        ];
    }

    public function handlePhonePinLogin(
        string $phone,
        string $pin,
        ?int $targetRouterId = null,
        ?string $server = null,
        ?string $mac = null,
        ?string $ip = null
    ): array {
        $client = Client::where('phone', $phone)->first();

        if (! $client) {
            return ['success' => false, 'message' => 'No account found for this phone number'];
        }

        if (! $client->verifyPin($pin)) {
            return ['success' => false, 'message' => 'Invalid PIN'];
        }

        if ($client->status !== 'active') {
            return ['success' => false, 'message' => 'Account is '.$client->status];
        }

        if ($client->isExpired()) {
            $client->update(['status' => 'expired', 'is_active' => false]);

            return ['success' => false, 'message' => 'Account has expired'];
        }

        $router = $this->resolveTargetRouter($client, $targetRouterId, $server);

        if (! $router) {
            return ['success' => false, 'message' => 'Router not available'];
        }

        if ($router->status !== 'online') {
            return ['success' => false, 'message' => 'Router is offline'];
        }

        if ($mac) {
            $client->update(['mac_address' => $mac]);
        }

        $this->kickExistingSession($client);

        $loginResult = $this->processHotspotLogin($client->id, $router->id, $pin);

        if (! $loginResult['success']) {
            return $loginResult;
        }

        $client->update([
            'last_login' => now(),
            'is_active' => true,
            'mikrotik_bound' => true,
            'active_router_id' => $router->id,
        ]);

        HotspotActive::updateOrCreate(
            ['client_id' => $client->id],
            [
                'router_id' => $router->id,
                'username' => $client->username,
                'ip_address' => $ip,
                'mac_address' => $mac,
                'session_id' => null,
                'server_name' => $server ?? $router->hotspot_server,
                'started_at' => now(),
            ]
        );

        return [
            'success' => true,
            'message' => 'Connected successfully',
            'client' => $client,
            'username' => $client->username,
            'password' => $pin,
            'expire_at' => $client->expire_at,
            'loginUrl' => $loginResult['loginUrl'] ?? null,
        ];
    }

    public function kickExistingSession(Client $client): void
    {
        $active = HotspotActive::where('client_id', $client->id)->latest('started_at')->first();

        if (! $active) {
            return;
        }

        // Kick on whichever router actually holds the session (the client row
        // may point elsewhere) and drop the local trace, without touching the
        // credentials.
        $this->disconnect->disconnect($client, 'relogin', block: false);
    }

    private function resolveTargetRouter(Client $client, ?int $targetRouterId, ?string $server): ?Router
    {
        if ($targetRouterId) {
            return Router::find($targetRouterId);
        }

        if ($server) {
            $router = Router::where('hotspot_server', $server)
                ->orWhere('name', $server)
                ->first();

            if ($router) {
                return $router;
            }
        }

        return $client->router;
    }

    public function processHotspotLogin(int $clientId, int $routerId, ?string $plainPassword = null): array
    {
        $client = Client::findOrFail($clientId);
        $router = Router::findOrFail($routerId);

        $this->mikrotikService->connect($router);

        if (! $this->mikrotikService->isConnected()) {
            return ['success' => false, 'message' => 'Failed to connect to router'];
        }

        $profile = $client->speed_profile ?? 'default';
        $server = $client->hotspot_server ?? $router->hotspot_server ?? '';

        $existingProfiles = $this->mikrotikService->getHotspotProfiles();
        if (is_array($existingProfiles)) {
            $profileNames = array_column($existingProfiles, 'name');
            if (! in_array($profile, $profileNames)) {
                Log::warning("MikroTik profile '{$profile}' not found on router {$router->name}. Available: ".implode(', ', $profileNames).'. Falling back to default.');
                $profile = in_array('default', $profileNames) ? 'default' : ($profileNames[0] ?? 'default');
            }
        }

        $existingServers = $this->mikrotikService->getHotspotServers();
        $hotspotProfile = null;
        if (is_array($existingServers) && ! empty($existingServers)) {
            $serverNames = array_column($existingServers, 'name');
            if ($server !== '' && ! in_array($server, $serverNames)) {
                Log::warning("MikroTik server '{$server}' not found on router {$router->name}. Available: ".implode(', ', $serverNames));
                $server = $serverNames[0] ?? '';
            }
            foreach ($existingServers as $existingServer) {
                if (($existingServer['name'] ?? '') === $server) {
                    $hotspotProfile = $existingServer['profile'] ?? null;
                    break;
                }
            }
        } else {
            $server = '';
        }

        if ($hotspotProfile && ! $this->mikrotikService->ensureHttpPapEnabled($hotspotProfile)) {
            Log::warning("Could not enable HTTP PAP on MikroTik hotspot profile '{$hotspotProfile}'. Auto-login may require manual RouterOS configuration.");
        }

        $mikrotikPassword = $plainPassword ?: $client->password;

        $this->mikrotikService->removeHotspotUser($client->username);

        $result = $this->mikrotikService->addHotspotUser(
            $client->username,
            $mikrotikPassword,
            $profile,
            $server
        );

        $this->mikrotikService->disconnect($router->ip_address);

        if ($result === false) {
            return ['success' => false, 'message' => 'Failed to add user to MikroTik'];
        }

        $client->update([
            'router_id' => $routerId,
            'mikrotik_bound' => true,
            'is_active' => true,
        ]);

        $router->increment('total_registered_users');

        return [
            'success' => true,
            'message' => 'User added to MikroTik successfully',
            'loginUrl' => $router->login_url ?: "http://{$router->ip_address}/login",
        ];
    }

    public function checkExpiredUsers(): int
    {
        $expiredClients = Client::where('status', 'active')
            ->where(function ($q) {
                $q->where('expire_at', '<', now())
                    // A client left without its own expiry still lapses when the
                    // only active service it holds has run out, and no other
                    // subscription is still running.
                    ->orWhere(function ($q) {
                        $q->whereNull('expire_at')
                            ->whereHas('subscriptions', fn ($sub) => $sub
                                ->where('is_active', true)
                                ->where('status', Subscription::STATUS_ACTIVE)
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<', now()))
                            ->whereDoesntHave('subscriptions', fn ($sub) => $sub
                                ->where('is_active', true)
                                ->where('status', Subscription::STATUS_ACTIVE)
                                ->where(fn ($running) => $running
                                    ->whereNull('expires_at')
                                    ->orWhere('expires_at', '>=', now())));
                    });
            })
            ->get();

        $count = 0;

        foreach ($expiredClients as $client) {
            $client->update([
                'status' => 'expired',
                'is_active' => false,
            ]);

            // Cut the account off now, not at the next login: block it at
            // RADIUS and drop any live session/cookie on the router holding it.
            $this->disconnect->disconnect($client, 'expired');

            $count++;
        }

        return $count;
    }

    public function syncRouters(): array
    {
        $results = [];
        $routers = Router::where('status', 'online')->get();

        foreach ($routers as $router) {
            $results[$router->id] = $this->syncRouter($router);
        }

        return $results;
    }

    public function syncRouter(Router $router): array
    {
        $this->mikrotikService->connect($router);

        if (! $this->mikrotikService->isConnected()) {
            $router->update(['status' => 'offline']);

            return ['synced' => false, 'message' => 'Cannot connect to router'];
        }

        $activeSessions = $this->mikrotikService->getHotspotActive();

        HotspotActive::where('router_id', $router->id)->delete();

        $activeCount = 0;

        if (is_array($activeSessions)) {
            foreach ($activeSessions as $session) {
                $username = $session['user'] ?? $session['name'] ?? '';
                $client = Client::where('username', $username)->first();

                HotspotActive::create([
                    'client_id' => $client?->id,
                    'router_id' => $router->id,
                    'username' => $username,
                    'ip_address' => $session['address'] ?? null,
                    'mac_address' => $session['mac-address'] ?? null,
                    'uptime' => $session['uptime'] ?? null,
                    'bytes_in' => (int) ($session['bytes-in'] ?? 0),
                    'bytes_out' => (int) ($session['bytes-out'] ?? 0),
                    'session_id' => $session['.id'] ?? null,
                    'server_name' => $session['server'] ?? null,
                    'started_at' => $session['session-time-start'] ?? now(),
                ]);

                $activeCount++;
            }
        }

        $systemInfo = $this->mikrotikService->getSystemResource();
        $identity = $this->mikrotikService->getSystemIdentity();

        $router->update([
            'total_active_users' => $activeCount,
            'system_info' => $systemInfo ?: $router->system_info,
            'last_sync' => now(),
        ]);

        if ($identity && isset($identity['name'])) {
            $router->update(['name' => $identity['name']]);
        }

        $this->mikrotikService->disconnect($router->ip_address);

        return [
            'synced' => true,
            'active_users' => $activeCount,
            'system_info' => $systemInfo,
        ];
    }

    /**
     * Remove the subscriber's Hotspot login from the router.
     *
     * Kicks the live session, clears cached host/active/cookie entries and
     * finally removes the login itself. Safe to call when the login is
     * already gone, so it can be used to compensate a failed provisioning.
     */
    public function deprovision(Client $client): bool
    {
        $router = $client->router;
        if (! $router || ! $this->mikrotikService->connect($router)) {
            return false;
        }

        $username = $client->username;

        $this->mikrotikService->kickUser($username);

        if ($client->mac_address) {
            $this->mikrotikService->removeHotspotHostByMac($client->mac_address);
            $this->mikrotikService->removeHotspotActiveByMac($client->mac_address);
            $this->mikrotikService->removeHotspotCookieByMac($client->mac_address);
        }

        $this->mikrotikService->clearHotspotUserState($username);

        $ok = $this->mikrotikService->removeHotspotUser($username);

        $this->mikrotikService->disconnect($router->ip_address);

        $client->update(['mikrotik_bound' => false, 'active_session_id' => null]);

        return (bool) $ok;
    }
}
