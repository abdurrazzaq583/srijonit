<?php

declare(strict_types=1);

use Mikroitk\HotspotConfigurator;
use Mikroitk\PppoeConfigurator;
use Mikroitk\PresetScriptBuilder;
use Mikroitk\RadiusConfigurator;
use Mikroitk\RouterOsClient;
use Mikroitk\TetherGuardConfigurator;

session_name('mikroitk_configure');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/src/RouterOsClient.php';
require __DIR__ . '/src/HotspotConfigurator.php';
require __DIR__ . '/src/PppoeConfigurator.php';
require __DIR__ . '/src/PresetScriptBuilder.php';
require __DIR__ . '/src/RadiusConfigurator.php';
require __DIR__ . '/src/TetherGuardConfigurator.php';

function moduleName(mixed $value): string
{
    return in_array($value, ['pppoe', 'radius', 'guard', 'script'], true) ? $value : 'hotspot';
}

function configurator(RouterOsClient $client, string $module): HotspotConfigurator|PppoeConfigurator|RadiusConfigurator|TetherGuardConfigurator
{
    return match ($module) {
        'pppoe' => new PppoeConfigurator($client),
        'radius' => new RadiusConfigurator($client),
        'guard' => new TetherGuardConfigurator($client),
        default => new HotspotConfigurator($client),
    };
}

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requestBody(): array
{
    $body = json_decode(file_get_contents('php://input') ?: '{}', true);
    return is_array($body) ? $body : [];
}

function router(): RouterOsClient
{
    $connection = $_SESSION['router'] ?? null;
    if (!is_array($connection)) {
        throw new RuntimeException('Router connect করা নেই।');
    }
    $client = new RouterOsClient(
        $connection['host'],
        $connection['username'],
        $connection['password'],
        $connection['port'],
        $connection['tls'],
    );
    $client->connect();
    return $client;
}

$body = requestBody();
$action = (string) ($body['action'] ?? '');

if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($body['csrf'] ?? ''))) {
    respond(['ok' => false, 'message' => 'Session token invalid। পেজ refresh করুন।'], 419);
}

