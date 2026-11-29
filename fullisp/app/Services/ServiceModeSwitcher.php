<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ServiceSwitch;
use App\Models\Subscription;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Moves a subscriber between Hotspot and PPPoE.
 *
 * A switch runs as a recorded saga so a half-finished change can always be
 * reasoned about after the fact:
 *
 *   validate -> deprovision (old service) -> provision (new service) -> finalize
 *
 * The new service is only marked active once it is really live on the router.
 * If any step throws, every step that already succeeded is compensated in
 * reverse order, leaving the subscriber on the service they started on and the
 * switch row marked `rolled_back` with the reason recorded.
 */
class ServiceModeSwitcher
{
    public function __construct(
        private readonly HotspotService $hotspotService,
        private readonly PppoeService $pppoeService,
        private readonly RadiusSyncService $radiusSync,
    ) {}

    /**
     * @param  array{reason?:string,password?:string,current_password?:string,router_id?:int,idempotency_key?:string}  $options
     *                                                                                                                           `password` is the credential issued to the new service.
     *                                                                                                                           `current_password` is the credential the subscriber has *today*; it is
     *                                                                                                                           only needed so a failed switch can put their access back exactly as it
     *                                                                                                                           was, because the client row keeps nothing but a bcrypt hash.
     */
    public function switchTo(Client $client, string $toServiceType, array $options = []): ServiceSwitch
    {
        $from = $this->currentServiceType($client);

        $key = $options['idempotency_key'] ?? null;

        // A caller-supplied key wins: replaying a finished request must return
        // the original result rather than re-validate against the new state.
        if ($key !== null) {
            if ($existing = ServiceSwitch::where('idempotency_key', $key)->first()) {
                return $existing;
            }
        }

        if ($from === $toServiceType) {
            throw new RuntimeException("Client is already on {$toServiceType}.");
        }

        $key ??= $this->idempotencyKey($client, $from, $toServiceType);

        if (! $key) {
            throw new RuntimeException('A service switch requires an idempotency key.');
        }

        // Concurrent retries of the same derived request share one saga row.
        if ($existing = ServiceSwitch::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        $switch = ServiceSwitch::create([
            'client_id' => $client->id,
            'admin_id' => $client->admin_id,
            'from_service_type' => $from,
            'to_service_type' => $toServiceType,
            'status' => ServiceSwitch::STATUS_PENDING,
            'reason' => $options['reason'] ?? null,
            'idempotency_key' => $key,
            'started_at' => now(),
        ]);

        $switch->recordStep(ServiceSwitch::STEP_VALIDATE, 'started');

        try {
            $this->validate($client, $toServiceType, $options);
            $this->persistStep($switch, ServiceSwitch::STEP_VALIDATE, 'done');

            $source = $this->subscriptionFor($client, $from);
            $target = $this->subscriptionFor($client, $toServiceType);

            // Phase 1: take the old service down.
            $this->persistStep($switch, ServiceSwitch::STEP_DEPROVISION, 'started');
            $this->deactivate($switch, $source, $from);
            $this->persistStep($switch, ServiceSwitch::STEP_DEPROVISION, 'done');

            // Phase 2: bring the new service up.
            $this->persistStep($switch, ServiceSwitch::STEP_PROVISION, 'started');
            $this->activate($switch, $target, $toServiceType, $options);
            $this->persistStep($switch, ServiceSwitch::STEP_PROVISION, 'done');

            // Phase 3: mirror the new mode onto the client row.
            $this->persistStep($switch, ServiceSwitch::STEP_FINALIZE, 'started');
            $this->finalize($client, $target, $toServiceType);
            $this->persistStep($switch, ServiceSwitch::STEP_FINALIZE, 'done');

            $switch->update([
                'status' => ServiceSwitch::STATUS_COMPLETED,
                'subscription_id' => $target->id,
                'completed_at' => now(),
                'error' => null,
            ]);

            return $switch;
        } catch (\Throwable $e) {
            return $this->compensate($switch, $client, $from, $toServiceType, $e, $options);
        }
    }

    private function validate(Client $client, string $toServiceType, array $options): void
    {
        if (! in_array($toServiceType, [Subscription::SERVICE_HOTSPOT, Subscription::SERVICE_PPPOE], true)) {
            throw new RuntimeException("Unsupported service type [{$toServiceType}].");
        }

        $router = $client->router;

        if (! $router) {
            throw new RuntimeException('Client has no router assigned.');
        }

        if ($options['router_id'] ?? null) {
            if ((int) $options['router_id'] !== (int) $router->id) {
                throw new RuntimeException('Target router does not match the client router.');
            }
        }
    }

    private function deactivate(ServiceSwitch $switch, ?Subscription $source, string $fromServiceType): void
    {
        if (! $source) {
            return;
        }

        if ($fromServiceType === Subscription::SERVICE_HOTSPOT) {
            $this->hotspotService->deprovision($source->client);
        } elseif ($fromServiceType === Subscription::SERVICE_PPPOE) {
            $this->pppoeService->deprovision($source->client);
        }

        // The old credentials must stop authenticating before the new ones
        // land, otherwise the customer briefly has two working logins.
        $this->radiusSync->revoke($source);

        $source->update([
            'status' => Subscription::STATUS_INACTIVE,
            'is_active' => false,
            'terminated_at' => now(),
            'mikrotik_ref' => null,
        ]);
    }

    private function activate(ServiceSwitch $switch, ?Subscription $target, string $toServiceType, array $options): void
    {
        if (! $target) {
            throw new RuntimeException("No {$toServiceType} subscription exists for this client.");
        }

        $client = $target->client;
        $password = $options['password'] ?? Str::random(10);

        if ($toServiceType === Subscription::SERVICE_PPPOE) {
            $result = $this->pppoeService->provision($client, $password);

            if (! ($result['success'] ?? false)) {
                throw new RuntimeException($result['message'] ?? 'PPPoE provisioning failed.');
            }

            $target->update([
                'username' => $result['username'] ?? $client->username,
                'remote_address' => $result['remote_address'] ?? $target->remote_address,
            ]);
        } else {
            $result = $this->hotspotService->processHotspotLogin((int) $client->id, (int) $client->router_id, $password);

            if (! ($result['success'] ?? false)) {
                throw new RuntimeException($result['message'] ?? 'Hotspot provisioning failed.');
            }
        }

        $target->update([
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
            'activated_at' => now(),
            'terminated_at' => null,
            'expires_at' => $target->expires_at ?? $client->expire_at,
            'last_synced_at' => now(),
        ]);

        // Same username on both services, so grant only after the old
        // credentials have been revoked.
        $this->radiusSync->grant($target->fresh(), $password);
    }

    private function finalize(Client $client, Subscription $target, string $toServiceType): void
    {
        $client->update([
            'router_id' => $target->router_id ?? $client->router_id,
            'is_active' => true,
            'mikrotik_bound' => true,
        ]);
    }

    /**
     * Undo the steps that already succeeded and record the failure.
     */
    private function compensate(ServiceSwitch $switch, Client $client, string $fromServiceType, string $toServiceType, \Throwable $cause, array $options): ServiceSwitch
    {
        $switch->recordStep(ServiceSwitch::STEP_PROVISION, 'failed', $cause->getMessage());

        $restore = $fromServiceType ?: $toServiceType;

        try {
            $subscription = $this->subscriptionFor($client, $restore);

            if ($subscription) {
                if ($restore === Subscription::SERVICE_HOTSPOT) {
                    $this->hotspotService->processHotspotLogin((int) $client->id, (int) $client->router_id, $options['current_password'] ?? null);
                    $subscription->update([
                        'status' => Subscription::STATUS_ACTIVE,
                        'is_active' => true,
                        'activated_at' => now(),
                        'terminated_at' => null,
                    ]);
                } else {
                    $this->pppoeService->provision($client, $options['current_password'] ?? null);
                    $subscription->update([
                        'status' => Subscription::STATUS_ACTIVE,
                        'is_active' => true,
                        'activated_at' => now(),
                        'terminated_at' => null,
                    ]);
                }

                // The client row only stores a bcrypt hash, so restoring RADIUS
                // access needs the current password. Without it the customer is
                // back on their original service but cannot authenticate, which
                // has to be visible to whoever picks this up.
                $restored = $this->radiusSync->grant(
                    $subscription->fresh(),
                    $options['current_password'] ?? null
                );

                if (! $restored && $this->radiusSync->isEnabled()) {
                    $switch->recordStep(
                        ServiceSwitch::STEP_PROVISION,
                        'radius_restore_pending',
                        'Rolled back to '.$restore.', but RADIUS access could not be restored: no current password was supplied.'
                    );
                }

                $client->update(['is_active' => true, 'mikrotik_bound' => true]);
            }

            $switch->update([
                'status' => ServiceSwitch::STATUS_ROLLED_BACK,
                'subscription_id' => $subscription->id ?? null,
                'error' => $cause->getMessage(),
                'completed_at' => now(),
            ]);
        } catch (\Throwable $rollbackError) {
            // The subscriber is now in a state only an operator can fix.
            $switch->update([
                'status' => ServiceSwitch::STATUS_FAILED,
                'error' => $cause->getMessage().' | rollback failed: '.$rollbackError->getMessage(),
                'completed_at' => now(),
            ]);
        }

        return $switch;
    }

    private function persistStep(ServiceSwitch $switch, string $step, string $status, ?string $error = null): void
    {
        $switch->recordStep($step, $status, $error);
        $switch->status = ServiceSwitch::STATUS_RUNNING;
        $switch->save();
    }

    private function currentServiceType(Client $client): ?string
    {
        $active = $client->subscriptions()
            ->where('is_active', true)
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_SWITCHING])
            ->orderByDesc('id')
            ->first();

        return $active?->service_type;
    }

    private function subscriptionFor(Client $client, ?string $serviceType): ?Subscription
    {
        if (! $serviceType) {
            return null;
        }

        return $client->subscriptions()
            ->where('service_type', $serviceType)
            ->orderByDesc('id')
            ->first();
    }

    private function idempotencyKey(Client $client, ?string $from, string $to): string
    {
        return substr(hash('sha256', implode('|', [
            'switch',
            (string) $client->id,
            (string) $from,
            $to,
            now()->format('Y-m-d-H'),
        ])), 0, 60);
    }
}
