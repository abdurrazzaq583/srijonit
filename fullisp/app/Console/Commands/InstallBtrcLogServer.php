<?php

namespace App\Console\Commands;

use App\Services\BtrcLogStorage;
use Illuminate\Console\Command;

class InstallBtrcLogServer extends Command
{
    protected $signature = 'btrc:install';

    protected $description = 'Create BTRC log server database tables';

    public function handle(BtrcLogStorage $storage): int
    {
        $storage->ensureSchema();
        $this->info('BTRC log server tables are ready.');

        return self::SUCCESS;
    }
}
