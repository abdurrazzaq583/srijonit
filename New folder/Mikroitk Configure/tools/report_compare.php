<?php
declare(strict_types=1);

use Mikroitk\RouterOsClient;
use Throwable;

require __DIR__ . '/../src/RouterOsClient.php';

function listRows(RouterOsClient $c, string $cmd): array
{
    try { return $c->command($cmd . '/print'); }
    catch (Throwable $e) { echo "    ERR {$e->getMessage()}\n"; return []; }
}

function dump(array $row): void
{
    $parts = [];
    foreach ($row as $k => $v) {
        if ($v === null || $v === [] || $v === '') continue;
        $parts[] = $k . '=' . (is_scalar($v) ? (string) $v : json_encode($v));
    }
    echo '  ' . implode('  ', $parts) . "\n";
}

function section(string $title, RouterOsClient $c, string $cmd): void
{
    echo "\n-- $title --\n";
    $rows = listRows($c, $cmd);
    if ($rows === []) { echo "  (empty)\n"; return; }
    foreach ($rows as $row) dump($row);
}

function inspect(string $label, string $host, string $user, string $pass, int $port): void
{
    echo "\n" . str_repeat('=', 76) . "\n$label  [$host:$port]\n" . str_repeat('=', 76) . "\n";
    try {
        $c = new RouterOsClient($host, $user, $pass, $port, false, 15.0);
        $c->connect();
        echo "CONNECT OK\n";

        section('/ip/hotspot/profile  (server-profile → login-by policy)', $c, '/ip/hotspot/profile');
        section('/ip/hotspot/user/profile  (speed-package → add-mac-cookie auto-login flag)', $c, '/ip/hotspot/user/profile');
        section('/ip/hotspot/user  (সাম্প্রতিক ৫ user — add-mac-cookie flag)', $c, '/ip/hotspot/user');

        $c->close();
    } catch (Throwable $e) {
        echo "CONNECT FAIL: {$e->getMessage()}\n";
    }
}

inspect('ROUTER-1  (engineer — AUTO-LOGIN WORKS)', 'serverbd.mhmsoftvpn.com', 'admin', '123', 55097);
inspect('ROUTER-2  (software-configured — AUTO-LOGIN FAILS)', '192.168.56.2', 'admin', '123', 8728);

echo "\nDONE\n";
