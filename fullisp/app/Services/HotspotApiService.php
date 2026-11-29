<?php

namespace App\Services;

use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\Voucher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Answers the "may this hotspot client in?" question for a router.
 *
 * The router's login page posts a username and password here; billing checks
 * them against the same records the admin panel uses and returns Accept or
 * Reject. Because MikroTik still authenticates the client itself after the
 * answer, an Accept also makes the credential usable where the router looks for
 * it: `radcheck` on a RADIUS router, or the local hotspot user list through the
 * API. That write happens before the reply, so the browser handoff cannot race
 * it.
 */
class HotspotApiService
{
    public function __construct(
        private HotspotService $hotspot,
        private RadiusSyncService $radius,
    ) {}

    /**
     * @param  array<string,mixed>  $input
     * @return array{accept:bool,message:string,username:?string,password:?string,client:?Client,router:?Router,reply:array<string,string>}
     */
    public function authenticate(array $input): array
    {
        $username = trim((string) ($input['username'] ?? $input['user'] ?? ''));
        $password = (string) ($input['password'] ?? $input['pass'] ?? '');
        $mac = $this->normalizeMac((string) ($input['mac'] ?? $input['mac-address'] ?? ''));
        $ip = trim((string) ($input['ip'] ?? $input['address'] ?? ''));
        $router = $this->resolveRouter($input);

        if ($username === '') {
            return $this->reject('Username is required');
        }

        // A voucher is typed into the username box with no password (or the
        // code repeated), which is how the hotspot voucher form is used.
        if ($password === '' || strcasecmp($password, $username) === 0) {
            $voucher = $this->findVoucher($username);

            if ($voucher) {
                return $this->acceptVoucher($voucher, $router, $mac, $ip, $input);
            }
        }

        $pinLogin = false;
        $client = $this->findClient($username);

        // Phone + PIN is the other credential the captive portal accepts; the
        // "username" is then the phone number and the hotspot login is the
        // client's own username with the PIN as its password.
        if (! $client && $this->looksLikePhone($username)) {
            $client = Client::query()->where('phone', $username)->first();
            $pinLogin = $client !== null;
        }

        // A device-only login carries the MAC and no usable username.
        if (! $client && $mac) {
            $client = Client::query()->where('mac_address', $mac)->first();
        }

        if (! $client) {
            return $this->reject('Invalid username or password');
        }

        if ($pinLogin) {
            if (! $client->verifyPin($password)) {
                return $this->reject('Invalid PIN');
            }
        } elseif (! $this->passwordMatches($client, $password)) {
            return $this->reject('Invalid username or password');
        }

        if ($client->status !== 'active') {
            return $this->reject('Account is '.$client->status);
        }

        if ($client->isExpired()) {
            $client->update(['status' => 'expired', 'is_active' => false]);

            return $this->reject('Account has expired');
        }

        $router = $router ?: $client->router;

        if ($router) {
            $this->ensureRouterAccess($client, $router, $password);
        }

        // Keep the MAC as it was BEFORE this login rewrites it, so an app can
        // report "bind MAC changed" instead of comparing against its own write.
        $savedMac = (string) ($client->mac_address ?? '');

        $client->update([
            'last_login' => now(),
            'is_active' => true,
            'mikrotik_bound' => $router !== null,
            'mac_address' => $mac ?: $client->mac_address,
            'router_id' => $router?->id ?? $client->router_id,
        ]);

        $this->recordSession($client, $router, $ip, $mac, $input);

        return [
            'accept' => true,
            'message' => 'OK',
            'username' => $client->username,
            'password' => $password,
            'client' => $client,
            'router' => $router,
            'saved_mac' => $savedMac,
            'reply' => $this->replyAttributes($client),
        ];
    }

