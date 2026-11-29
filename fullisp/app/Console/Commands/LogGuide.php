<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class LogGuide extends Command
{
    protected $signature = 'log:guide {--server= : Public IP/hostname of this log server}';

    protected $description = 'Print the MikroTik CLI needed to forward syslog, NAT and SNMP to this log server';

    public function handle(): int
    {
        $server = (string) ($this->option('server') ?: (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'LOG_SERVER_IP'));
        $port = (int) config('monitoring.syslog.port', 514);
        $tcpPort = (int) config('monitoring.syslog.tcp_port', 0);

        $this->info('MikroTik CLI — replace PUBLIC_IP / RADIUS_SERVER_IP with your real values.');
        $this->newLine();

        $this->line('1) Syslog to this server ('.$server.':'.$port.' UDP)');
        $this->line('/system logging action');
        $this->line('add name=isp-log-server target=remote remote='.$server.' remote-port='.$port);
        $this->line('/system logging');
        foreach (['firewall', 'info', 'error', 'warning', 'ppp', 'account'] as $topic) {
            $this->line('add topics='.$topic.' action=isp-log-server');
        }
        if ($tcpPort > 0) {
            $this->line('# TCP listener is enabled on port '.$tcpPort.' — use action target=remote with the same port over TCP where supported.');
        }

        $this->newLine();
        $this->line('2) CGNAT translation logging (required for BTRC tracing)');
        $this->line('/ip firewall nat');
        $this->line('add chain=srcnat action=masquerade out-interface=WAN log=yes log-prefix="BTRC-NAT"');

        $this->newLine();
        $this->line('3) Optional DNS logging');
        $this->line('/system logging add topics=dns action=isp-log-server');
        $this->line('/ip firewall nat add chain=dstnat protocol=udp dst-port=53 action=redirect to-ports=53 log=yes log-prefix="BTRC-DNS"');

        $this->newLine();
        $this->line('4) SNMP read-only for traffic graphs');
        $this->line('/snmp set enabled=yes');
        $this->line('/snmp community add name=isp-monitor addresses='.$server.'/32 read-access=yes write-access=no');

        $this->newLine();
        $this->line('5) RADIUS accounting (5 minute interim updates)');
        $this->line('/radius set enabled=yes');
        $this->line('add service=ppp address=RADIUS_SERVER_IP secret=RADIUS_SECRET');
        $this->line('/ppp aaa set accounting=yes interim-update=5m');

        $this->newLine();
        $this->info('On this server keep running:');
        $this->line('  php artisan log:start'.($tcpPort > 0 ? ' --tcp-port='.$tcpPort : ''));
        $this->line('  php artisan snmp:poll --loop=30');
        $this->line('  php artisan schedule:work');
        $this->line('Full guide: /admin/pppoe/log-server/guide');

        return self::SUCCESS;
    }
}
