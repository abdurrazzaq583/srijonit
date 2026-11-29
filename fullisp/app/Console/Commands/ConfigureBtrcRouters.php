<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikrotikService;
use Illuminate\Console\Command;

class ConfigureBtrcRouters extends Command
{
    protected $signature = 'btrc:configure-routers {--router= : Configure one router ID only} {--host= : Log server host/IP} {--port= : Syslog UDP port}';

    protected $description = 'Configure MikroTik routers to send BTRC syslog to this server';

    public function handle(): int
    {
        $host = $this->option('host') ?: parse_url(config('app.url'), PHP_URL_HOST);
        $port = (int) ($this->option('port') ?: config('mikrotik.syslog_port', 514));

        if (! $host || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $this->error('APP_URL must be reachable from MikroTik. Example: http://192.168.1.104:8000');

            return self::FAILURE;
        }

        $routers = Router::withoutGlobalScopes()
            ->when($this->option('router'), fn ($query) => $query->where('id', $this->option('router')))
            ->orderBy('id')
            ->get();

        if ($routers->isEmpty()) {
            $this->warn('No routers found.');

            return self::SUCCESS;
        }

        foreach ($routers as $router) {
            $this->line("Configuring {$router->name} ({$router->ip_address})...");
            $mt = new MikrotikService;

            if (! $mt->connect($router->ip_address, $router->username, $router->password, (int) $router->api_port)) {
                $this->error("Failed to connect {$router->name}.");

                continue;
            }

            $results = $mt->configureRemoteSyslog($host, $port);
            $mt->disconnect();

            foreach ($results as $key => $result) {
                $this->line("  {$key}: {$result}");
            }
        }

        $this->info("Done. Log server target: {$host}:{$port}");

        return self::SUCCESS;
    }
}
