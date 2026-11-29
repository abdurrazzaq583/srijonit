<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WatchMikrotikConnections extends Command
{
    protected $signature = 'mikrotik:watch {--sleep=1 : Seconds to wait between checks}';

    protected $description = 'Continuously run MikroTik polling according to each router interval';

    public function handle(): int
    {
        $sleep = max(1, (int) $this->option('sleep'));

        $this->info('MikroTik watcher started. Press Ctrl+C to stop.');

        while (true) {
            $this->call('mikrotik:check-connection');
            sleep($sleep);
        }
    }
}
