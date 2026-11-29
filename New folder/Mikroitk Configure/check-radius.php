<?php

declare(strict_types=1);

/**
 * Read-only MikroTik RADIUS doctor.
 *
 * Prints why Hotspot logins are still going to the local database instead of
 * the billing server. It only runs print/monitor/ping commands and never
 * changes a single setting, so it is safe to run on a live router.
 *
 * Usage:  C:\xampp\php\php.exe check-radius.php <router-ip> <user> <password> [api-port]
 *
 * Credentials stay on this machine. Nothing is sent anywhere except the router.
 */

require __DIR__ . '/src/RouterOsClient.php';

use Mikroitk\RouterOsClient;

const RADIUS_PORTS = ['1812', '1813', '1700'];

$host = $argv[1] ?? '';
$user = $argv[2] ?? '';
$pass = $argv[3] ?? '';
$port = isset($argv[4]) ? (int) $argv[4] : 8728;

if ($host === '' || $user === '') {
    fwrite(STDERR, "Usage: php check-radius.php <router-ip> <user> <password> [api-port=8728]\n");
    exit(2);
}

$problems = [];
$notes = [];

function line(string $text = ''): void
{
    echo $text . "\n";
}

function head(string $text): void
{
    line();
    line('== ' . $text . ' ' . str_repeat('=', max(0, 58 - strlen($text))));
}

function good(string $text): void
{
    line('  [ok]    ' . $text);
}

function warn(string $text): void
{
    line('  [warn]  ' . $text);
}

function bad(string $text): void
{
    line('  [FAIL]  ' . $text);
}

function isTrue(mixed $value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    return in_array(strtolower(trim((string) $value)), ['yes', 'true', '1', 'on'], true);
}

function tryCommand(RouterOsClient $router, string $command, array $attributes = []): array
{
    try {
        return $router->command($command, $attributes);
    } catch (Throwable $error) {
        return [['__error' => $error->getMessage()]];
    }
}

$router = new RouterOsClient($host, $user, $pass, $port);

head('ROUTER');
try {
    $router->connect();
} catch (Throwable $error) {
    line('  Router connect ব্যর্থ: ' . $error->getMessage());
    line();
    line('  সম্ভাব্য কারণ:');
    line('   - WinBox-এর IP -> Services খুলে আছে কি না দেখুন (API service enabled=no হলে চালু করুন)');
    line('   - Windows Firewall বা antivirus API port block করছে কি না');
    line('   - আপনি router-এর সঠিক subnet-এ আছেন কি না');
    exit(2);
}

$identity = tryCommand($router, '/system/identity/print');
$resource = tryCommand($router, '/system/resource/print');
line('  Identity : ' . ($identity[0]['name'] ?? '?'));
line('  Model    : ' . ($resource[0]['board-name'] ?? '?') . '   RouterOS ' . ($resource[0]['version'] ?? '?'));

/* ------------------------------------------------------------------ */
head('STEP 1 - /radius  (billing server entry)');
$servers = tryCommand($router, '/radius/print');
$hotspotServers = array_values(array_filter($servers, static function (array $row): bool {
    if (isTrue($row['disabled'] ?? false)) {
        return false;
    }
    return in_array('hotspot', array_map('trim', explode(',', (string) ($row['service'] ?? ''))), true);
}));

if ($servers === []) {
    bad('কোনো Radius server নেই। এটাই আপনার সমস্যা: Hotspot কিছুই জানে না billing server কোথায়।');
    line('           Fix: /radius add address=<BILLING_IP> secret=<SECRET> service=hotspot');
    $problems[] = 'Radius server entry নেই';
} elseif ($hotspotServers === []) {
    bad(count($servers) . 'টি entry আছে, কিন্তু কোনোটাতেই service=hotspot নেই।');
    line('           Hotspot শুধু service=hotspot entry-ই ব্যবহার করে।');
    line('           Fix: /radius set [find address=<IP>] service=hotspot');
    $problems[] = 'service=hotspot নেই';
} else {
    foreach ($hotspotServers as $row) {
        good(sprintf(
            '%s  secret=%s  auth=%s acct=%s timeout=%s',
            $row['address'] ?? '?',
            isset($row['secret']) && $row['secret'] !== '' ? str_repeat('*', min(strlen($row['secret']), 8)) : 'EMPTY',
            $row['authentication-port'] ?? '1812',
            $row['accounting-port'] ?? '1813',
            $row['timeout'] ?? 'default',
        ));
    }
}

/* ------------------------------------------------------------------ */
head('STEP 2 - /ip hotspot profile  (use-radius)');
$profiles = tryCommand($router, '/ip/hotspot/profile/print');
$radiusOn = [];
foreach ($profiles as $row) {
    $on = isTrue($row['use-radius'] ?? false);
    if ($on) {
        $radiusOn[] = $row['name'];
    }
    line(sprintf(
        '  %-22s use-radius=%-4s accounting=%-4s interim=%s',
        $row['name'] ?? '?',
        $on ? 'yes' : 'no',
        isTrue($row['radius-accounting'] ?? false) ? 'yes' : 'no',
        $row['radius-interim-update'] ?? '-',
    ));
}
if ($radiusOn === []) {
    bad('কোনো Hotspot profile-এ use-radius=yes নেই => login লোকাল database-এই হবে।');
    line('           Fix: /ip hotspot profile set [find name=default] use-radius=yes radius-accounting=yes');
    $problems[] = 'কোনো profile-এ use-radius=yes নেই';
} else {
    good('use-radius=yes আছে: ' . implode(', ', $radiusOn));
}

