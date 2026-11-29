<?php

declare(strict_types=1);

namespace Mikroitk;

use InvalidArgumentException;

final class PppoeConfigurator
{
    public function __construct(private readonly RouterOsClient $router)
    {
    }

    public function discover(): array
    {
        $interfaces = $this->router->command('/interface/print');
        $addresses = $this->router->command('/ip/address/print');
        $pools = $this->router->command('/ip/pool/print');
        $bridgePorts = $this->safe('/interface/bridge/port/print');
        $dhcpClients = $this->safe('/ip/dhcp-client/print');
        $pppoeClients = $this->safe('/interface/pppoe-client/print');
        $pppoeServers = $this->safe('/interface/pppoe-server/server/print');
        $hotspots = $this->safe('/ip/hotspot/print');
        $dhcpServers = $this->safe('/ip/dhcp-server/print');
        $identity = $this->router->command('/system/identity/print');
        $resource = $this->router->command('/system/resource/print');

        $uses = [];
        foreach ($addresses as $row) $uses[$row['interface'] ?? ''][] = 'IP: ' . ($row['address'] ?? '');
        foreach ($bridgePorts as $row) $uses[$row['interface'] ?? ''][] = 'Bridge: ' . ($row['bridge'] ?? '');
        foreach ($dhcpClients as $row) $uses[$row['interface'] ?? ''][] = 'WAN DHCP client';
        foreach ($pppoeClients as $row) $uses[$row['interface'] ?? ''][] = 'PPPoE client: ' . ($row['name'] ?? '');
        foreach ($pppoeServers as $row) $uses[$row['interface'] ?? ''][] = 'PPPoE server';
        foreach ($hotspots as $row) $uses[$row['interface'] ?? ''][] = 'Hotspot: ' . ($row['name'] ?? '');
        foreach ($dhcpServers as $row) $uses[$row['interface'] ?? ''][] = 'DHCP server: ' . ($row['name'] ?? '');

        $ether = [];
        foreach ($interfaces as $interface) {
            $name = $interface['name'] ?? '';
            if (strtolower($interface['type'] ?? '') !== 'ether' && !str_starts_with($name, 'ether')) continue;
            $reasons = $uses[$name] ?? [];
            if (($interface['disabled'] ?? 'false') === 'true') $reasons[] = 'Disabled';
            $ether[] = [
                'name' => $name,
                'running' => ($interface['running'] ?? 'false') === 'true',
                'mac' => $interface['mac-address'] ?? '',
                'free' => $reasons === [],
                'uses' => $reasons,
            ];
        }

        return [
            'router' => [
                'identity' => $identity[0]['name'] ?? 'MikroTik',
                'model' => $resource[0]['board-name'] ?? 'Unknown',
                'version' => $resource[0]['version'] ?? 'Unknown',
            ],
            'interfaces' => $ether,
            'pools' => $pools,
            'profiles' => $this->safe('/ppp/profile/print'),
            'servers' => $pppoeServers,
            'active' => $this->safe('/ppp/active/print'),
            'suggestedWan' => $this->interfaceExists($ether, 'ether1') ? 'ether1' : ($ether[0]['name'] ?? null),
            'suggestedOutput' => $this->suggestOutput($ether),
            'suggestedPool' => $this->suggestPool($pools, $addresses),
        ];
    }

    public function analyze(string $step, array $data): array
    {
        return match ($step) {
            'wan' => $this->analyzeWan($data),
            'pool' => $this->analyzePool($data),
            'profile' => $this->analyzeProfile($data),
            'server' => $this->analyzeServer($data),
            'secret' => $this->analyzeSecret($data),
            default => throw new InvalidArgumentException('Unknown PPPoE setup step.'),
        };
    }

    public function apply(string $step, array $data): array
    {
        $analysis = $this->analyze($step, $data);
        if (!$analysis['valid']) return $analysis;

        $result = match ($step) {
            'wan' => $this->applyWan($data),
            'pool' => $this->applyPool($data),
            'profile' => $this->applyProfile($data),
            'server' => $this->applyServer($data),
            'secret' => $this->applySecret($data),
        };
        return $analysis + ['applied' => true, 'result' => $result];
    }

