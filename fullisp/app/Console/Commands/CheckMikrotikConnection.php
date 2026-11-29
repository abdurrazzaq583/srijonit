<?php

namespace App\Console\Commands;

use App\Models\PppoeUser;
use App\Models\PppProfile;
use App\Models\Router;
use App\Models\RouterLog;
use App\Services\MikrotikService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckMikrotikConnection extends Command
{
    protected $signature = 'mikrotik:check-connection {--force : Run now without waiting for the router sync interval}';

    protected $description = 'Auto check connection, sync PPP profiles and PPPoE users for all routers';

    public function handle(): int
    {
        @set_time_limit(300);

        $routers = Router::withoutGlobalScopes()->get();

        if ($routers->isEmpty()) {
            $this->warn('No routers found.');

            return self::SUCCESS;
        }

        $this->info('Routers found: '.$routers->count());

        foreach ($routers as $router) {
            if (! $this->option('force') && ! $this->isDue($router)) {
                $this->line("Skipping {$router->name} - not due yet. Use --force to run now.");

                continue;
            }

            $this->line('');
            $this->line("Router: {$router->name} ({$router->ip_address}:{$router->api_port})");

            $mt = new MikrotikService;
            $connected = $mt->connect(
                $router->ip_address,
                $router->username,
                $router->password,
                $router->api_port
            );

            RouterLog::withoutGlobalScopes()->create([
                'user_id' => $router->user_id,
                'branch_id' => $router->branch_id,
                'router_name' => $router->name,
                'ip_address' => $router->ip_address,
                'status' => $connected ? 'Success' : 'Failed',
            ]);

            if (! $connected) {
                $this->error('  Connection failed.');

                continue;
            }

            $this->info('  Connected OK.');

            $profiles = $mt->getProfiles();
            $profileCount = $this->syncProfiles($router, $profiles);
            $this->info("  PPP profiles synced: {$profileCount}");

            $secrets = $mt->getSecrets();
            $userCount = $this->syncSecrets($router, $secrets);
            $this->info("  PPPoE users synced: {$userCount}");

            $mt->disconnect();
        }

        $this->info('');
        $this->info('Auto-sync completed.');

        return self::SUCCESS;
    }

    private function syncProfiles(Router $router, array $profiles): int
    {
        $count = 0;

        DB::transaction(function () use ($router, $profiles, &$count) {
            foreach ($profiles as $profile) {
                $mikrotikId = $profile['.id'] ?? null;
                if (! $mikrotikId) {
                    continue;
                }

                PppProfile::withoutGlobalScopes()->updateOrCreate(
                    [
                        'router_id' => $router->id,
                        'mikrotik_id' => $mikrotikId,
                    ],
                    [
                        'user_id' => $router->user_id,
                        'router_id' => $router->id,
                        'mikrotik_id' => $mikrotikId,
                        'name' => $profile['name'] ?? '',
                        'local_address' => $profile['local-address'] ?? null,
                        'remote_address' => $profile['remote-address'] ?? null,
                        'rate_limit' => $profile['rate-limit'] ?? null,
                        'session_timeout' => $profile['session-timeout'] ?? null,
                        'only_one' => $profile['only-one'] ?? 'yes',
                    ]
                );

                $count++;
            }
        });

        return $count;
    }

    private function syncSecrets(Router $router, array $secrets): int
    {
        $profiles = PppProfile::withoutGlobalScopes()
            ->where('router_id', $router->id)
            ->where('user_id', $router->user_id)
            ->get()
            ->keyBy('name');

        $existingUsers = PppoeUser::withoutGlobalScopes()
            ->where('router_id', $router->id)
            ->where('user_id', $router->user_id)
            ->get()
            ->keyBy('mikrotik_id');

        $count = 0;

        DB::transaction(function () use ($router, $secrets, $profiles, $existingUsers, &$count) {
            foreach ($secrets as $secret) {
                if (($secret['service'] ?? '') !== 'pppoe') {
                    continue;
                }

                $mikrotikId = $secret['.id'] ?? null;
                if (! $mikrotikId) {
                    continue;
                }

                $profileName = $secret['profile'] ?? 'default';
                $profile = $profiles->get($profileName);

                $data = [
                    'user_id' => $router->user_id,
                    'router_id' => $router->id,
                    'mikrotik_id' => $mikrotikId,
                    'profile_id' => $profile?->id,
                    'username' => $secret['name'] ?? '',
                    'password' => $secret['password'] ?? '',
                    'profile' => $profileName,
                    'local_address' => $secret['local-address'] ?? null,
                    'remote_address' => $secret['remote-address'] ?? null,
                    'caller_id' => $secret['caller-id'] ?? null,
                    'comment' => $secret['comment'] ?? null,
                    'is_disabled' => isset($secret['disabled']) && $secret['disabled'] === 'true',
                ];

                $user = $existingUsers->get($mikrotikId);
                if ($user) {
                    $user->fill($data);
                    if ($user->isDirty()) {
                        $user->save();
                    }
                } else {
                    PppoeUser::withoutGlobalScopes()->create($data);
                }

                $count++;
            }
        });

        return $count;
    }

    private function isDue(Router $router): bool
    {
        $lastLog = RouterLog::withoutGlobalScopes()
            ->where('user_id', $router->user_id)
            ->where('router_name', $router->name)
            ->where('ip_address', $router->ip_address)
            ->latest()
            ->first();

        if (! $lastLog) {
            return true;
        }

        $unit = $router->auto_check_unit ?? 'minutes';
        $amount = (int) ($router->sync_time ?? 5);

        $nextDue = match ($unit) {
            'seconds' => $lastLog->created_at->addSeconds($amount),
            'hour' => $lastLog->created_at->addHours($amount),
            default => $lastLog->created_at->addMinutes($amount),
        };

        return Carbon::now()->greaterThanOrEqualTo($nextDue);
    }
}