/* ------------------------------------------------------------------ */
head('STEP 3 - /ip hotspot server  (কোন profile আসলে ব্যবহার হচ্ছে)');
$serversInUse = tryCommand($router, '/ip/hotspot/server/print');
$linked = [];
if ($serversInUse === []) {
    warn('কোনো Hotspot server নেই।');
    line('          (নতুন router-এ hotspot server না থাকলে captive portal-ই চালু হবে না)');
    $notes[] = 'Hotspot server নেই';
} else {
    foreach ($serversInUse as $row) {
        $profileName = $row['profile'] ?? 'default';
        $disabled = isTrue($row['disabled'] ?? false);
        $hasRadius = in_array($profileName, $radiusOn, true);
        if ($hasRadius && !$disabled) {
            $linked[] = $row['name'] ?? $profileName;
        }
        line(sprintf(
            '  %-16s interface=%-12s profile=%-16s disabled=%-4s radius=%s',
            $row['name'] ?? '?',
            $row['interface'] ?? '?',
            $profileName,
            $disabled ? 'yes' : 'no',
            $hasRadius ? 'yes' : 'NO  <-- এই server যুক্ত হবে না',
        ));
    }
    if ($linked === []) {
        bad('কোনো চালু Hotspot server-ই RADIUS-enabled profile ব্যবহার করছে না।');
        line('           এটাই আপনার মূল সমস্যা: profile-এ Radius চালু করলেও');
        line('           server আলাদা profile দেখায় বলে কোনো request যাবে না।');
        line('           Fix: /ip hotspot server set [find name=<SERVER>] profile=<RADIUS-ENABLED-PROFILE>');
        $problems[] = 'Hotspot server RADIUS profile-এর সাথে যুক্ত নয়';
    } else {
        good('RADIUS-enabled profile ব্যবহার করছে: ' . implode(', ', $linked));
    }
}

/* ------------------------------------------------------------------ */
head('STEP 4 - /ip hotspot user  (লোকাল user RADIUS-কে বাইপাস করে)');
$localUsers = tryCommand($router, '/ip/hotspot/user/print');
if ($localUsers === []) {
    good('কোনো লোকাল Hotspot user নেই => লগইন RADIUS-এ যাবে।');
} else {
    bad(count($localUsers) . 'টি লোকাল Hotspot user আছে।');
    line('          RouterOS আগে লোকাল database দেখে, তাই এই নামগুলোর জন্য');
    line('          RADIUS-এ একটি request-ও যাবে না। এটাই "লগইন হয় কিন্তু');
    line('          billing server কিছু পায় না" সমস্যার সবচেয়ে সাধারণ কারণ।');
    foreach ($localUsers as $row) {
        line('            - ' . ($row['name'] ?? '?') . '  (server=' . ($row['server'] ?? 'all') . ')');
    }
    line('          Fix: বিলিং panel থেকে মাথাপা করে যে user-গুলো চলবে');
    line('               /ip hotspot user remove [find] করে সরান, অথবা মিলিয়ে নিন।');
    $problems[] = 'লোকাল Hotspot user RADIUS request আটকে দিচ্ছে';
}

/* ------------------------------------------------------------------ */
head('STEP 5 - /radius monitor  (সত্যিই request যাচ্ছে কি না)');
$monitor = tryCommand($router, '/radius/monitor/print');
$monitor = array_values(array_filter($monitor, static fn (array $r): bool => !isset($r['__error'])));
if ($monitor === []) {
    warn('monitor data পাওয়া যায়নি (কিছু RouterOS version-এ সীমিত)।');
} else {
    foreach ($monitor as $row) {
        if (!isset($row['index'])) {
            continue;
        }
        line(sprintf(
            '  [%s] %s  %s',
            $row['index'] ?? '?',
            $row['radius'] ?? '?',
            $row['status'] ?? 'unknown',
        ));
        line(sprintf(
            '        requests=%s accepts=%s rejects=%s timeouts=%s bad-replies=%s rtt=%s',
            $row['requests'] ?? '0',
            $row['accepts'] ?? '0',
            $row['rejects'] ?? '0',
            $row['timeouts'] ?? '0',
            $row['bad-replies'] ?? '0',
            $row['last-request-rtt'] ?? '-',
        ));
        $requests = (int) ($row['requests'] ?? 0);
        if ($requests === 0) {
            warn('কোনো request যায়নি। উপরের ধাপগুলো ঠিক করার পর login চেষ্টা করুন।');
        }
        if ((int) ($row['timeouts'] ?? 0) > 0) {
            bad('timeouts > 0 => billing server unreachable। routing/firewall দেখুন।');
        }
        if ((int) ($row['bad-replies'] ?? 0) > 0) {
            bad('bad-replies > 0 => shared secret মিলছে না। দুই পক্ষে হুবহু একই রাখুন।');
        }
    }
}

