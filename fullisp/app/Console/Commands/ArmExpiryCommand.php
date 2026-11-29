<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Package;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ArmExpiryCommand extends Command
{
    protected $signature = 'billing:arm-expiry
        {--dry-run : Report what would change without writing}';

    protected $description = 'Start a Fix client\'s term on their first AP connection (not at sign-up)';

    public function handle(): int
    {
        // A Fix client with no expire_at has not started its term yet: they were
        // entered in the software and can log in, but the clock must not run
        // until they actually connect to the AP for the first time.
        $clients = Client::query()
            ->where('registered_by', 'admin')
            ->where('status', 'active')
            ->whereNotNull('package_id')
            ->whereNull('expire_at')
            ->get(['id', 'username', 'package_id']);

        if ($clients->isEmpty()) {
            $this->components->info('No Fix clients are waiting for a first connection.');

            return self::SUCCESS;
        }

        $usernames = $clients->pluck('username')->all();

        // The earliest successful login is the most reliable "first connect";
        // fall back to the earliest accounting session in case auth logging lagged.
        // RADIUS timestamps come back in the MySQL session timezone (SYSTEM local),
        // but the app works in UTC (config('app.timezone')), so they are converted
        // here to keep the arm moment - and therefore the expiry - correct.
        $toUtc = fn (string $col): string => 'DATE_SUB('.$col.', INTERVAL TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP, NOW()) SECOND)';

        $firstAuth = DB::table('radpostauth')
            ->select('username', DB::raw('MIN('.$toUtc('authdate').') as first_at'))
            ->whereIn('username', $usernames)
            // Every attempt is logged here, rejected ones included. A failed
            // login must not start a paid term, so only a granted one counts.
            ->where('reply', 'Access-Accept')
            ->groupBy('username')
            ->pluck('first_at', 'username');

        $firstSession = DB::table('radacct')
            ->select('username', DB::raw('MIN('.$toUtc('acctstarttime').') as first_at'))
            ->whereIn('username', $usernames)
            ->groupBy('username')
            ->pluck('first_at', 'username');

        $armed = 0;

        foreach ($clients as $client) {
            $candidates = array_filter([
                $firstAuth[$client->username] ?? null,
                $firstSession[$client->username] ?? null,
            ]);

            if ($candidates === []) {
                continue;
            }

            // Term starts when they first connected, and lasts the package's
            // duration (duration_value is in minutes; 43200 = 30 days).
            $first = collect($candidates)->map(fn ($t) => Carbon::parse($t))->min();
            $durationMinutes = (int) (Package::find($client->package_id)?->duration_value ?? 43200);
            $expire = $first->copy()->addMinutes($durationMinutes);

            if ($this->option('dry-run')) {
                $this->components->twoColumnDetail(
                    $client->username,
                    "first {$first} -> expire {$expire}"
                );

                continue;
            }

            $client->update(['expire_at' => $expire]);
            $armed++;
        }

        $this->components->twoColumnDetail('terms armed', (string) $armed);

        return self::SUCCESS;
    }
}
