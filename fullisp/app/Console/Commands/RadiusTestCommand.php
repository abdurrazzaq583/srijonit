<?php

namespace App\Console\Commands;

use App\Services\RadiusService;
use Illuminate\Console\Command;

/**
 * End-to-end check against a live FreeRADIUS daemon.
 *
 * The unit tests prove the packets are well formed, but only a real daemon
 * proves the `sql` module is reading the same `radcheck` attribute this app
 * writes. That is the one thing that cannot be verified offline, so it gets a
 * command of its own.
 */
class RadiusTestCommand extends Command
{
    protected $signature = 'radius:test
        {username : A username that exists in radcheck}
        {--password= : The password to test; prompted for when omitted}
        {--server= : Override RADIUS_SERVER}
        {--secret= : Override RADIUS_SECRET}
        {--port= : Override the auth port}';

    protected $description = 'Authenticate against the configured FreeRADIUS server and report what it returns';

    public function handle(RadiusService $radius): int
    {
        if ($this->option('server')) {
            config(['radius.server' => $this->option('server')]);
        }

        if ($this->option('secret')) {
            config(['radius.secret' => $this->option('secret')]);
        }

        if ($this->option('port')) {
            config(['radius.auth_port' => (int) $this->option('port')]);
        }

        config(['radius.enabled' => true]);

        // The service reads config in its constructor, so build a fresh one.
        $radius = new RadiusService;

        $this->components->twoColumnDetail('PHP sockets extension', $radius->isSupported() ? 'loaded' : 'MISSING');

        if (! $radius->isSupported()) {
            $this->components->error('Enable extension=sockets in php.ini and restart Apache, then retry.');

            return self::FAILURE;
        }

        if ($problem = $radius->configurationProblem()) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        $username = (string) $this->argument('username');
        $password = (string) ($this->option('password') ?: $this->secret('RADIUS test password'));

        $this->components->twoColumnDetail('Server', config('radius.server').':'.config('radius.auth_port'));
        $this->components->twoColumnDetail('Secret', 'set ('.strlen((string) config('radius.secret')).' chars)');
        $this->components->twoColumnDetail('Password attribute', (string) config('radius.password_attribute'));
        $this->components->twoColumnDetail('Username', $username);
        $this->newLine();

        $start = microtime(true);
        $accepted = $radius->authenticate($username, $password);
        $elapsed = round((microtime(true) - $start) * 1000);

        if ($accepted) {
            $this->components->info("Access-Accept for {$username} in {$elapsed}ms.");

            return self::SUCCESS;
        }

        $this->components->error("No Access-Accept for {$username} after {$elapsed}ms.");

        $this->newLine();
        $this->components->warn('Work through these in order:');
        $this->newLine();

        foreach ([
            'Is the daemon running and listening on '.config('radius.auth_port').'?',
            'Does RADIUS_SECRET match the client secret in clients.conf exactly?',
            'Is the password attribute set to '.config('radius.password_attribute')
                .'? FreeRADIUS hashes the presented password and compares it against the stored crypt hash.',
            'Does the password stored in radcheck correspond to the password you typed?',
            'Is mods-available/sql configured to read this database, and is authorize in the virtual server?',
            'Is this client IP listed for the NAS in clients.conf?',
            'Can this host reach the daemon at all? Under WSL2 the app cannot use localhost; it must address the VM directly.',
        ] as $hint) {
            $this->line('  - '.$hint);
        }

        $this->newLine();
        $this->line('The log will say which check failed:');
        $this->line('  tail -n 20 storage/logs/laravel.log');

        return self::FAILURE;
    }
}
