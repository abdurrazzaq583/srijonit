<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Package;
use App\Models\SellingPackage;
use App\Models\Subscription;
use App\Models\Transaction;
use Illuminate\Support\Str;

class SelfRegistrationService
{
    private HotspotService $hotspotService;

    private RadiusSyncService $radiusSyncService;

    public function __construct(HotspotService $hotspotService, ?RadiusSyncService $radiusSyncService = null)
    {
        $this->hotspotService = $hotspotService;
        $this->radiusSyncService = $radiusSyncService ?? app(RadiusSyncService::class);
    }

    /**
     * Finalize a paid self-registration transaction: create the client,
     * bind it to the selling package's router and push it to the hotspot.
     *
     * @return array{client: Client, username: string, password: string, already: bool}
     */
    public function complete(Transaction $transaction): array
    {
        if ($transaction->status === 'completed' && $transaction->client) {
            $credentials = $transaction->gateway_response['credentials'] ?? [];

            return [
                'client' => $transaction->client,
                'username' => $credentials['username'] ?? $transaction->client->username,
                'password' => $credentials['password'] ?? '',
                'already' => true,
            ];
        }

        $sellingPackage = SellingPackage::with(['basePackage', 'router'])
            ->where('admin_id', $transaction->admin_id)
            ->find($transaction->selling_package_id);

        if (! $sellingPackage) {
            throw new \RuntimeException('Selling package not found for transaction '.$transaction->transaction_id);
        }

        $credentials = $transaction->gateway_response['credentials'] ?? [];
        if ($transaction->client && ! empty($credentials['password'])) {
            return $this->provisionAndComplete(
                $transaction,
                $sellingPackage,
                $sellingPackage->basePackage,
                $transaction->client,
                $credentials['password']
            );
        }

        $basePackage = $sellingPackage->basePackage;
        $phone = $transaction->sender_number ?? '';
        $duration = $sellingPackage->duration_value ?? 1440;

        $existing = $phone
            ? Client::where('admin_id', $sellingPackage->admin_id)
                ->where('phone', $phone)
                ->whereIn('registered_by', ['self', 'self_registration'])
                ->latest('id')
                ->first()
            : null;

        if ($existing) {
            return $this->renew($transaction, $sellingPackage, $basePackage, $existing, $duration);
        }

        $username = $this->generateUsername($phone);
        $password = $phone ?: $this->generatePassword();

        $expireAt = now()->addMinutes($duration);

        $client = Client::create([
            'admin_id' => $sellingPackage->admin_id,
            'username' => $username,
            'password' => $password,
            'full_name' => $phone ? 'Self '.substr($phone, -4) : 'Self User',
            'phone' => $phone,
            'registered_by' => 'self',
            'status' => 'active',
            'selling_package_id' => $sellingPackage->id,
            'package_id' => $basePackage?->id,
            'router_id' => $sellingPackage->router_id,
            'hotspot_server' => $sellingPackage->router?->hotspot_server ?? '',
            'speed_profile' => $basePackage?->user_profile ?? 'default',
            'expire_at' => $expireAt,
            'is_active' => true,
        ]);

        $transaction->update([
            'client_id' => $client->id,
            'gateway_response' => array_merge((array) $transaction->gateway_response, [
                'credentials' => ['username' => $username, 'password' => $password],
            ]),
            'notes' => 'Payment verified; provisioning hotspot account. '.($transaction->notes ?? ''),
        ]);

        $this->syncHotspotSubscription($client, $sellingPackage);

        return $this->provisionAndComplete($transaction, $sellingPackage, $basePackage, $client, $password);
    }

    private function renew(Transaction $transaction, SellingPackage $sellingPackage, ?Package $basePackage, Client $client, int $duration): array
    {
        $base = $client->expire_at?->isFuture() ? $client->expire_at : now();
        $expireAt = $base->copy()->addMinutes($duration);
        $password = $client->phone ?: $this->generatePassword();

        $client->update([
            'password' => $password,
            'selling_package_id' => $sellingPackage->id,
            'package_id' => $basePackage?->id,
            'router_id' => $sellingPackage->router_id,
            'hotspot_server' => $sellingPackage->router?->hotspot_server ?? $client->hotspot_server ?? '',
            'speed_profile' => $basePackage?->user_profile ?? $client->speed_profile ?? 'default',
            'expire_at' => $expireAt,
            'status' => 'active',
            'is_active' => true,
        ]);

        $transaction->update([
            'client_id' => $client->id,
            'gateway_response' => array_merge((array) $transaction->gateway_response, [
                'credentials' => ['username' => $client->username, 'password' => $password],
            ]),
            'notes' => 'Payment verified; provisioning renewal for '.$client->username.'. '.($transaction->notes ?? ''),
        ]);

        $this->syncHotspotSubscription($client, $sellingPackage);

        return $this->provisionAndComplete($transaction, $sellingPackage, $basePackage, $client, $password);
    }