    /**
     * A heartbeat for a client the router already authenticated. It only
     * reports state; it never grants anything, so it is safe to poll.
     *
     * @return array{found:bool,username:?string,status:?string,expire_at:?string,is_expired:bool}
     */
    public function status(string $username): array
    {
        $client = $this->findClient(trim($username));

        if (! $client) {
            return [
                'found' => false,
                'username' => null,
                'status' => null,
                'expire_at' => null,
                'is_expired' => false,
            ];
        }

        return [
            'found' => true,
            'username' => $client->username,
            'status' => $client->status,
            'expire_at' => $client->expire_at?->toDateTimeString(),
            'is_expired' => $client->isExpired(),
        ];
    }

    private function findClient(string $username): ?Client
    {
        $client = Client::query()->where('username', $username)->first();

        if ($client) {
            return $client;
        }

        // Subscriptions can carry their own username, which differs from the
        // client row for migrated accounts.
        return Subscription::query()
            ->where('username', $username)
            ->with('client')
            ->first()
            ?->client;
    }

    private function findVoucher(string $code): ?Voucher
    {
        return Voucher::query()
            ->where('voucher_code', $code)
            ->orWhere('scratch_code', $code)
            ->with(['package', 'sellingPackage.basePackage', 'sellingPackage.router', 'router'])
            ->first();
    }

    /**
     * Redeem a voucher and return the guest credentials the router must use.
     * The hotspot username cannot be the code itself, so a fresh guest account
     * is created with a known plaintext password and pushed to the router.
     */
    private function acceptVoucher(
        Voucher $voucher,
        ?Router $router,
        ?string $mac,
        ?string $ip,
        array $input
    ): array {
        if ($voucher->status !== 'available') {
            return $this->reject('Voucher already used or expired');
        }

        if ($voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);

            return $this->reject('Voucher has expired');
        }

        $sellingPackage = $voucher->sellingPackage;
        $package = $sellingPackage?->basePackage ?? $voucher->package;

        if (! $package) {
            return $this->reject('Package not found');
        }

        $password = Str::random(10);
        $expireAt = now()->addMinutes(
            (int) ($sellingPackage?->duration_value ?: $package->duration_value ?: 1440)
        );
        $server = $sellingPackage?->router?->hotspot_server
            ?? $voucher->router?->hotspot_server
            ?? 'hotspot1';

