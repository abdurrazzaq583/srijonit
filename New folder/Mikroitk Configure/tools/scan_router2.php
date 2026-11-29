<?php
declare(strict_types=1);

use Mikroitk\RouterOsClient;
use Throwable;

require __DIR__ . '/../src/RouterOsClient.php';

function dumpRow(array $r): void
{
    $p = [];
    foreach ($r as $k => $v) {
        if ($v === null || $v === '' || $v === []) continue;
        $p[] = $k . '=' . (is_scalar($v) ? (string) $v : (string) json_encode($v));
    }
    echo '  ' . implode('  ', $p) . "\n";
}

function scan(string $label, string $host, int $port, string $u, string $p): void
{
    echo "\n" . str_repeat('=', 76) . "\n$label  [$host:$port]\n" . str_repeat('=', 76) . "\n";
    try {
        $c = new RouterOsClient($host, $u, $p, $port, false, 25.0);
        $c->connect();
        echo "CONNECT OK\n";

        echo "\n-- /ip/hotspot/profile  (login-by policy — mac auto-login) --\n";
        $r = $c->command('/ip/hotspot/profile/print');
        if ($r === []) echo "  (empty)\n";
        foreach ($r as $x) dumpRow($x);

        echo "\n-- /ip/hotspot/user/profile  (speed package → add-mac-cookie auto-login) --\n";
        $r = $c->command('/ip/hotspot/user/profile/print');
        if ($r === []) echo "  (empty)\n";
        foreach ($r as $x) dumpRow($x);

        echo "\n-- /ip/hotspot/server  (server → profile binding) --\n";
        $r = $c->command('/ip/hotspot/print');
        if ($r === []) echo "  (empty)\n";
        foreach ($r as $x) dumpRow($x);

        echo "\n-- /ip/hotspot/user  (সাম্প্রতিক ৮ user — add-mac-cookie flag) --\n";
        $r = $c->command('/ip/hotspot/user/print');
        if ($r === []) echo "  (empty)\n";
        foreach (array_slice($r, -8) as $x) dumpRow($x);

        echo "\n-- /ip/hotspot/walled-garden  (pre-login allow) --\n";
        $r = $c->command('/ip/hotspot/walled-garden/print');
        if ($r === []) echo "  (empty)\n";
        foreach ($r as $x) dumpRow($x);

        $c->close();
    } catch (Throwable $e) {
        echo "CONNECT FAIL: {$e->getMessage()}\n";
    }
}

// MIKROTIK-2 = software-configured (user-এর PC-এ 192.168.56.2:8728)
scan('MIKROTIK-2  (software-configured — AUTO-LOGIN FAILS)', '192.168.56.2', 8728, 'admin', '123');

echo "\nDONE\n";