    /**
     * Renew an EXISTING client from a paid top-up made in the mobile app.
     *
     * `complete()` above only renews accounts registered by self-registration
     * with the same phone. A voucher or app-registered user top-up goes through
     * here instead, so the expiry is extended and the router credential is
     * refreshed without ever creating a second client for the same person.
     *
     * @return array{client: Client, username: string, password: string, already: bool}
     */
    public function topUp(
        Client $client,
        SellingPackage $sellingPackage,
        Transaction $transaction,
        string $password
    ): array {
        $basePackage = $sellingPackage->basePackage;
        $duration = (int) ($sellingPackage->duration_value
            ?: ($basePackage?->duration_value ?: 1440));
        $start = $client->expire_at?->isFuture() ? $client->expire_at : now();

        $client->update([
            'password' => $password,
            'selling_package_id' => $sellingPackage->id,
            'package_id' => $basePackage?->id,
            'router_id' => $sellingPackage->router_id ?: $client->router_id,
            'hotspot_server' => $sellingPackage->router?->hotspot_server ?: $client->hotspot_server,
            'speed_profile' => $basePackage?->user_profile ?: $client->speed_profile ?: 'default',
            'expire_at' => $start->copy()->addMinutes($duration),
            'status' => 'active',
            'is_active' => true,
        ]);

        $transaction->update([
            'client_id' => $client->id,
            'gateway_response' => array_merge((array) $transaction->gateway_response, [
                'credentials' => ['username' => $client->username, 'password' => $password],
            ]),
            'notes' => 'Top-up via Net Doctor app. '.($transaction->notes ?? ''),
        ]);

        $this->syncHotspotSubscription($client, $sellingPackage);

        return $this->provisionAndComplete($transaction, $sellingPackage, $basePackage, $client, $password);
    }

    /**
     * Keep the subscriber's Hotspot subscription in step with the client row.
     *
     * Self-registration is a Hotspot purchase, so this both creates the
     * subscription on first sign-up and renews its window on a top-up. The
     * matching PPPoE subscription is left untouched so a customer can hold
     * both services at the same time.
     */
    private function syncHotspotSubscription(Client $client, ?SellingPackage $sellingPackage): void
    {
        $subscription = $client->subscriptions()
            ->where('service_type', Subscription::SERVICE_HOTSPOT)
            ->orderByDesc('id')
            ->first();

        $attributes = [
            'admin_id' => $client->admin_id,
            'router_id' => $client->router_id,
            'selling_package_id' => $sellingPackage?->id ?? $client->selling_package_id,
            'package_id' => $client->package_id,
            'username' => $client->username,
            'status' => Subscription::STATUS_ACTIVE,
            'is_active' => true,
            'activated_at' => $subscription?->activated_at ?? now(),
            'expires_at' => $client->expire_at,
            'terminated_at' => null,
            'last_synced_at' => now(),
        ];

        if ($subscription) {
            $subscription->update($attributes);

            return;
        }

        $client->subscriptions()->create(
            array_merge($attributes, ['service_type' => Subscription::SERVICE_HOTSPOT])
        );
    }

    private function provisionAndComplete(
        Transaction $transaction,
        SellingPackage $sellingPackage,
        ?Package $basePackage,
        Client $client,
        string $password
    ): array {
        if (! $client->router_id) {
            throw new \RuntimeException('No MikroTik router is assigned to this package.');
        }

        $result = $this->hotspotService->processHotspotLogin($client->id, $client->router_id, $password);
        if (! $result['success']) {
            throw new \RuntimeException($result['message'] ?? 'Failed to provision the MikroTik hotspot account.');
        }

        // Mirror the freshly issued password into FreeRADIUS so the same
        // credentials work for RADIUS-authenticated NAS devices.
        if ($subscription = $client->hotspotSubscription()->first()) {
            $this->radiusSyncService->grant($subscription, $password);
        }

        $transaction->update([
            'status' => 'completed',
            'notes' => 'Self registration completed and provisioned. '.($transaction->notes ?? ''),
        ]);

        $sellingPackage->increment('total_sold');
        $sellingPackage->increment('total_revenue', $transaction->amount);
        $basePackage?->increment('total_sold');
        $basePackage?->increment('total_revenue', $transaction->amount);

        return [
            'client' => $client,
            'username' => $client->username,
            'password' => $password,
            'already' => false,
        ];
    }

    private function generateUsername(string $phone): string
    {
        $base = $phone ? 'usr'.substr($phone, -7) : 'usr'.strtolower(Str::random(6));

        $username = $base;
        $i = 1;

        while (Client::where('username', $username)->exists()) {
            $username = $base.$i++;
        }

        return $username;
    }

    private function generatePassword(): string
    {
        return Str::lower(Str::random(6)).rand(1000, 9999);
    }
}
