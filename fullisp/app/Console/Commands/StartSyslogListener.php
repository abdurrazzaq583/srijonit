<?php

namespace App\Console\Commands;

use App\Services\BtrcLogStorage;
use App\Services\Logs\SyslogIngestionService;
use Illuminate\Console\Command;

/**
 * Resident syslog collector.
 *
 * UDP 514 is always opened; TCP can be enabled with --tcp-port (RouterOS
 * "remote" logging over TCP). Both feed the same ingestion service, which
 * mirrors BTRC activity and batch-writes CGNAT rows to ClickHouse/MySQL.
 */
class StartSyslogListener extends Command
{
    protected $signature = 'log:start
        {--port= : UDP syslog port (default 514)}
        {--tcp-port= : Also listen for syslog over TCP on this port}
        {--once : Receive one packet then stop}
        {--flush= : Flush the NAT batch every N packets}';

    protected $description = 'Start the MikroTik syslog collector (UDP and optional TCP 514)';

    public function handle(BtrcLogStorage $btrc, SyslogIngestionService $ingestion): int
    {
        $port = (int) ($this->option('port') ?: config('monitoring.syslog.port', 514));
        $tcpPort = (int) ($this->option('tcp-port') ?: config('monitoring.syslog.tcp_port', 0));

        $btrc->ensureSchema();

        $servers = [];
        $udp = @stream_socket_server("udp://0.0.0.0:{$port}", $errno, $errstr, STREAM_SERVER_BIND);

        if (! $udp) {
            $this->error("Could not bind UDP port {$port}: {$errstr} ({$errno})");
            $this->line('On Linux, grant the capability once: sudo setcap cap_net_bind_service=+ep $(which php)');
            $this->line('Or run on a high port and forward with: iptables -t nat -A PREROUTING -p udp --dport 514 -j REDIRECT --to-port 5514');

            return self::FAILURE;
        }

        stream_set_blocking($udp, false);
        $servers['udp'] = $udp;
        $this->info("Syslog collector running on UDP {$port}.");

        if ($tcpPort > 0) {
            $tcp = @stream_socket_server(
                "tcp://0.0.0.0:{$tcpPort}",
                $errno,
                $errstr,
                STREAM_SERVER_BIND | STREAM_SERVER_LISTEN
            );

            if ($tcp) {
                stream_set_blocking($tcp, false);
                $servers['tcp'] = $tcp;
                $this->info("Syslog collector running on TCP {$tcpPort}.");
            } else {
                $this->warn("Could not bind TCP port {$tcpPort}: {$errstr} ({$errno}) — continuing with UDP only.");
            }
        }

        $this->line('Keep this command running under supervisor/systemd. Press Ctrl+C to stop.');

        $flushEvery = max(1, (int) ($this->option('flush') ?: config('monitoring.syslog.batch_size', 200)));
        $received = 0;

        while (true) {
            $read = array_values($servers);
            $write = $except = null;

            // Short select timeout so the buffered NAT batch is never held
            // longer than the configured flush window.
            $ready = @stream_select($read, $write, $except, 1);

            if ($ready === false) {
                usleep(200_000);
            }

            foreach ($read as $server) {
                $isUdp = $server === $servers['udp'];

                if ($isUdp) {
                    $data = @stream_socket_recvfrom($server, 65535, 0, $remoteAddress);

                    if ($data === false || $data === '') {
                        continue;
                    }

                    $this->consume($ingestion, $data, $this->extractIp((string) $remoteAddress));
                    $received++;
                } else {
                    $connection = @stream_socket_accept($server, 0);

                    if (! $connection) {
                        continue;
                    }

                    stream_set_timeout($connection, 2);
                    $remoteAddress = (string) stream_socket_get_name($connection, true);

                    while (! feof($connection)) {
                        $line = stream_get_line($connection, 65535, "\n");

                        if ($line === false || $line === '') {
                            break;
                        }

                        $this->consume($ingestion, rtrim($line, "\r"), $this->extractIp($remoteAddress));
                        $received++;

                        if ($this->option('once')) {
                            break;
                        }
                    }

                    fclose($connection);
                }

                if ($this->option('once') && $received > 0) {
                    $ingestion->flush();
                    $this->close($servers);

                    return self::SUCCESS;
                }
            }

            $ingestion->maybeFlush();

            if ($received > 0 && $received % $flushEvery === 0) {
                $ingestion->flush();
            }
        }
    }

    private function consume(SyslogIngestionService $ingestion, string $data, string $routerIp): void
    {
        try {
            $result = $ingestion->ingest($data, $routerIp);
        } catch (\Throwable $e) {
            $this->warn("Failed to ingest log from {$routerIp}: ".$e->getMessage());

            return;
        }

        $type = strtoupper((string) $result['event_type']);
        $this->line("Stored {$type} log from {$routerIp}".($result['nat'] ? ' (NAT)' : ''));
    }

    private function close(array $servers): void
    {
        foreach ($servers as $server) {
            if (is_resource($server)) {
                fclose($server);
            }
        }
    }

    private function extractIp(string $remoteAddress): string
    {
        if (str_starts_with($remoteAddress, '[')) {
            return trim(strstr($remoteAddress, ']', true), '[]');
        }

        return explode(':', $remoteAddress)[0];
    }
}