        $client = Client::create([
            'admin_id' => $voucher->admin_id,
            'reseller_id' => $voucher->reseller_id,
            'username' => 'guest-'.Str::lower(Str::random(8)),
            'password' => $password,
            'full_name' => 'Guest User',
            'registered_by' => 'voucher',
            'status' => 'active',
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $package->id,
            'router_id' => $router?->id ?? $voucher->router_id,
            'hotspot_server' => $server,
            'voucher_id' => $voucher->id,
            'speed_profile' => $package->user_profile,
            'expire_at' => $expireAt,
            'is_active' => true,
            'mac_address' => $mac,
            'last_login' => now(),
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

        if ($router) {
            $this->ensureRouterAccess($client, $router, $password);
        }

        $this->recordSession($client, $router, $ip, $mac, $input);

        return [
            'accept' => true,
            'message' => 'Voucher redeemed',
            'username' => $client->username,
            'password' => $password,
            'client' => $client,
            'router' => $router,
            'saved_mac' => (string) ($mac ?? ''),
            'reply' => $this->replyAttributes($client),
        ];
    }

    /**
     * Make the accepted credential usable where the router will look for it.
     *
     * A RADIUS router never reads its local user list, so the grant has to be
     * written to `radcheck`; a plain API router reads its local list, so the
     * user is pushed over the API. Doing the wrong one leaves the client with a
     * valid "Accept" and a login that still fails.
     */
    private function ensureRouterAccess(Client $client, Router $router, string $plainPassword): void
    {
        if (! config('hotspot.provision', true)) {
            return;
        }

        $mode = HotspotApiConfig::mode();

        // In `auto` the router's own auth_mode decides. A RADIUS router never
        // reads its local user list and an API router never asks RADIUS, so
        // following a platform-wide RADIUS switch here would write the grant
        // somewhere the router will not look and leave the client with a valid
        // Accept and a login that still fails.
        $useRadius = $mode === 'radius'
            || ($mode === 'auto' && $router->auth_mode === 'radius');

        try {
            if ($useRadius) {
                $subscription = $client->subscriptions()
                    ->where('is_active', true)
                    ->where('status', Subscription::STATUS_ACTIVE)
                    ->orderByDesc('id')
                    ->first();

                if ($subscription) {
                    $this->radius->grant($subscription, $plainPassword);
                } else {
                    $this->radius->grantClientPassword($client, $plainPassword);
                }

                return;
            }

            if (blank($router->username)) {
                Log::warning("Hotspot API: router {$router->name} has no API login; cannot push {$client->username}.");

                return;
            }

            $result = $this->hotspot->processHotspotLogin((int) $client->id, (int) $router->id, $plainPassword);

            if (! ($result['success'] ?? false)) {
                Log::warning("Hotspot API: could not push {$client->username} to {$router->name}: ".($result['message'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            // Billing has already decided the client is entitled, so a router
            // hiccup must not turn a valid credential into a rejection. It is
            // logged for the operator, and the next attempt retries the push.
            Log::warning("Hotspot API: access push failed for {$client->username}: ".$e->getMessage());
        }
    }

    /**
     * Reply attributes the custom login page may forward to the router, and
     * that a RADIUS-style caller can read directly.
     *
     * @return array<string,string>
     */
    private function replyAttributes(Client $client): array
    {
        $reply = [];
        $package = $client->sellingPackage?->basePackage ?? $client->package;

        if ($package instanceof Package) {
            $down = $package->rate_limit_down ?: $package->speed_down;
            $up = $package->rate_limit_up ?: $package->speed_up;

            if (filled($down) || filled($up)) {
                $reply['Mikrotik-Rate-Limit'] = trim(($down ?? '').'/'.($up ?? ''), '/');
            }

            if (filled($package->data_cap)) {
                $reply['Mikrotik-Total-Limit'] = (string) $package->data_cap;
            }
        }

        if ($client->expire_at) {
            $remaining = $client->expire_at->getTimestamp() - now()->getTimestamp();
            $grace = (int) config('hotspot.session_grace', 60);
            $reply['Session-Timeout'] = (string) max($grace, $remaining);
        }

        return $reply;
    }

    private function recordSession(
        Client $client,
        ?Router $router,
        string $ip,
        ?string $mac,
        array $input
    ): void {
        HotspotActive::updateOrCreate(
            ['client_id' => $client->id],
            [
                'router_id' => $router?->id,
                'username' => $client->username,
                'ip_address' => $ip !== '' ? $ip : null,
                'mac_address' => $mac,
                'session_id' => null,
                'server_name' => (string) ($input['server'] ?? $router?->hotspot_server ?? ''),
                'started_at' => now(),
            ]
        );
    }

    private function resolveRouter(array $input): ?Router
    {
        $needle = trim((string) (
            $input['router']
            ?? $input['nas']
            ?? $input['nasid']
            ?? $input['nas-ip-address']
            ?? ''
        ));

        if ($needle === '') {
            $needle = trim((string) ($input['server'] ?? ''));
        }

        if ($needle === '') {
            return null;
        }

        return Router::query()
            ->where('name', $needle)
            ->orWhere('ip_address', $needle)
            ->orWhere('hotspot_server', $needle)
            ->first();
    }

    private function passwordMatches(Client $client, string $password): bool
    {
        if ($password === '' || blank($client->password)) {
            return false;
        }

        if (Hash::isHashed($client->password)) {
            return Hash::check($password, $client->password);
        }

        // A legacy row that predates the model's auto-hash.
        return hash_equals((string) $client->password, $password);
    }

    private function looksLikePhone(string $value): bool
    {
        return (bool) preg_match('/^01[3-9][0-9]{8}$/', $value);
    }

    private function normalizeMac(string $mac): ?string
    {
        $clean = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $mac) ?? '');

        if (strlen($clean) !== 12) {
            return null;
        }

        return implode(':', str_split($clean, 2));
    }

    private function reject(string $message): array
    {
        return [
            'accept' => false,
            'message' => $message,
            'username' => null,
            'password' => null,
            'client' => null,
            'router' => null,
            'reply' => [],
        ];
    }
}