    private function analyzeWan(array $data): array
    {
        $errors = [];
        $warnings = ['WAN change apply করার সময় router API connection সাময়িকভাবে বিচ্ছিন্ন হতে পারে।'];
        $type = (string) ($data['type'] ?? 'dhcp');
        $interface = trim((string) ($data['interface'] ?? ''));
        if (!in_array($type, ['dhcp', 'pppoe', 'static'], true)) $errors[] = 'সঠিক WAN type নির্বাচন করুন।';
        $selected = $this->find($this->router->command('/interface/print'), 'name', $interface);
        if (!$selected) $errors[] = 'WAN interface পাওয়া যায়নি।';
        elseif (($selected['disabled'] ?? 'false') === 'true') $errors[] = 'WAN interface disabled।';

        foreach ($this->safe('/interface/bridge/port/print') as $port) {
            if (($port['interface'] ?? '') === $interface) $errors[] = "{$interface} bridge port; WAN করার আগে bridge থেকে সরান।";
        }
        $dhcp = $this->find($this->safe('/ip/dhcp-client/print'), 'interface', $interface);
        $client = $this->find($this->safe('/interface/pppoe-client/print'), 'interface', $interface);
        if ($type !== 'dhcp' && $dhcp) $errors[] = 'এই port-এ DHCP client আছে; আগে remove/disable করুন।';
        if ($type !== 'pppoe' && $client) $errors[] = 'এই port-এ PPPoE client আছে; আগে remove/disable করুন।';
        if ($type === 'dhcp' && $dhcp) $warnings[] = 'DHCP client আগে থেকেই আছে; settings update হবে।';
        if ($type === 'pppoe') {
            if (trim((string) ($data['pppoeName'] ?? '')) === '') $errors[] = 'PPPoE client name প্রয়োজন।';
            if (trim((string) ($data['username'] ?? '')) === '') $errors[] = 'ISP PPPoE username প্রয়োজন।';
            if ((string) ($data['password'] ?? '') === '') $errors[] = 'ISP PPPoE password প্রয়োজন।';
            if ($client) $warnings[] = 'PPPoE client আগে থেকেই আছে; settings update হবে।';
        }
        if ($type === 'static') {
            $cidr = $this->parseCidr((string) ($data['staticAddress'] ?? ''), $errors);
            if (!filter_var($data['gateway'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $errors[] = 'Static gateway IPv4 সঠিক নয়।';
            } elseif ($cidr && !$this->between((string) $data['gateway'], $cidr['networkLong'] + 1, $cidr['broadcastLong'] - 1)) {
                $errors[] = 'Static gateway দেওয়া subnet-এর মধ্যে নেই।';
            }
            foreach ($this->router->command('/ip/address/print') as $address) {
                if (($address['interface'] ?? '') === $interface && ($address['address'] ?? '') === ($data['staticAddress'] ?? '')) {
                    $warnings[] = 'Static WAN IP আগে থেকেই আছে; duplicate হবে না।';
                }
            }
        }
        $this->dnsList((string) ($data['dnsServers'] ?? ''), $errors);
        $outInterface = $type === 'pppoe' ? (string) ($data['pppoeName'] ?? '') : $interface;
        return $this->report($errors, $warnings, ['outInterface' => $outInterface]);
    }

    private function analyzePool(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['name'] ?? ''));
        $local = trim((string) ($data['localAddress'] ?? ''));
        $range = trim((string) ($data['range'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $name)) $errors[] = 'Pool name সঠিক নয়।';
        if (!filter_var($local, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $errors[] = 'Local address সঠিক IPv4 নয়।';
        [$start, $end] = $this->parseRange($range, $errors);
        if ($start && ip2long($start) > ip2long($end)) $errors[] = 'Pool start IP end IP-এর চেয়ে বড়।';
        if ($start && $this->between($local, ip2long($start), ip2long($end))) $errors[] = 'Local address pool range-এর মধ্যে রাখা যাবে না।';

        foreach ($this->router->command('/ip/pool/print') as $pool) {
            $same = ($pool['name'] ?? '') === $name;
            if ($same && ($pool['ranges'] ?? '') === $range) {
                $warnings[] = 'একই pool আগে থেকেই আছে; duplicate হবে না।';
                continue;
            }
            if ($same) $errors[] = "{$name} নামে ভিন্ন range-এর pool আছে।";
            foreach (explode(',', $pool['ranges'] ?? '') as $existing) {
                $ignored = [];
                [$oldStart, $oldEnd] = $this->parseRange(trim($existing), $ignored);
                if ($start && $oldStart && ip2long($start) <= ip2long($oldEnd) && ip2long($oldStart) <= ip2long($end)) {
                    $errors[] = "Range {$pool['name']} pool-এর {$existing}-এর সাথে overlap করছে।";
                }
            }
        }
        return $this->report(array_values(array_unique($errors)), $warnings);
    }

    private function analyzeProfile(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') $errors[] = 'Profile name প্রয়োজন।';
        if (!filter_var($data['localAddress'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $errors[] = 'Local address সঠিক নয়।';
        if (!$this->find($this->router->command('/ip/pool/print'), 'name', (string) ($data['remoteAddress'] ?? ''))) $errors[] = 'Remote address pool পাওয়া যায়নি।';
        if (($data['rateLimit'] ?? '') !== '' && !preg_match('/^\d+[kKmMgG]?\/\d+[kKmMgG]?$/', (string) $data['rateLimit'])) $errors[] = 'Rate limit `upload/download`, যেমন `10M/10M` format-এ দিন।';
        $this->dnsList((string) ($data['dnsServers'] ?? ''), $errors);
        if ($this->find($this->safe('/ppp/profile/print'), 'name', $name)) $warnings[] = 'Profile আগে থেকেই আছে; values update হবে।';
        return $this->report($errors, $warnings);
    }

    private function analyzeServer(array $data): array
    {
        $errors = [];
        $warnings = [];
        $interface = trim((string) ($data['interface'] ?? ''));
        if ($interface === '') $errors[] = 'Output interface প্রয়োজন।';
        if (!$this->find($this->router->command('/interface/print'), 'name', $interface)) $errors[] = 'Output interface পাওয়া যায়নি।';
        if (!$this->find($this->safe('/ppp/profile/print'), 'name', (string) ($data['defaultProfile'] ?? ''))) $errors[] = 'Default PPP profile পাওয়া যায়নি।';
        if (trim((string) ($data['serviceName'] ?? '')) === '') $errors[] = 'Service name প্রয়োজন।';
        foreach ($this->safe('/interface/bridge/port/print') as $port) {
            if (($port['interface'] ?? '') === $interface) $errors[] = 'Output interface bridge-এর port; আগে bridge থেকে সরান।';
        }
        foreach ($this->safe('/ip/hotspot/print') as $server) {
            if (($server['interface'] ?? '') === $interface) $errors[] = 'এই interface-এ Hotspot server আছে।';
        }
        foreach ($this->safe('/ip/dhcp-server/print') as $server) {
            if (($server['interface'] ?? '') === $interface) $errors[] = 'এই interface-এ DHCP server আছে।';
        }
        if ($this->find($this->safe('/ip/dhcp-client/print'), 'interface', $interface)) $errors[] = 'Output interface-এ WAN DHCP client আছে।';
        if ($this->find($this->safe('/interface/pppoe-client/print'), 'interface', $interface)) $errors[] = 'Output interface-এ WAN PPPoE client আছে।';
        if ($this->find($this->safe('/interface/pppoe-server/server/print'), 'interface', $interface)) $warnings[] = 'এই interface-এ PPPoE server আছে; settings update হবে।';
        return $this->report($errors, $warnings);
    }

    private function analyzeSecret(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') $errors[] = 'Username প্রয়োজন।';
        if ((string) ($data['password'] ?? '') === '') $errors[] = 'Password প্রয়োজন।';
        if (!$this->find($this->safe('/ppp/profile/print'), 'name', (string) ($data['profile'] ?? ''))) $errors[] = 'PPP profile পাওয়া যায়নি।';
        if ($this->find($this->safe('/ppp/secret/print'), 'name', $name)) $warnings[] = 'Secret user আগে থেকেই আছে; password/profile update হবে।';
        return $this->report($errors, $warnings);
    }

    private function applyWan(array $data): array
    {
        $type = (string) $data['type'];
        $interface = (string) $data['interface'];
        $outInterface = $interface;
        if ($type === 'dhcp') {
            $existing = $this->find($this->safe('/ip/dhcp-client/print'), 'interface', $interface);
            $values = ['interface' => $interface, 'add-default-route' => 'yes', 'use-peer-dns' => 'yes', 'disabled' => 'no'];
            $existing
                ? $this->router->command('/ip/dhcp-client/set', ['.id' => $existing['.id']] + $values)
                : $this->router->command('/ip/dhcp-client/add', $values);
        } elseif ($type === 'pppoe') {
            $outInterface = (string) $data['pppoeName'];
            $existing = $this->find($this->safe('/interface/pppoe-client/print'), 'interface', $interface);
            $values = [
                'name' => $outInterface, 'interface' => $interface, 'user' => $data['username'],
                'password' => $data['password'], 'add-default-route' => 'yes', 'use-peer-dns' => 'yes', 'disabled' => 'no',
            ];
            $existing
                ? $this->router->command('/interface/pppoe-client/set', ['.id' => $existing['.id']] + $values)
                : $this->router->command('/interface/pppoe-client/add', $values);
        } else {
            $address = $this->find($this->router->command('/ip/address/print'), 'address', (string) $data['staticAddress']);
            if (!$address) $this->router->command('/ip/address/add', ['address' => $data['staticAddress'], 'interface' => $interface, 'comment' => 'Mikroitk Configure - WAN']);
            $route = $this->find($this->safe('/ip/route/print'), 'comment', 'Mikroitk Configure - WAN default route');
            $values = ['dst-address' => '0.0.0.0/0', 'gateway' => $data['gateway'], 'comment' => 'Mikroitk Configure - WAN default route'];
            $route
                ? $this->router->command('/ip/route/set', ['.id' => $route['.id']] + $values)
                : $this->router->command('/ip/route/add', $values);
        }

        $ignored = [];
        $dns = implode(',', $this->dnsList((string) ($data['dnsServers'] ?? ''), $ignored));
        if ($dns !== '') $this->router->command('/ip/dns/set', ['servers' => $dns, 'allow-remote-requests' => 'yes']);
        $nat = $this->find($this->safe('/ip/firewall/nat/print'), 'comment', 'Mikroitk Configure - PPPoE NAT');
        $natValues = ['chain' => 'srcnat', 'out-interface' => $outInterface, 'action' => 'masquerade', 'comment' => 'Mikroitk Configure - PPPoE NAT'];
        $nat
            ? $this->router->command('/ip/firewall/nat/set', ['.id' => $nat['.id']] + $natValues)
            : $this->router->command('/ip/firewall/nat/add', $natValues);
        return ['message' => 'WAN connection, DNS এবং NAT প্রস্তুত হয়েছে।'];
    }

    private function applyPool(array $data): array
    {
        if (!$this->find($this->router->command('/ip/pool/print'), 'name', (string) $data['name'])) {
            $this->router->command('/ip/pool/add', ['name' => $data['name'], 'ranges' => $data['range']]);
        }
        return ['message' => 'PPPoE client IP pool প্রস্তুত হয়েছে।'];
    }

    private function applyProfile(array $data): array
    {
        $profile = $this->find($this->safe('/ppp/profile/print'), 'name', (string) $data['name']);
        $ignored = [];
        $dns = $this->dnsList((string) ($data['dnsServers'] ?? ''), $ignored);
        $values = [
            'local-address' => $data['localAddress'], 'remote-address' => $data['remoteAddress'],
            'dns-server' => implode(',', $dns), 'rate-limit' => (string) ($data['rateLimit'] ?? ''),
            'only-one' => !empty($data['onlyOne']) ? 'yes' : 'no',
        ];
        $profile
            ? $this->router->command('/ppp/profile/set', ['.id' => $profile['.id']] + $values)
            : $this->router->command('/ppp/profile/add', ['name' => $data['name']] + $values);
        return ['message' => 'PPPoE speed profile save হয়েছে।'];
    }

    private function applyServer(array $data): array
    {
        $server = $this->find($this->safe('/interface/pppoe-server/server/print'), 'interface', (string) $data['interface']);
        $values = [
            'interface' => $data['interface'], 'service-name' => $data['serviceName'],
            'default-profile' => $data['defaultProfile'], 'one-session-per-host' => !empty($data['oneSession']) ? 'yes' : 'no',
            'authentication' => 'pap,chap,mschap1,mschap2', 'disabled' => 'no',
        ];
        $server
            ? $this->router->command('/interface/pppoe-server/server/set', ['.id' => $server['.id']] + $values)
            : $this->router->command('/interface/pppoe-server/server/add', $values);
        return ['message' => 'PPPoE server চালু হয়েছে।'];
    }

    private function applySecret(array $data): array
    {
        $secret = $this->find($this->safe('/ppp/secret/print'), 'name', (string) $data['name']);
        $values = ['password' => $data['password'], 'service' => 'pppoe', 'profile' => $data['profile'], 'disabled' => 'no'];
        $secret
            ? $this->router->command('/ppp/secret/set', ['.id' => $secret['.id']] + $values)
            : $this->router->command('/ppp/secret/add', ['name' => $data['name']] + $values);
        return ['message' => 'প্রথম PPPoE secret user তৈরি হয়েছে।'];
    }

    private function suggestOutput(array $interfaces): ?string
    {
        foreach ($interfaces as $interface) if ($interface['name'] === 'ether2' && $interface['free']) return 'ether2';
        foreach ($interfaces as $interface) if ($interface['name'] !== 'ether1' && $interface['free']) return $interface['name'];
        return null;
    }

    private function suggestPool(array $pools, array $addresses): array
    {
        for ($second = 10; $second <= 250; $second += 10) {
            $local = "10.{$second}.10.1";
            $range = "10.{$second}.10.2-10.{$second}.10.254";
            $busy = false;
            foreach ($pools as $pool) if (str_contains((string) ($pool['ranges'] ?? ''), "10.{$second}.10.")) $busy = true;
            foreach ($addresses as $address) if (str_starts_with((string) ($address['address'] ?? ''), "10.{$second}.10.")) $busy = true;
            if (!$busy) return ['localAddress' => $local, 'range' => $range];
        }
        return ['localAddress' => '172.20.10.1', 'range' => '172.20.10.2-172.20.10.254'];
    }

    private function parseCidr(string $cidr, array &$errors): ?array
    {
        if (!preg_match('/^([^\/]+)\/(\d{1,2})$/', $cidr, $parts) || !filter_var($parts[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || (int) $parts[2] < 1 || (int) $parts[2] > 30) {
            $errors[] = 'Static address valid IPv4/CIDR হতে হবে।';
            return null;
        }
        $prefix = (int) $parts[2];
        $mask = (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
        $network = ip2long($parts[1]) & $mask;
        return ['networkLong' => $network, 'broadcastLong' => $network | (~$mask & 0xFFFFFFFF)];
    }

    private function parseRange(string $range, array &$errors): array
    {
        $parts = explode('-', $range, 2);
        if (count($parts) !== 2 || !filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !filter_var($parts[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $errors[] = 'Pool range সঠিক নয়; যেমন 10.10.10.2-10.10.10.254।';
            return [null, null];
        }
        return $parts;
    }

    private function dnsList(string $value, array &$errors): array
    {
        $dns = array_values(array_filter(array_map('trim', explode(',', $value))));
        foreach ($dns as $ip) if (!filter_var($ip, FILTER_VALIDATE_IP)) $errors[] = "DNS server {$ip} সঠিক নয়।";
        return $dns;
    }

    private function between(string $ip, int $start, int $end): bool
    {
        $value = ip2long($ip);
        return $value !== false && $value >= $start && $value <= $end;
    }

    private function report(array $errors, array $warnings, array $suggestions = []): array
    {
        return ['valid' => $errors === [], 'errors' => $errors, 'warnings' => $warnings, 'suggestions' => $suggestions];
    }

    private function find(array $rows, string $key, string $value): ?array
    {
        foreach ($rows as $row) if (($row[$key] ?? null) === $value) return $row;
        return null;
    }

    private function interfaceExists(array $interfaces, string $name): bool
    {
        foreach ($interfaces as $interface) if ($interface['name'] === $name) return true;
        return false;
    }

    private function safe(string $command): array
    {
        try { return $this->router->command($command); } catch (\Throwable) { return []; }
    }
}
