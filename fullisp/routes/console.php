<?php

use App\Services\HotspotService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(HotspotService::class)->checkExpiredUsers())->everyMinute();

Schedule::command('radius:sync')->everyFiveMinutes()->withoutOverlapping(10);

Schedule::command('radius:sync-packages')->everyFiveMinutes()->withoutOverlapping(10);

Schedule::command('radius:sync-macs')->everyMinute()->withoutOverlapping(5);

// PPPoE is provisioned when the user is created, but a row edited or deleted
// outside the panel would otherwise keep working, so it is reconciled here too.
Schedule::command('radius:sync-pppoe')->everyFiveMinutes()->withoutOverlapping(10);

// A Fix client's 30-day term only starts once they actually connect to the
// AP for the first time, so this must watch for new logins every minute.
Schedule::command('billing:arm-expiry')->everyMinute()->withoutOverlapping(5);

Schedule::command('billing:hotspot-invoices')->dailyAt('09:00')->withoutOverlapping(30);

Schedule::command('billing:hotspot-reminders')->dailyAt('09:10')->withoutOverlapping(30);

// Network monitor: every device/link/session probe, and the UP/DOWN Telegram
// alerts that go with it. Every minute is the closest this stack gets to
// "instant" without a resident queue worker.
Schedule::command('network:monitor')->everyMinute()->withoutOverlapping(5);

// SNMP traffic / health polling. Laravel's scheduler has a one-minute floor;
// for 10-30 second resolution run `php artisan snmp:poll --loop=30` under
// supervisor instead (see the log-server guide).
Schedule::command('snmp:poll')->everyMinute()->withoutOverlapping(2);

// Mirror FreeRADIUS accounting octets into pppoe_actives for the PPPoE pages.
Schedule::command('radius:accounting-sync')->everyFiveMinutes()->withoutOverlapping(5);

// Enforce the NAT / traffic retention windows on the MySQL fallback tables.
Schedule::command('logs:prune')->dailyAt('03:30')->withoutOverlapping(30);
