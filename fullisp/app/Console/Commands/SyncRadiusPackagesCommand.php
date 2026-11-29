<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Services\RadiusSyncService;
use Illuminate\Console\Command;

class SyncRadiusPackagesCommand extends Command
{
    protected $signature = 'radius:sync-packages
        {--dry-run : Report what would change without writing}';

    protected $description = 'Write a RADIUS rate-limit group for every package, so plans work on all routers';

    public function handle(RadiusSyncService $radius): int
    {
        if (! $radius->isEnabled()) {
            $this->components->error('RADIUS is disabled. Set RADIUS_ENABLED=true to run this command.');

            return self::FAILURE;
        }

        $synced = 0;

        Package::query()->orderBy('id')->chunk(100, function ($packages) use ($radius, &$synced) {
            foreach ($packages as $package) {
                $group = $radius->packageGroupName($package);

                if (! $this->option('dry-run')) {
                    $radius->syncPackageGroup($package);
                }

                $synced++;
            }
        });

        $this->components->twoColumnDetail('package groups synced', (string) $synced);

        return self::SUCCESS;
    }
}