try {
    if ($action === 'connect') {
        $host = trim((string) ($body['host'] ?? ''));
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $port = filter_var($body['port'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        $tls = filter_var($body['tls'] ?? false, FILTER_VALIDATE_BOOL);

        if ($host === '' || $username === '' || $port === false || preg_match('/[\/:]/', $host)) {
            respond(['ok' => false, 'message' => 'সঠিক router IP/hostname, username এবং API port দিন।'], 422);
        }

        $client = new RouterOsClient($host, $username, $password, $port, $tls);
        $client->connect();
        $module = moduleName($body['module'] ?? 'hotspot');
        $discovery = $module === 'script'
            ? (new PresetScriptBuilder($client))->discover()
            : configurator($client, $module)->discover();
        session_regenerate_id(true);
        $_SESSION['router'] = compact('host', 'username', 'password', 'port', 'tls');
        $_SESSION['completed'] = [];
        respond(['ok' => true, 'message' => 'Router সফলভাবে connect হয়েছে।', 'data' => $discovery]);
    }

    if ($action === 'disconnect') {
        unset($_SESSION['router'], $_SESSION['completed']);
        respond(['ok' => true]);
    }

    $client = router();
    $module = moduleName($body['module'] ?? 'hotspot');

    /* Preset Script only reads the router and returns a paste-ready script;
       it never writes to the device. */
    if ($module === 'script') {
        $builder = new PresetScriptBuilder($client);
        if ($action === 'discover') {
            respond(['ok' => true, 'data' => $builder->discover()]);
        }
        if ($action === 'script_build') {
            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            respond(['ok' => true, 'data' => $builder->build($data)]);
        }
        respond(['ok' => false, 'message' => 'Unknown Preset Script action।'], 404);
    }

    $configurator = configurator($client, $module);

    /* Hotspot Tether Guard uses its own small action set; it never touches
       hotspot/NAT/DHCP objects, only mangle rules tagged "HS-TTL:". */
    if ($configurator instanceof TetherGuardConfigurator) {
        if ($action === 'discover' || $action === 'guard_verify') {
            respond(['ok' => true, 'data' => $configurator->discover()]);
        }
        if ($action === 'guard_analyze') {
            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            respond(['ok' => true, 'analysis' => $configurator->analyze($data)]);
        }
        if ($action === 'guard_apply') {
            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            respond(['ok' => true, 'result' => $configurator->apply($data)]);
        }
        if ($action === 'guard_remove') {
            respond(['ok' => true, 'result' => $configurator->remove((string) ($body['interface'] ?? ''))]);
        }
        if ($action === 'guard_bind') {
            respond(['ok' => true, 'result' => $configurator->bindMac(
                (string) ($body['user'] ?? ''),
                (string) ($body['mac'] ?? ''),
            )]);
        }
    }

    if ($action === 'discover') {
        respond(['ok' => true, 'data' => $configurator->discover(), 'completed' => $_SESSION['completed'][$module] ?? []]);
    }

    if ($action === 'list') {
        $type = (string) ($body['type'] ?? '');
        respond(['ok' => true, 'data' => $configurator->inventory($type)]);
    }

    if ($action === 'suggest') {
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        respond(['ok' => true, 'data' => $configurator->suggestRanges($data)]);
    }

    if ($action === 'save') {
        $type = (string) ($body['type'] ?? '');
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        respond(['ok' => true, 'result' => $configurator->save($type, $data)]);
    }

    if ($action === 'bulk') {
        $type = (string) ($body['type'] ?? '');
        $items = is_array($body['items'] ?? null) ? $body['items'] : [];
        if ($type === '' || $items === []) {
            throw new InvalidArgumentException('কমপক্ষে একটি সারি দিন।');
        }
        $results = [];
        foreach ($items as $index => $item) {
            $row = is_array($item) ? $item : [];
            $results[$index] = ['index' => $index];
            if ($row === []) {
                $results[$index]['status'] = 'skipped';
                $results[$index]['message'] = 'সারি খালি।';
                continue;
            }
            try {
                $configurator->save($type, $row);
                $results[$index]['status'] = 'created';
                $results[$index]['message'] = 'তৈরি হয়েছে।';
            } catch (InvalidArgumentException $error) {
                $message = $error->getMessage();
                $results[$index]['status'] = str_contains($message, 'আগে থেকেই') ? 'duplicate' : 'error';
                $results[$index]['message'] = $message;
            } catch (\Throwable $error) {
                $results[$index]['status'] = 'error';
                $results[$index]['message'] = $error->getMessage();
            }
        }
        respond(['ok' => true, 'results' => $results]);
    }

    if ($action === 'remove') {
        $type = (string) ($body['type'] ?? '');
        $id = (string) ($body['id'] ?? '');
        respond(['ok' => true, 'result' => $configurator->remove($type, $id)]);
    }

    if ($action === 'diagnose') {
        respond(['ok' => true, 'data' => $configurator->diagnose()]);
    }

    if ($action === 'fix') {
        $fix = (string) ($body['fix'] ?? '');
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        respond(['ok' => true, 'result' => $configurator->applyFix($fix, $data)]);
    }

    if ($action === 'analyze' || $action === 'apply') {
        $step = (string) ($body['step'] ?? '');
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $result = $action === 'apply'
            ? $configurator->apply($step, $data)
            : $configurator->analyze($step, $data);

        if ($action === 'apply' && ($result['applied'] ?? false)) {
            $_SESSION['completed'][$module][$step] = ['at' => date(DATE_ATOM), 'data' => $data];
        }
        respond(['ok' => true, 'analysis' => $result, 'completed' => $_SESSION['completed'][$module] ?? []]);
    }

    respond(['ok' => false, 'message' => 'Unknown API action।'], 404);
} catch (Throwable $error) {
    respond(['ok' => false, 'message' => $error->getMessage()], 500);
}
