<?php
$base = 'C:\\xampp\\htdocs\\vpn master';
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\RouterosService;

$svc = new RouterosService();
echo "=== CONNECT vpn.torongo.app:50001 (admin) ===\n";
if (! $svc->connect('vpn.torongo.app', 50001, 'admin', '123')) {
    echo "CONNECT FAILED\n";
    exit(1);
}
echo "CONNECTED OK\n\n";

function dump(string $label, array $rows, array $keys): void
{
    echo "--- {$label} ---\n";
    if ($rows === []) {
        echo "(empty)\n\n";
        return;
    }
    foreach ($rows as $r) {
        $out = [];
        foreach ($keys as $k) {
            if (isset($r[$k]) && $r[$k] !== '') {
                $out[] = "{$k}={$r[$k]}";
            }
        }
        echo ($out ? implode('  ', $out) : json_encode($r))."\n";
    }
    echo "\n";
}

dump('identity', $svc->print('/system/identity'), ['name']);
dump('cloud/public-ip', $svc->print('/ip/cloud'), ['public-address', 'enabled', 'status']);
dump('radius', $svc->print('/radius'), ['name', 'address', 'service', 'secret', 'authentication-port', 'accounting-port', 'timeout', 'disabled', 'comment']);
dump('radius incoming (CoA)', $svc->print('/radius/incoming'), ['accept', 'port']);
dump('ppp aaa', $svc->print('/ppp/aaa'), ['use-radius', 'accounting', 'interim-update', 'authentication', 'disable-radius-error']);
dump('hotspot profile', $svc->print('/ip/hotspot/profile'), ['name', 'use-radius', 'radius-accounting', 'radius-interim-update', 'radius-mode', 'login-by']);
dump('ip address', $svc->print('/ip/address'), ['address', 'interface', 'network']);
dump('dns', $svc->print('/ip/dns'), ['servers', 'primary-dns', 'secondary-dns', 'allow-remote-requests']);

$routes = $svc->print('/ip/route');
$def = array_values(array_filter($routes, fn ($r) => ($r['dst-address'] ?? '') === '0.0.0.0/0'));
dump('default routes', $def, ['dst-address', 'gateway', 'check-gateway', 'distance', 'scope', 'immediate-gw', 'active']);

$ifs = $svc->print('/interface');
dump('interfaces', array_values(array_filter($ifs, fn ($r) => ($r['disabled'] ?? '') !== 'true')), ['name', 'type', 'running', 'comment']);

$rules = $svc->print('/ip/firewall/filter');
$input = array_values(array_filter($rules, fn ($r) => ($r['chain'] ?? '') === 'input'));
echo "--- firewall filter INPUT (total ".count($input).") ---\n";
foreach ($input as $r) {
    $line = 'action='.($r['action'] ?? '?').' protocol='.($r['protocol'] ?? '-').' dst-port='.($r['dst-port'] ?? '-').' src-address='.($r['src-address'] ?? '-').' disabled='.($r['disabled'] ?? '-');
    if (isset($r['comment']) && $r['comment'] !== '') {
        $line .= ' comment='.$r['comment'];
    }
    echo $line."\n";
}
echo "\n";

$radiusLogs = array_values(array_filter($svc->print('/log'), fn ($r) => stripos(($r['topics'] ?? '').' '.($r['message'] ?? ''), 'radius') !== false || stripos($r['message'] ?? '', 'hotspot') !== false));
$radiusLogs = array_slice($radiusLogs, -20);
echo "--- last radius/hotspot logs (".count($radiusLogs).") ---\n";
foreach ($radiusLogs as $r) {
    echo ($r['time'] ?? '?').' ['.($r['topics'] ?? '').'] '.($r['message'] ?? '')."\n";
}
echo "\n";

echo "--- ping 3.104.78.238 (radius) x3 ---\n";
$ping = $svc->comm('/ping', ['=address=3.104.78.238', '=count=3']);
if (is_array($ping)) {
    foreach ($ping as $p) {
        echo json_encode($p)."\n";
    }
} else {
    echo "(no response / timeout)\n";
}
echo "\n";

echo "--- traceroute 3.104.78.238 (max 10 hops) ---\n";
$tr = $svc->comm('/tool/traceroute', ['=address=3.104.78.238', '=count=1']);
if (is_array($tr)) {
    foreach ($tr as $h) {
        echo json_encode($h)."\n";
    }
} else {
    echo "(timeout/no result)\n";
}

$svc->disconnect();
echo "\nDONE\n";
