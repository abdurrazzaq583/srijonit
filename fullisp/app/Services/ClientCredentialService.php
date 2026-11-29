<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Subscription;

/**
 * The single place a subscriber's password is issued.
 *
 * Changing the password in the database is not enough: the credentials live on
 * the MikroTik router and, when FreeRADIUS is in use, in the `radcheck` table
 * as well. Updating only `clients.password` leaves both of those stale, so the
 * customer keeps logging in with the old password while the record claims
 * otherwise.
 */
class ClientCredentialService
{
    public function __construct(
        private readonly HotspotService $hotspotService,
        private readonly PppoeService $pppoeService,
        private readonly RadiusSyncService $radiusSync,
    ) {}

    /**
     * Issue a new password to a client and push it everywhere it is used.
     *
     * @return array{applied:bool,provisioned:bool,radius:bool,service:?string,errors:string[]}
     */
    public function issue(Client $client, string $plainPassword): array
    {
        $result = [
            'applied' => false,
            'provisioned' => false,
            'radius' => false,
            'service' => null,
            'errors' => [],
        ];

        $client->update(['password' => $plainPassword]);
        $result['applied'] = true;

        $subscription = $this->activeSubscription($client);

        if (! $subscription) {
            $result['errors'][] = 'No active service, so nothing was pushed to a router.';

            return $result;
        }

        $result['service'] = $subscription->service_type;

        $radiusOnly = $this->routerUsesRadius($client);

        if (! $radiusOnly) {
            try {
                if ($subscription->isPppoe()) {
                    $provision = $this->pppoeService->provision($client, $plainPassword);
                } else {
                    $provision = $this->hotspotService->processHotspotLogin(
                        (int) $client->id,
                        (int) $client->router_id,
                        $plainPassword
                    );
                }
            } catch (\Throwable $e) {
                $result['errors'][] = 'Router rejected the new password: '.$e->getMessage();

                return $result;
            }

            if (! ($provision['success'] ?? false)) {
                $result['errors'][] = 'Router rejected the new password: '.($provision['message'] ?? 'unknown error');

                return $result;
            }

            $result['provisioned'] = true;
        }

        // On a RADIUS router the credential's home is FreeRADIUS. Pushing a
        // local user into the MikroTik as well would leave two independent
        // lists that can disagree, and the router's own list is the one that
        // grants unauthenticated NAT access - so it is deliberately left empty
        // and the daemon alone decides who may connect.
        $result['radius'] = $this->radiusSync->grant($subscription->fresh(), $plainPassword);

        $result['provisioned'] = $result['provisioned'] || $result['radius'];

        if (! $result['radius'] && $this->radiusSync->isEnabled()) {
            $result['errors'][] = 'FreeRADIUS access could not be granted.';
        }

        return $result;
    }

    private function routerUsesRadius(Client $client): bool
    {
        return $client->router?->auth_mode === 'radius';
    }

    private function activeSubscription(Client $client): ?Subscription
    {
        return $client->subscriptions()
            ->where('is_active', true)
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_SWITCHING])
            ->orderByDesc('id')
            ->first();
    }
}
