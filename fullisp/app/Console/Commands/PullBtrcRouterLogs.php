<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\BtrcLogStorage;
use App\Services\MikrotikService;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PullBtrcRouterLogs extends Command
{
    protected $signature = 'btrc:pull-router-logs {--router= : Pull one router ID only} {--limit=200 : Maximum logs per router}';

    protected $description = 'Pull MikroTik /log rows through API and save them into BTRC reports';

    public function handle(BtrcLogStorage $storage): int
    {
        @set_time_limit(300);
        $storage->ensureSchema();
        $this->ensurePullStateTable();

        $limit = max(1, (int) $this->option('limit'));
        $routers = Router::withoutGlobalScopes()
            ->when($this->option('router'), fn ($query) => $query->where('id', $this->option('router')))
            ->orderBy('id')
            ->get();

        if ($routers->isEmpty()) {
            $this->warn('No routers found.');

            return self::SUCCESS;
        }

        $totalSaved = 0;

        foreach ($routers as $router) {
            $this->line("Pulling logs from {$router->name} ({$router->ip_address}:{$router->api_port})...");

            $mt = new MikrotikService;
            if (! $mt->connect($router->ip_address, $router->username, $router->password, (int) $router->api_port)) {
                $this->error('  Connection failed.');

                continue;
            }

            $rows = $mt->comm('/log/print') ?: [];
            $mt->disconnect();

            $rows = array_slice(array_reverse($rows), 0, $limit);
            $saved = 0;

            foreach ($rows as $row) {
                $message = trim(($row['topics'] ?? 'log').' '.($row['message'] ?? ''));
                if ($message === '' || $message === 'log') {
                    continue;
                }

                $hash = sha1($router->id.'|'.($row['time'] ?? '').'|'.$message);
                if (DB::table('btrc_log_pull_states')->where('hash', $hash)->exists()) {
                    continue;
                }

                $storage->storeSyslog($router, $router->ip_address, $message);
                DB::table('btrc_log_pull_states')->insert([
                    'router_id' => $router->id,
                    'hash' => $hash,
                    'created_at' => now(),
                ]);

                $saved++;
            }

            $totalSaved += $saved;
            $this->info("  Saved {$saved} new log rows.");
        }

        $this->info("BTRC API log pull completed. Total saved: {$totalSaved}");

        return self::SUCCESS;
    }

    private function ensurePullStateTable(): void
    {
        if (Schema::hasTable('btrc_log_pull_states')) {
            return;
        }

        Schema::create('btrc_log_pull_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('router_id');
            $table->string('hash', 64)->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['router_id', 'created_at']);
        });
    }
}
