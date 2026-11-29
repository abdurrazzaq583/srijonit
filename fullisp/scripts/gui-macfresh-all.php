<?php
require "C:/xampp/htdocs/fullisp/vendor/autoload.php";
$app = require "C:/xampp/htdocs/fullisp/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Client;
use App\Models\Router;
use App\Services\ClientDisconnectService;
use App\Services\RadiusDeviceService;
use App\Services\MikroTikService;
use Illuminate\Support\Facades\DB;

// Every client with a live RADIUS accounting session (matched by username or
// by the bound MAC) gets its device lock released.
$names = DB::table('radacct')
    ->whereNull('acctstoptime')
    ->pluck('username')
    ->filter()
    ->unique()
    ->values();

$clients = Client::query()
    ->where(function ($q) use ($names) {
        $q->whereIn('username', $names)->orWhereIn('mac_address', $names);
    })
    ->get();

$disc = app(ClientDisconnectService::class);
$dev = app(RadiusDeviceService::class);
$n = 0;

foreach ($clients as $client) {
    $disc->disconnect($client, 'refresh', block: false);
    $dev->unbind($client);
    $n++;
}

// Also drop the live sessions on every online router, so a MAC-fresh takes
// effect now instead of when the router happens to end the session.
foreach (Router::where('status', 'online')->get() as $r) {
    $srv = app(MikroTikService::class);
    if (empty($r->username)) { $r->username = 'admin'; }
    if (empty($r->password)) { $r->password = ''; }
    $srv->connect($r);
    $srv->kickAllUsers();
}

echo "OK".$n;