/* ------------------------------------------------------------------ */
head('STEP 6 - connectivity to billing server');
$anyAddress = $servers[0]['address'] ?? '';
if ($anyAddress === '') {
    warn('পরীক্ষার জন্য billing address নেই; ping বাদ দেওয়া হলো।');
} else {
    $ping = tryCommand($router, '/ping', ['address' => $anyAddress, 'count' => 4]);
    $lost = null;
    $sent = null;
    foreach ($ping as $row) {
        if (isset($row['received'])) {
            $sent = (int) $row['sent'];
            $lost = (int) $row['lost'];
        }
        if (isset($row['host'])) {
            line(sprintf(
                '  seq=%s host=%s time=%s ttl=%s',
                $row['seq'] ?? '?',
                $row['host'] ?? '?',
                $row['time'] ?? 'timeout',
                $row['ttl'] ?? '-',
            ));
        }
    }
    if ($sent !== null && $lost !== null) {
        if ($sent > 0 && $lost === $sent) {
            bad('ICMP সব packet হারিয়েছে।');
            line('           UDP 1812/1813 একইভাবে block থাকলে RADIUS কাজ করবে না।');
            $problems[] = 'billing server সম্পর্কে ICMP reply নেই';
        } else {
            good('billing server reachable (' . ($sent - $lost) . '/' . $sent . ' reply)');
        }
    }
}

/* ------------------------------------------------------------------ */
head('STEP 7 - firewall  (UDP ' . implode(',', RADIUS_PORTS) . ')');
$filter = tryCommand($router, '/ip/firewall/filter/print');
$matching = [];
$dropRules = 0;
foreach ($filter as $row) {
    if (isset($row['__error'])) {
        continue;
    }
    if (($row['chain'] ?? '') !== 'input') {
        continue;
    }
    $dstPort = (string) ($row['dst-port'] ?? '');
    if ($dstPort === '') {
        continue;
    }
    $ports = array_map('trim', explode(',', $dstPort));
    if (array_intersect($ports, RADIUS_PORTS)) {
        $matching[] = sprintf(
            '  %-24s src=%-16s port=%-14s action=%s%s',
            $row['comment'] ?? '(no comment)',
            $row['src-address'] ?? 'any',
            $dstPort,
            $row['action'] ?? 'accept',
            isset($row['disabled']) && isTrue($row['disabled']) ? '  [DISABLED]' : '',
        );
    }
    if (($row['action'] ?? '') === 'drop' && (str_contains($row['comment'] ?? '', 'drop') || ($row['protocol'] ?? '') === 'udp')) {
        $dropRules++;
    }
}
if ($matching === []) {
    bad('Radius port-এর কোনো input chain rule নেই।');
    line('           RouterOS firewall input chain default drop হলে সব RADIUS packet ব্লক হবে।');
    line('           Fix: /ip firewall filter add chain=input protocol=udp dst-port=1700,1812,1813 \\');
    line('                      src-address=<BILLING_IP> action=accept place-before=0');
    $problems[] = 'firewall-এ RADIUS port নেই';
} else {
    foreach ($matching as $entry) {
        line($entry);
    }
    good('Radius port rule পাওয়া গেছে।');
}
line('  (input chain-এ মোট drop rule: ' . $dropRules . ')');

/* ------------------------------------------------------------------ */
head('STEP 8 - /radius incoming  (CoA / Disconnect)');
$incoming = tryCommand($router, '/radius/incoming/print');
$accept = isTrue($incoming[0]['accept'] ?? false);
line('  accept=' . ($accept ? 'yes' : 'no') . '  port=' . ($incoming[0]['port'] ?? '1700'));
if (!$accept) {
    warn('accept=no => billing থেকে সেশন ছিঁড়ে দেওয়া বা গতি বদলানো কাজ করবে না।');
    line('          Fix: /radius incoming set accept=yes port=1700');
    $notes[] = 'CoA/Disconnect বন্ধ';
} else {
    good('CoA/Disconnect listener চালু।');
}

$router->close();

/* ------------------------------------------------------------------ */
head('সারসংক্ষেপ');
if ($problems === []) {
    good('কোনো সমস্যা পাওয়া যায়নি।');
    line('  এবার Hotspot থেকে একটি login চেষ্টা করে /radius monitor আবার দেখুন;');
    line('  requests বাড়লে authentication ঠিকভাবে যাচ্ছে।');
} else {
    foreach ($problems as $problem) {
        line('  -> ' . $problem);
    }
    line();
    line('  উপরের Fix লাইনগুলো WinBox Terminal-এ পেস্ট করে দিন।');
    line('  অথবা এই অ্যাপের Radius wizard ব্যবহার করুন - সেটা একই কাজ');
    line('  API দিয়ে নিজে করে দেয়।');
}
foreach ($notes as $note) {
    line('  (note) ' . $note);
}
line();
