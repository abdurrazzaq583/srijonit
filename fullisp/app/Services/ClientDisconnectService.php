<?php

namespace App\Services;

use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Router;
use Illuminate\Support\Collection;

/**
 * Cuts a subscriber's LIVE access, not just its future logins.
 *
 * A RADIUS block (or a disabled local user) only stops the next login: a client
 * that is already connected keeps its session and its hotspot cookie until the
 * router drops it, so "disabled" can keep browsing for hours. The client row
 * can also point at a router that is not the one actually carrying the session
 * (an import, a plan move, or a router row with no API login), so dialling only
 * `$client->router` silently does nothing.
 *
 * This service addresses both: it acts on every username the client can
 * authenticate with, and it removes the session, cookie, host and IP binding on
 * every router that could be holding one - probing the rest of the estate only
 * when the client's own routers cannot account for the session.
 */
class ClientDisconnectService
{
    public function __construct(
        private MikroTikService $mikrotik,
        private RadiusSyncService $radius,
    ) {}

    /**
     * Every username the client can authenticate with: the client row's own
     * name plus each subscription's name, which the app often sets separately
     * (the RADIUS username is the subscription's, not the client's).
     *
     * @return string[]
     */
    public function usernames(Client $client): array
    {
        $usernames = array_merge(
            [$client->username],
            $client->subscriptions()->pluck('username')->all(),
            HotspotActive::where('client_id', $client->id)->pluck('username')->all(),
        );

        return array_values(array_unique(array_filter(
            $usernames,
            fn ($username) => is_string($username) && $username !== ''
        )));
    }

    /**
     * Force a client offline. With $block the client also stops authenticating
     * again at RADIUS and any local hotspot user is disabled; without it the
     * credentials are left untouched and only the live session is dropped
     * (used by kick and by the MAC "fresh reset").
     *
     * @return array{routers:int,kicked:int,cookies:int,hosts:int,ip_bindings:int,matched:bool,failed:string[]}
     */
    public function disconnect(Client $client, string $reason = 'disabled', bool $block = true): array
    {
        $usernames = $this->usernames($client);

        if ($block && $this->radius->isEnabled()) {
            foreach ($usernames as $username) {
                $this->radius->block($username);
            }
        }

        $mode = $block ? 'disable' : 'keep';

        return $this->work($client, $usernames, $mode);
    }

    /**
     * Lift the RADIUS block for every username the client authenticates with,
     * without touching a router. Used when an edit only flips status back to
     * active.
     */
    public function unblock(Client $client): void
    {
        if (! $this->radius->isEnabled()) {
            return;
        }

        foreach ($this->usernames($client) as $username) {
            $this->radius->unblock($username);
        }
    }

    /**
     * Undo a disconnect(): lift the RADIUS block and re-enable any local user
     * that disconnect() disabled.
     *
     * @return array{routers:int,kicked:int,cookies:int,hosts:int,ip_bindings:int,matched:bool,failed:string[]}
     */
    public function enable(Client $client): array
    {
        $this->unblock($client);

        return $this->work($client, $this->usernames($client), 'enable');
    }

    /**
     * Delete a client's access for good: drop the RADIUS credentials for every
     * username, then kick and (when asked) remove any local user left behind.
     */
    public function revoke(Client $client, bool $removeFromRouters = true): void
    {
        $usernames = $this->usernames($client);

        if ($this->radius->isEnabled()) {
            foreach ($usernames as $username) {
                $this->radius->revokeUsername($username);
            }
        }

        $this->work($client, $usernames, $removeFromRouters ? 'remove' : 'keep');
    }

    /**
     * @param  string[]  $usernames
     * @return array{routers:int,kicked:int,cookies:int,hosts:int,ip_bindings:int,matched:bool,failed:string[]}
     */
    private function work(Client $client, array $usernames, string $mode): array
    {
        $report = $this->emptyReport();

        // The client's own router(s) first; only probe the rest of the estate
        // when they cannot account for the session, so an ordinary disable does
        // not dial every router on the platform.
        [$primary, $secondary] = $this->candidateRouters($client);

        $this->purge($client, $usernames, $primary, $mode, $report);

        if (! $report['matched']) {
            $this->purge($client, $usernames, $secondary, $mode, $report);
        }

        HotspotActive::where('client_id', $client->id)->delete();

        return $report;
    }

    /**
     * @param  string[]  $usernames
     * @param  Collection<int,Router>  $routers
     * @param  array<string,mixed>  $report
     */
    private function purge(Client $client, array $usernames, Collection $routers, string $mode, array &$report): void
    {
        foreach ($routers as $router) {
            if (! $this->mikrotik->connect($router)) {
                $report['failed'][] = $router->name ?: $router->ip_address;

                continue;
            }

            $report['routers']++;

            foreach ($usernames as $username) {
                if ($mode === 'disable' && $this->mikrotik->disableHotspotUser($username) !== false) {
                    $report['matched'] = true;
                } elseif ($mode === 'enable' && $this->mikrotik->enableHotspotUser($username) !== false) {
                    $report['matched'] = true;
                } elseif ($mode === 'remove' && $this->mikrotik->removeHotspotUser($username) !== false) {
                    $report['matched'] = true;
                }

                $state = $this->mikrotik->clearHotspotUserState($username, $client->mac_address, $client->phone);

                if (is_array($state)) {
                    $report['kicked'] += $state['active'] ?? 0;
                    $report['cookies'] += $state['cookies'] ?? 0;
                    $report['hosts'] += $state['hosts'] ?? 0;
                    $report['ip_bindings'] += $state['ip_bindings'] ?? 0;

                    if (($state['active'] ?? 0) + ($state['cookies'] ?? 0) + ($state['hosts'] ?? 0) > 0) {
                        $report['matched'] = true;
                    }
                }
            }

            if ($client->mac_address) {
                $active = $this->mikrotik->removeHotspotActiveByMac($client->mac_address);
                $cookies = $this->mikrotik->removeHotspotCookieByMac($client->mac_address);
                $this->mikrotik->removeHotspotHostByMac($client->mac_address);

                if ($active !== false || $cookies !== false) {
                    $report['matched'] = true;
                }
            }

            $this->mikrotik->disconnect($router->ip_address);
        }
    }

    /**
     * @return array{0:Collection<int,Router>,1:Collection<int,Router>}
     */
    private function candidateRouters(Client $client): array
    {
        $ids = array_filter(array_merge(
            [$client->router_id],
            $client->subscriptions()->pluck('router_id')->all(),
            HotspotActive::where('client_id', $client->id)->pluck('router_id')->all(),
        ));

        $primary = Router::whereIn('id', $ids)->get()
            ->filter(fn (Router $router) => $this->dialable($router))
            ->values();

        $secondary = Router::where('auth_mode', 'radius')->get()
            ->filter(fn (Router $router) => $this->dialable($router) && ! $primary->contains('id', $router->id))
            ->values();

        return [$primary, $secondary];
    }

    /**
     * A router row without an API login (or address) can never be dialled; the
     * old code called connect() anyway, which threw a TypeError on a null
     * username and turned every disable into a 500.
     */
    private function dialable(Router $router): bool
    {
        return filled($router->ip_address)
            && filled($router->username)
            && filled($router->password);
    }

    /**
     * @return array{routers:int,kicked:int,cookies:int,hosts:int,ip_bindings:int,matched:bool,failed:string[]}
     */
    private function emptyReport(): array
    {
        return [
            'routers' => 0,
            'kicked' => 0,
            'cookies' => 0,
            'hosts' => 0,
            'ip_bindings' => 0,
            'matched' => false,
            'failed' => [],
        ];
    }
}
