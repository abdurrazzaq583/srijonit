<?php

namespace App\Services;

use App\Models\Client;
use App\Models\RadiusUser;
use App\Models\Subscription;

/**
 * Turns the billing answer into a RADIUS login at the moment it is asked for.
 *
 * Users are created in billing and nowhere else. The MikroTik AP sends an
 * Access-Request to FreeRADIUS, whose SQL lookup finds no row for a subscriber
 * it has never seen, and the daemon reaches this service through an exec hook
 * to find out whether billing says yes. A "yes" writes the RADIUS side - the
 * password, the package group that carries the rate limits, and the device
 * (MAC) that just signed in - and the daemon re-reads the row before it answers
 * the AP. A "no" changes nothing here: cleanup belongs to radius:sync, so a
 * caller that races a revocation can never delete a password somebody needs.
 *
 * The hook only fires when the lookup missed, so a subscriber who is already
 * provisioned is served straight from SQL and never waits for billing.
 */
class RadiusOnDemandService
{
    public function __construct(
        private RadiusSyncService $sync,
        private RadiusDeviceService $device,
    ) {}

    /**
     * May this request be allowed, and is this the moment to create its rows?
     */
    public function authorize(string $username, ?string $callingStationId = null): bool
    {
        if (! $this->sync->isEnabled()) {
            return false;
        }

        // The hotspot sends a bound device's MAC as the username
        // (mac-auth-mode = mac-as-username), so possession of the MAC is the
        // whole credential: there is no password to write for it.
        if ($mac = $this->device->normalizeMac($username)) {
            $client = $this->clientForMac($mac);

            return $client ? $this->device->grantMacLogin($client, $mac) : false;
        }

        $client = $this->clientForUsername($username);

        if (! $client) {
            return false;
        }

        // A subscriber who carries subscriptions keeps its own rule: only a
        // subscription that is actually running grants, and only when a usable
        // password can be recovered for it.
        foreach ($this->sync->plan($client)['grant'] as $item) {
            if ($this->sync->grant($item['subscription'], $item['password'])) {
                return true;
            }
        }

        // Billing-managed "Fix" clients have no subscription to answer for, so
        // the billing row alone decides - the same test radius:sync applies.
        if ($client->subscriptions->isEmpty() && $this->sync->billingEntitled($client)) {
            if (! $this->sync->grantBillingClient($client)) {
                return false;
            }

            // The first real login is what pins the device, so record it now:
            // the next association then signs in by MAC instead of by password.
            $this->device->bindDeviceFromLogin($client, $callingStationId);

            return true;
        }

        return false;
    }

    private function clientForUsername(string $username): ?Client
    {
        $client = Client::query()->where('username', $username)->first();

        if ($client) {
            return $client;
        }

        return Subscription::query()->where('username', $username)->first()?->client;
    }

    /**
     * The subscriber behind a device login: either the billing row that holds
     * the MAC, or the radius_users mirror row written when it was bound.
     */
    private function clientForMac(string $mac): ?Client
    {
        $client = Client::query()->where('mac_address', $mac)->first();

        if ($client) {
            return $client;
        }

        return RadiusUser::query()
            ->where('username', $mac)
            ->orWhere('mac_address', $mac)
            ->first()
            ?->client;
    }
}
