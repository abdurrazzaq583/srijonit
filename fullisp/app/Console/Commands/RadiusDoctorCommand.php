<?php

namespace App\Console\Commands;

use App\Models\SuperSetting;
use App\Services\RadiusConfig;
use App\Services\RadiusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pre-flight diagnostics for a FreeRADIUS deployment.
 *
 * `radius:test` answers "does this username authenticate". This answers "if it
 * does not, which of the five moving parts is at fault", so a failed login on
 * production is diagnosable without reading the source.
 */
class RadiusDoctorCommand extends Command
{
    protected $signature = 'radius:doctor';

    protected $description = 'Report every RADIUS prerequisite and which one is broken';

    private int $problems = 0;

    public function handle(): int
    {
        $this->components->info('RADIUS pre-flight');

        $this->checkSockets();
        $this->checkConfiguration();
        $this->checkSettingSources();
        $this->checkDatabase();
        $this->checkSubscribers();
        $this->checkPasswordStorage();

        $this->newLine();

        if ($this->problems > 0) {
            $this->components->error("{$this->problems} problem(s) found; RADIUS logins will fail until they are fixed.");

            return self::FAILURE;
        }

        $this->components->info('All RADIUS prerequisites look satisfied.');

        return self::SUCCESS;
    }

    private function problem(string $message): void
    {
        $this->problems++;
        $this->components->twoColumnDetail('<fg=red>problem</>', $message);
    }

    private function ok(string $label, string $value): void
    {
        $this->components->twoColumnDetail($label, $value);
    }

    private function checkSockets(): void
    {
        $service = new RadiusService;

        if ($service->isSupported()) {
            $this->ok('PHP sockets extension', 'loaded');

            return;
        }

        $this->problem('sockets extension is missing; enable extension=sockets in php.ini and restart Apache');
    }

    private function checkConfiguration(): void
    {
        $service = new RadiusService;

        if ($problem = $service->configurationProblem()) {
            $this->problem($problem);

            return;
        }

        $this->ok('RADIUS enabled', 'yes');
        $this->ok('Server', $service->server().':'.$service->authPort().' (accounting '.$service->acctPort().')');
        $this->ok('Shared secret', 'set ('.strlen($service->secret()).' chars)');
        $this->ok('Password attribute', (string) config('radius.password_attribute'));
    }

    /**
     * A Super Admin value silently overriding `.env` is the easiest mistake to
     * make here, so it is called out even when it is working.
     */
    private function checkSettingSources(): void
    {
        $overrides = [];

        foreach (['radius_host', 'radius_secret', 'radius_shared_secret'] as $key) {
            try {
                $stored = SuperSetting::get($key);
            } catch (Throwable) {
                return;
            }

            if (is_string($stored) && $stored !== '') {
                $overrides[] = $key;
            }
        }

        if ($overrides === []) {
            $this->ok('Settings source', '.env');

            return;
        }

        $this->ok('Settings source', 'Super Admin ('.implode(', ', $overrides).')');

        $envServer = (string) config('radius.server');
        $envSecret = (string) config('radius.secret');

        if ($envServer !== '' && $envServer !== RadiusConfig::get('server')) {
            $this->problem("RADIUS_SERVER in .env is '{$envServer}' but the Super Admin setting overrides it to '".RadiusConfig::get('server')."'");
        }

        if ($envSecret !== '' && $envSecret !== RadiusConfig::get('secret')) {
            $this->problem('RADIUS_SECRET in .env differs from the Super Admin shared secret; the Super Admin value is the one used');
        }
    }

    private function checkDatabase(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->problem('database unreachable: '.$e->getMessage());

            return;
        }

        $this->ok('Database', DB::connection()->getDatabaseName());

        foreach (['radcheck', 'radusergroup', 'radgroupreply'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->problem("table '{$table}' is missing; run php artisan migrate");
            }
        }
    }

    private function checkSubscribers(): void
    {
        try {
            if (! Schema::hasTable('radcheck')) {
                return;
            }

            $total = DB::table('radcheck')->distinct()->count('username');

            if ($total === 0) {
                $this->problem('radcheck is empty; run php artisan radius:sync to grant subscribers');
            } else {
                $this->ok('radcheck rows', (string) $total);
            }

            $orphans = DB::table('radcheck')
                ->leftJoin('radusergroup', 'radusergroup.username', '=', 'radcheck.username')
                ->whereNull('radusergroup.groupname')
                ->count();

            if ($orphans > 0) {
                $this->problem("{$orphans} radcheck user(s) have no group, so the reply carries no limits or session timeout");
            }
        } catch (Throwable $e) {
            $this->problem('could not read the FreeRADIUS tables: '.$e->getMessage());
        }
    }

    private function checkPasswordStorage(): void
    {
        $attribute = (string) config('radius.password_attribute', 'Crypt-Password');

        try {
            if (! Schema::hasTable('radcheck')) {
                return;
            }

            // Auth-Type := Reject rows are the reversible "blocked" flag, not a
            // malformed credential, so they are excluded from both checks.
            $wrongAttribute = DB::table('radcheck')
                ->where('attribute', '!=', $attribute)
                ->where('attribute', '!=', 'Auth-Type')
                ->count();

            if ($wrongAttribute > 0) {
                $this->problem("{$wrongAttribute} row(s) use an attribute other than '{$attribute}'; FreeRADIUS will not compare those passwords");
            }

            $notCrypt = $attribute === 'Crypt-Password'
                ? DB::table('radcheck')->where('attribute', $attribute)->whereNot('value', 'like', '$6$%')->count()
                : 0;

            if ($notCrypt > 0) {
                $this->problem("{$notCrypt} row(s) are not SHA-512 crypt values");
            }

            if ($attribute === 'Cleartext-Password') {
                $this->components->twoColumnDetail('<fg=yellow>warning</>', 'Cleartext-Password stores subscriber passwords in plain text');
                $this->problems++;
            }
        } catch (Throwable $e) {
            $this->problem('could not check password storage: '.$e->getMessage());
        }
    }
}
