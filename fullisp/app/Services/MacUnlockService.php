<?php

namespace App\Services;

use App\Models\Client;
use App\Models\MacUnlockLog;
use App\Models\RadiusUser;
use App\Models\Setting;
use App\Services\MacUnlock\MacBindDriver;
use App\Services\MacUnlock\MikroTikApiDriver;
use App\Services\MacUnlock\RadiusDriver;
use Illuminate\Support\Collection;

class MacUnlockService
{
    private \Closure $setting;

    public function __construct(
        private MikroTikService $mikrotikService,
        private SmsService $smsService,
        ?callable $setting = null
    ) {
        $this->setting = $setting ?? fn (string $key, $default = null) => Setting::get($key, $default);
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return ($this->setting)($key, $default);
    }

    public function isEnabled(): bool
    {
        return (bool) $this->config('mac_unlock_enabled', true);
    }

    public function requiresOtp(): bool
    {
        return (bool) $this->config('mac_unlock_require_otp', true);
    }

    public function maxPerDay(): int
    {
        return (int) $this->config('mac_unlock_max_per_day', 3);
    }

    public function rateLimitPerMinute(): int
    {
        return (int) $this->config('mac_unlock_rate_limit_per_minute', 3);
    }

    public function auditEnabled(): bool
    {
        return (bool) $this->config('mac_unlock_audit_enabled', true);
    }

    public function demoMode(): bool
    {
        return ! $this->smsService->configured()
            || app()->environment('local', 'testing');
    }

    public function findEligibleClients(string $phone): Collection
    {
        return Client::with('router')
            ->where('phone', $phone)
            ->get()
            ->values();
    }

    public function clearPhoneBindings(Collection $clients, string $verificationMethod, ?string $ipAddress): array
    {
        $cleared = 0;
        $failures = [];

        foreach ($clients as $client) {
            $oldMac = $client->mac_address;
            $result = false;
            $failure = null;

            if (($client->router?->auth_mode ?? 'api') === 'radius') {
                RadiusUser::where('client_id', $client->id)->update([
                    'mac_address' => null,
                    'framed_ip_address' => null,
                ]);
                $result = [];
            } elseif (! $client->router) {
                $failure = 'No router is assigned to this account.';
            } else {
                $this->mikrotikService->connect($client->router);
                if ($this->mikrotikService->isConnected()) {
                    $result = $this->mikrotikService->clearHotspotUserState($client->username, $oldMac, $client->phone);
                    $this->mikrotikService->disconnect($client->router->ip_address);
                } else {
                    $failure = 'Unable to connect to router '.$client->router->name.'.';
                }
            }

            $success = $result !== false;
            if ($success) {
                $client->update(['mac_address' => null]);
                $cleared++;
            } else {
                $failure ??= 'Failed to clear router state for '.$client->username.'.';
                $failures[] = $failure;
            }

            if ($this->auditEnabled()) {
                MacUnlockLog::create([
                    'admin_id' => $client->admin_id,
                    'client_id' => $client->id,
                    'phone' => $client->phone,
                    'old_mac' => $oldMac ? $this->normalizeMac($oldMac) : null,
                    'new_mac' => null,
                    'ip_address' => $ipAddress,
                    'verification_method' => $verificationMethod,
                    'router_id' => $client->router_id,
                    'radius_server' => ($client->router?->auth_mode ?? 'api') === 'radius' ? $client->router?->radius_server : null,
                    'status' => $success ? 'success' : 'failed',
                    'failure_reason' => $success ? null : $failure,
                ]);
            }
        }

        return [
            'success' => $failures === [],
            'cleared' => $cleared,
            'message' => $failures === []
                ? $cleared.' account(s) unlocked. You can now log in from a new device.'
                : implode(' ', $failures),
        ];
    }

    public function detectCurrentMac(?string $providedMac, ?string $ip, Collection $clients): array
    {
        if ($providedMac && $this->validMac($providedMac)) {
            foreach ($clients as $client) {
                if (! $client->router || $client->router->status !== 'online') {
                    continue;
                }

                $this->mikrotikService->connect($client->router);
                $hosts = $this->mikrotikService->getHotspotHostByMac($providedMac);
                $this->mikrotikService->disconnect($client->router->ip_address);

                if (is_array($hosts) && count($hosts) > 0) {
                    return ['mac' => $this->normalizeMac($providedMac), 'source' => 'mikrotik-host', 'client' => $client];
                }
            }

            return ['mac' => $this->normalizeMac($providedMac), 'source' => 'captive-portal'];
        }

        if ($ip) {
            foreach ($clients as $client) {
                if (! $client->router || $client->router->status !== 'online') {
                    continue;
                }

                $this->mikrotikService->connect($client->router);
                $hosts = $this->mikrotikService->getHotspotHostByIp($ip);
                $this->mikrotikService->disconnect($client->router->ip_address);

                if (is_array($hosts) && count($hosts) > 0) {
                    $mac = $hosts[0]['mac-address'] ?? null;
                    if ($mac && $this->validMac($mac)) {
                        return ['mac' => $this->normalizeMac($mac), 'source' => 'mikrotik-host', 'client' => $client];
                    }
                }
            }
        }

        return ['mac' => null, 'source' => null, 'client' => null];
    }

    public function usedToday(int $clientId): int
    {
        return MacUnlockLog::where('client_id', $clientId)
            ->where('status', 'success')
            ->whereDate('created_at', now()->toDateString())
            ->count();
    }

    public function attemptUnlock(
        Client $client,
        string $newMac,
        string $verificationMethod,
        ?string $ipAddress,
        ?string $oldMac = null
    ): array {
        $driver = $this->driverFor($client);

        $result = $driver->unbindAndBind($client, $this->normalizeMac($newMac));

        $status = $result['success'] ? 'success' : 'failed';

        if ($this->auditEnabled()) {
            MacUnlockLog::create([
                'admin_id' => $client->admin_id,
                'client_id' => $client->id,
                'phone' => $client->phone,
                'old_mac' => $oldMac ? $this->normalizeMac($oldMac) : null,
                'new_mac' => $this->normalizeMac($newMac),
                'ip_address' => $ipAddress,
                'verification_method' => $verificationMethod,
                'router_id' => $client->router_id,
                'radius_server' => $driver->mode() === 'radius' ? ($client->router?->radius_server ?? null) : null,
                'status' => $status,
                'failure_reason' => $result['success'] ? null : $result['message'],
            ]);
        }

        if ($result['success']) {
            $client->update(['mac_address' => $this->normalizeMac($newMac)]);
        }

        return $result;
    }

    private function driverFor(Client $client): MacBindDriver
    {
        $authMode = $client->router?->auth_mode ?? 'api';

        return $authMode === 'radius' ? app(RadiusDriver::class) : app(MikroTikApiDriver::class);
    }

    public function validMac(string $mac): bool
    {
        return (bool) preg_match('/^([0-9a-fA-F]{2}[:-]){5}[0-9a-fA-F]{2}$/', $mac);
    }

    public function normalizeMac(string $mac): string
    {
        return strtolower(str_replace(['-', '.'], ':', $mac));
    }
}
