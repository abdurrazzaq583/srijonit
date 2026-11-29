<?php

declare(strict_types=1);

namespace Mikroitk;

use InvalidArgumentException;

final class HotspotConfigurator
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
        $hotspots = $this->safe('/ip/hotspot/print');
        $dhcpServers = $this->safe('/ip/dhcp-server/print');
        $identity = $this->router->command('/system/identity/print');
        $resource = $this->router->command('/system/resource/print');

        $used = [];
        foreach ($addresses as $address) {
            $used[$address['interface'] ?? ''][] = 'IP: ' . ($address['address'] ?? '');
        }
        foreach ($bridgePorts as $port) {
            $used[$port['interface'] ?? ''][] = 'Bridge port: ' . ($port['bridge'] ?? '');
        }
        foreach ($hotspots as $hotspot) {
            $used[$hotspot['interface'] ?? ''][] = 'Hotspot: ' . ($hotspot['name'] ?? '');
        }
        foreach ($dhcpServers as $dhcp) {
            $used[$dhcp['interface'] ?? ''][] = 'DHCP: ' . ($dhcp['name'] ?? '');
        }

        $ether = [];
        foreach ($interfaces as $interface) {
            $name = $interface['name'] ?? '';
            $type = strtolower($interface['type'] ?? '');
            if ($type !== 'ether' && !str_starts_with($name, 'ether')) {
                continue;
            }
            $reasons = $used[$name] ?? [];
            if (($interface['disabled'] ?? 'false') === 'true') {
                $reasons[] = 'Disabled';
            }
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
            'addresses' => $addresses,
            'pools' => $pools,
            'hotspots' => $hotspots,
            'suggestedInterface' => $this->suggestInterface($ether),
            'suggestedSubnet' => $this->suggestSubnet($addresses),
            'subnetSuggestions' => $this->suggestSubnets($addresses),
        ];
    }

    public function analyze(string $step, array $data): array
    {
        return match ($step) {
            'interface' => $this->analyzeInterface($data),
            'pool' => $this->analyzePool($data),
            'server' => $this->analyzeServer($data),
            'profile' => $this->analyzeProfile($data),
            'user' => $this->analyzeUser($data),
            'serverProfile' => $this->analyzeServerProfile($data),
            default => throw new InvalidArgumentException('Unknown setup step.'),
        };
    }

    public function apply(string $step, array $data): array
    {
        $analysis = $this->analyze($step, $data);
        if (!$analysis['valid']) {
            return $analysis;
        }

        $result = match ($step) {
            'interface' => $this->applyInterface($data),
            'pool' => $this->applyPool($data),
            'server' => $this->applyServer($data),
            'profile' => $this->applyProfile($data),
            'user' => $this->applyUser($data),
            'serverProfile' => $this->applyServerProfile($data),
        };

        return $analysis + ['applied' => true, 'result' => $result];
    }

    private function analyzeInterface(array $data): array
    {
        $interface = trim((string) ($data['interface'] ?? ''));
        $cidr = trim((string) ($data['address'] ?? ''));
        $errors = [];
        $warnings = [];

        if ($interface === '') {
            $errors[] = 'একটি ether interface নির্বাচন করুন।';
        }
        $network = $this->parseCidr($cidr, $errors);
        $interfaces = $this->router->command('/interface/print');
        $selected = $this->find($interfaces, 'name', $interface);
        if (!$selected) {
            $errors[] = 'নির্বাচিত interface রাউটারে পাওয়া যায়নি।';
        } elseif (($selected['disabled'] ?? 'false') === 'true') {
            $errors[] = 'নির্বাচিত interface disabled; আগে enable করুন।';
        }

        foreach ($this->router->command('/ip/address/print') as $address) {
            $existing = $address['address'] ?? '';
            if ($existing === $cidr && ($address['interface'] ?? '') === $interface) {
                $warnings[] = 'এই IP ইতিমধ্যে interface-এ আছে; save করলে duplicate তৈরি হবে না।';
                continue;
            }
            if ($network && $this->cidrOverlap($cidr, $existing)) {
                $errors[] = "{$existing} ইতিমধ্যে {$address['interface']} interface-এ আছে এবং নতুন subnet-এর সাথে conflict করছে।";
            }
        }

        foreach ($this->safe('/interface/bridge/port/print') as $port) {
            if (($port['interface'] ?? '') === $interface) {
                $errors[] = "{$interface} বর্তমানে {$port['bridge']} bridge-এর port; bridge থেকে সরিয়ে বা bridge interface নির্বাচন করে তারপর চেষ্টা করুন।";
            }
        }

        return $this->report($errors, $warnings, $network ? [
            'network' => $network['network'] . '/' . $network['prefix'],
            'gateway' => $network['ip'],
            'pool' => $this->poolRange($network),
        ] : []);
    }

    private function analyzePool(array $data): array
    {
        $name = trim((string) ($data['name'] ?? 'hotspot-pool'));
        $range = trim((string) ($data['range'] ?? ''));
        $gateway = trim((string) ($data['gateway'] ?? ''));
        $errors = [];
        $warnings = [];

        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $name)) {
            $errors[] = 'Pool name-এ শুধু letter, number, dot, underscore ও dash ব্যবহার করুন।';
        }
        [$start, $end] = $this->parseRange($range, $errors);
        if ($start && $end && ip2long($start) > ip2long($end)) {
            $errors[] = 'Pool-এর start IP end IP-এর চেয়ে বড় হতে পারে না।';
        }
        if ($gateway !== '' && ($gateway === $start || $gateway === $end || ($start && $this->ipInRange($gateway, $start, $end)))) {
            $errors[] = 'Gateway IP pool range-এর মধ্যে রাখা যাবে না।';
        }
        $cidrErrors = [];
        $subnet = $this->parseCidr((string) ($data['cidr'] ?? ''), $cidrErrors);
        if (!$subnet) {
            $errors[] = 'আগের ধাপের gateway subnet পাওয়া যায়নি। Step 1 আবার save করুন।';
        } elseif ($start && (ip2long($start) <= $subnet['networkLong'] || ip2long($end) >= $subnet['broadcastLong'])) {
            $errors[] = "Pool range অবশ্যই {$subnet['network']}/{$subnet['prefix']} subnet-এর usable IP-এর মধ্যে হতে হবে।";
        }

        foreach ($this->router->command('/ip/pool/print') as $pool) {
            $samePool = ($pool['name'] ?? '') === $name;
            if (($pool['name'] ?? '') === $name && ($pool['ranges'] ?? '') !== $range) {
                $errors[] = "{$name} নামে ভিন্ন range-এর pool ইতিমধ্যে আছে।";
            } elseif (($pool['name'] ?? '') === $name) {
                $warnings[] = 'একই pool আগে থেকেই আছে; duplicate তৈরি হবে না।';
            }
            if ($samePool && ($pool['ranges'] ?? '') === $range) {
                continue;
            }
            foreach (explode(',', $pool['ranges'] ?? '') as $existingRange) {
                $ignoredErrors = [];
                [$oldStart, $oldEnd] = $this->parseRange(trim($existingRange), $ignoredErrors);
                if ($start && $oldStart && $this->rangesOverlap($start, $end, $oldStart, $oldEnd)) {
                    $errors[] = "নতুন range {$pool['name']} pool-এর {$existingRange} range-এর সাথে overlap করছে।";
                }
            }
        }

        return $this->report(array_values(array_unique($errors)), $warnings, ['range' => $range]);
    }

    private function analyzeServer(array $data): array
    {
        $errors = [];
        $warnings = [];
        foreach (['interface', 'pool', 'gateway', 'network', 'serverName', 'profileName'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                $errors[] = "{$field} প্রয়োজন।";
            }
        }
        if (!filter_var($data['gateway'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $errors[] = 'Gateway IPv4 সঠিক নয়।';
        }
        $networkErrors = [];
        $networkData = $this->parseCidr((string) ($data['network'] ?? ''), $networkErrors);
        if (!$networkData) {
            $errors[] = 'Hotspot network CIDR সঠিক নয়; Step 1 আবার save করুন।';
        } elseif (!$this->ipInRange((string) ($data['gateway'] ?? ''), long2ip($networkData['networkLong'] + 1), long2ip($networkData['broadcastLong'] - 1))) {
            $errors[] = 'Gateway IP Hotspot network-এর usable range-এ নেই।';
        }
        $dns = array_values(array_filter(array_map('trim', explode(',', (string) ($data['dnsServers'] ?? '')))));
        foreach ($dns as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                $errors[] = "DNS server {$ip} সঠিক নয়।";
            }
        }
        foreach (['idle-timeout', 'keepalive-timeout', 'login-timeout'] as $timeoutField) {
            $value = trim((string) ($data[$timeoutField] ?? ''));
            if ($value !== '' && $value !== 'none' && !preg_match('/^\d+[smhd]$/', $value)) {
                $errors[] = "{$timeoutField} `none` বা 5m/1h এর মতো format-এ দিন।";
            }
        }
        $walled = $this->parseHostList((string) ($data['walledGarden'] ?? ''));
        foreach ($walled as $host) {
            if (!preg_match('/^(?:[A-Za-z0-9.*_-]+|\d{1,3}(?:\.\d{1,3}){3})$/', $host)) {
                $errors[] = "Walled garden host {$host} সঠিক domain/IP নয়।";
            }
        }
        foreach ($this->safe('/ip/hotspot/print') as $server) {
            if (($server['name'] ?? '') === ($data['serverName'] ?? '') && ($server['interface'] ?? '') !== ($data['interface'] ?? '')) {
                $errors[] = 'একই নামে অন্য interface-এ Hotspot server আছে।';
            } elseif (($server['interface'] ?? '') === ($data['interface'] ?? '') && ($server['name'] ?? '') !== ($data['serverName'] ?? '')) {
                $errors[] = 'এই interface-এ অন্য একটি Hotspot server আছে; সেটি remove/disable করে আবার চেষ্টা করুন।';
            } elseif (($server['name'] ?? '') === ($data['serverName'] ?? '')) {
                $warnings[] = 'এই interface-এ Hotspot server আগে থেকেই আছে।';
            }
        }
        if (!$this->find($this->router->command('/interface/print'), 'name', (string) ($data['interface'] ?? ''))) {
            $errors[] = 'নির্বাচিত interface পাওয়া যায়নি।';
        }
        if (!$this->find($this->router->command('/ip/pool/print'), 'name', (string) ($data['pool'] ?? ''))) {
            $errors[] = 'নির্বাচিত address pool পাওয়া যায়নি।';
        }
        $gatewayCidr = $networkData
            ? (string) ($data['gateway'] ?? '') . '/' . $networkData['prefix']
            : '';
        $gatewayReady = false;
        foreach ($this->router->command('/ip/address/print') as $address) {
            if (($address['interface'] ?? '') === ($data['interface'] ?? '') && ($address['address'] ?? '') === $gatewayCidr) {
                $gatewayReady = true;
            }
        }
        if (!$gatewayReady) {
            $errors[] = 'Gateway IP নির্বাচিত interface-এ পাওয়া যায়নি; Step 1 আবার save করুন।';
        }
        foreach ($this->safe('/ip/dhcp-server/print') as $dhcp) {
            $expectedName = ($data['serverName'] ?? '') . '-dhcp';
            if (($dhcp['interface'] ?? '') === ($data['interface'] ?? '') && ($dhcp['name'] ?? '') !== $expectedName) {
                $errors[] = 'এই interface-এ অন্য DHCP server আছে; duplicate DHCP এড়াতে সেটি remove/disable করুন।';
            }
        }
        return $this->report($errors, $warnings, ['dnsServers' => $dns]);
    }

    /**
     * Normalise the requested speed packages into a list of rows.
     *
     * Step 04 can now carry several packages at once, but the original single
     * name/sharedUsers/rateLimit fields are still accepted so older payloads,
     * presets and saved state keep working unchanged.
     *
     * @return list<array{name:string,sharedUsers:int,rateLimit:string}>
     */
    private function requestedProfiles(array $data): array
    {
        $rows = [];
        $source = is_array($data['profiles'] ?? null) ? $data['profiles'] : [];

        foreach ($source as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'name' => trim((string) ($row['name'] ?? '')),
                'sharedUsers' => (int) ($row['sharedUsers'] ?? 1),
                'rateLimit' => trim((string) ($row['rateLimit'] ?? '')),
            ];
        }

        if ($rows === []) {
            $rows[] = [
                'name' => trim((string) ($data['name'] ?? '')),
                'sharedUsers' => (int) ($data['sharedUsers'] ?? 1),
                'rateLimit' => trim((string) ($data['rateLimit'] ?? '')),
            ];
        }

        // Drop rows the user left completely blank, but never drop all of them:
        // a single empty row must still produce the "name required" error.
        $filled = array_values(array_filter(
            $rows,
            static fn (array $row): bool => $row['name'] !== '' || $row['rateLimit'] !== ''
        ));

        return $filled === [] ? $rows : $filled;
    }

    private function analyzeProfile(array $data): array
    {
        $errors = [];
        $warnings = [];
        $existing = [];
        foreach ($this->safe('/ip/hotspot/user/profile/print') as $profile) {
            $existing[(string) ($profile['name'] ?? '')] = true;
        }

        $seen = [];
        foreach ($this->requestedProfiles($data) as $index => $row) {
            $label = 'Package ' . ($index + 1);
            $name = $row['name'];

            if ($name === '') {
                $errors[] = $label . ': profile name প্রয়োজন।';
                continue;
            }
            if (isset($seen[$name])) {
                $errors[] = "{$label}: `{$name}` নামটি একই ধাপে দুইবার এসেছে। প্রতিটি package-এর নাম আলাদা রাখুন।";
            }
            $seen[$name] = true;

            if ($row['rateLimit'] !== '' && !preg_match('/^\d+[kKmMgG]?\/\d+[kKmMgG]?$/', $row['rateLimit'])) {
                $errors[] = "{$label} (`{$name}`): rate limit `upload/download` format-এ দিন, যেমন `2M/5M`।";
            }
            if ($row['sharedUsers'] < 1) {
                $errors[] = "{$label} (`{$name}`): shared users কমপক্ষে 1 হতে হবে।";
            }
            if (isset($existing[$name])) {
                $warnings[] = "{$label}: `{$name}` আগে থেকেই আছে; save করলে values update হবে।";
            }
        }

        return $this->report($errors, $warnings);
    }

    private function analyzeUser(array $data): array
    {
        $errors = [];
        $warnings = [];
        if (trim((string) ($data['name'] ?? '')) === '') {
            $errors[] = 'Username প্রয়োজন।';
        }
        if (trim((string) ($data['password'] ?? '')) === '') {
            $errors[] = 'Password প্রয়োজন।';
        }
        if (!$this->find($this->safe('/ip/hotspot/user/profile/print'), 'name', (string) ($data['profile'] ?? ''))) {
            $errors[] = 'নির্বাচিত user profile রাউটারে পাওয়া যায়নি।';
        }
        foreach ($this->safe('/ip/hotspot/user/print') as $user) {
            if (($user['name'] ?? '') === ($data['name'] ?? '')) {
                $warnings[] = 'User আগে থেকেই আছে; save করলে password/profile update হবে।';
            }
        }
        return $this->report($errors, $warnings);
    }

    private function applyInterface(array $data): array
    {
        $existing = $this->find($this->router->command('/ip/address/print'), 'address', (string) $data['address']);
        if (!$existing) {
            $this->router->command('/ip/address/add', [
                'address' => $data['address'],
                'interface' => $data['interface'],
                'comment' => 'Mikroitk Configure - Hotspot LAN',
            ]);
        }
        return ['message' => 'Hotspot interface IP প্রস্তুত হয়েছে।'];
    }

    /**
     * MAC auto-login mode.
     *
     * RouterOS 7.x accepts only two values here (verified against 7.16.2):
     * "mac-as-username" (the default) and "mac-as-username-and-password".
     * There is no "mac-as-password" — sending it traps with
     * "input does not match any value of mac-auth-mode".
     *
     * For a voucher with a normal user name + password, "mac-as-username" is the
     * correct mode: RouterOS matches the client MAC against each hotspot user's
     * mac-address field. So the important part is NOT this setting — it is that
     * applyUser() stores the MAC on the user.
     */
    private static function macAuthMode(array $data): string
    {
        $mode = trim((string) ($data['macAuthMode'] ?? ''));
        $allowed = [
            'mac-as-username',
            'mac-as-username-and-password',
        ];
        return in_array($mode, $allowed, true) ? $mode : 'mac-as-username';
    }

    private function applyPool(array $data): array
    {
        $existing = $this->find($this->router->command('/ip/pool/print'), 'name', (string) $data['name']);
        if (!$existing) {
            $this->router->command('/ip/pool/add', ['name' => $data['name'], 'ranges' => $data['range']]);
        }
        return ['message' => 'Client IP pool প্রস্তুত হয়েছে।'];
    }

    private function applyServer(array $data): array
    {
        // Step 03 owns the Hotspot *server* only. The profile is created here so
        // the server can reference it, but every login/portal setting lives in
        // Step 06 (Server Profile) - verified against RouterOS 7.16.2 where
        // dns-name, html-directory, mac-auth-mode and login-by are profile-only
        // properties and are rejected by /ip/hotspot.
        $profile = $this->find($this->safe('/ip/hotspot/profile/print'), 'name', (string) $data['profileName']);
        $profileValues = [
            'hotspot-address' => $data['gateway'],
        ];
        $profile
            ? $this->router->command('/ip/hotspot/profile/set', ['.id' => $profile['.id']] + $profileValues)
            : $this->router->command('/ip/hotspot/profile/add', ['name' => $data['profileName']] + $profileValues);

        $network = $this->find($this->safe('/ip/dhcp-server/network/print'), 'address', (string) $data['network']);
        $networkValues = [
            'gateway' => $data['gateway'],
            'dns-server' => $data['gateway'],
            'comment' => 'Mikroitk Configure - Hotspot',
        ];
        $network
            ? $this->router->command('/ip/dhcp-server/network/set', ['.id' => $network['.id']] + $networkValues)
            : $this->router->command('/ip/dhcp-server/network/add', ['address' => $data['network']] + $networkValues);

        $dhcpName = $data['serverName'] . '-dhcp';
        $dhcp = $this->find($this->safe('/ip/dhcp-server/print'), 'name', $dhcpName);
        $dhcpValues = [
            'interface' => $data['interface'],
            'address-pool' => $data['pool'],
            'lease-time' => '1h',
            'disabled' => 'no',
        ];
        $dhcp
            ? $this->router->command('/ip/dhcp-server/set', ['.id' => $dhcp['.id']] + $dhcpValues)
            : $this->router->command('/ip/dhcp-server/add', ['name' => $dhcpName] + $dhcpValues);

        $hotspot = $this->find($this->safe('/ip/hotspot/print'), 'name', (string) $data['serverName']);
        $hotspotValues = [
            'interface' => $data['interface'],
            'address-pool' => $data['pool'],
            'profile' => $data['profileName'],
            'disabled' => 'no',
        ];
        foreach (['idle-timeout', 'keepalive-timeout', 'login-timeout'] as $timeoutField) {
            $value = trim((string) ($data[$timeoutField] ?? ''));
            if ($value !== '' && $value !== 'none') {
                $hotspotValues[$timeoutField] = $value;
            }
        }
        $hotspot
            ? $this->router->command('/ip/hotspot/set', ['.id' => $hotspot['.id']] + $hotspotValues)
            : $this->router->command('/ip/hotspot/add', ['name' => $data['serverName']] + $hotspotValues);

        if (trim((string) ($data['walledGarden'] ?? '')) !== '') {
            $this->ensureWalledGardenHosts((string) $data['walledGarden']);
        }

        $dns = implode(',', array_filter(array_map('trim', explode(',', (string) ($data['dnsServers'] ?? '')))));
        $dnsSettings = ['allow-remote-requests' => 'yes'];
        if ($dns !== '') {
            $dnsSettings['servers'] = $dns;
        }
        $this->router->command('/ip/dns/set', $dnsSettings);

        if (($data['masquerade'] ?? true) && !$this->findByComment($this->safe('/ip/firewall/nat/print'), 'Mikroitk Configure - Hotspot NAT')) {
            $this->router->command('/ip/firewall/nat/add', [
                'chain' => 'srcnat',
                'src-address' => $data['network'],
                'action' => 'masquerade',
                'comment' => 'Mikroitk Configure - Hotspot NAT',
            ]);
        }
        return ['message' => 'DHCP, DNS, NAT Hotspot server তৈরি হয়েছে।'];
    }

    private function applyProfile(array $data): array
    {
        $existing = [];
        foreach ($this->safe('/ip/hotspot/user/profile/print') as $profile) {
            $existing[(string) ($profile['name'] ?? '')] = (string) ($profile['.id'] ?? '');
        }

        $created = 0;
        $updated = 0;
        $names = [];
        foreach ($this->requestedProfiles($data) as $row) {
            $attributes = [
                'shared-users' => max(1, (int) $row['sharedUsers']),
                'rate-limit' => $row['rateLimit'],
            ];
            if (isset($existing[$row['name']])) {
                $this->router->command(
                    '/ip/hotspot/user/profile/set',
                    ['.id' => $existing[$row['name']]] + $attributes
                );
                $updated++;
            } else {
                $this->router->command('/ip/hotspot/user/profile/add', ['name' => $row['name']] + $attributes);
                $created++;
            }
            $names[] = $row['name'];
        }

        $total = count($names);
        $message = $total === 1
            ? 'Speed/user profile save হয়েছে।'
            : sprintf(
                '%dটি speed package save হয়েছে (%dটি নতুন, %dটি update)।',
                $total,
                $created,
                $updated
            );

        return [
            'message' => $message,
            'created' => $created,
            'updated' => $updated,
            'names' => $names,
        ];
    }

    private function applyUser(array $data): array
    {
        $user = $this->find($this->safe('/ip/hotspot/user/print'), 'name', (string) $data['name']);
        $attributes = [
            'password' => $data['password'],
            'profile' => $data['profile'],
            'server' => $data['server'] ?: 'all',
        ];
        // A voucher only auto-logs-in by MAC when the user row itself carries the MAC.
        // Without this, mac-as-password has nothing to match the client against.
        $mac = self::normalizeMac((string) ($data['macAddress'] ?? ''));
        if ($mac !== '') {
            $attributes['mac-address'] = $mac;
        }
        if ($user) {
            $this->router->command('/ip/hotspot/user/set', ['.id' => $user['.id']] + $attributes);
        } else {
            $this->router->command('/ip/hotspot/user/add', ['name' => $data['name']] + $attributes);
        }
        return ['message' => 'প্রথম Hotspot user তৈরি হয়েছে।'
            . ($mac !== '' ? " (MAC {$mac} বাঁধা হয়েছে — MAC auto-login কাজ করবে।)" : '')];
    }

    /** Normalise user input to RouterOS MAC form (C6:54:1B:DE:27:6F). */
    private static function normalizeMac(string $mac): string
    {
        $hex = strtolower(preg_replace('/[^0-9a-fA-F]/', '', $mac) ?? '');
        if (strlen($hex) !== 12) {
            return '';
        }
        return strtoupper(implode(':', str_split($hex, 2)));
    }

    /**
     * Validate the Hotspot server profile (step 06).
     *
     * This is the step that decides how a client is allowed to log in, so the
     * warnings here are deliberately explicit about the consequence of each choice
     * instead of just reporting a pass/fail.
     */
    private function analyzeServerProfile(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['profileName'] ?? ''));
        if ($name === '') {
            $errors[] = 'Server profile name প্রয়োজন।';
        }

        $profile = $name !== ''
            ? $this->find($this->safe('/ip/hotspot/profile/print'), 'name', $name)
            : null;
        if ($name !== '' && $profile === null) {
            $errors[] = "Server profile `{$name}` রাউটারে পাওয়া যায়নি। আগে Step 03 (Hotspot Server) save করুন।";
        }

        $loginBy = $this->parseLoginBy($data);
        if ($loginBy === []) {
            $errors[] = 'অন্তত একটি login method নির্বাচন করুন; নাহলে কোনো client login করতে পারবে না। '
                . 'এই প্যানেলের "Login method" ঘরে অন্তত একটি বাক্সে টিক দিন। '
                . 'সাধারণ ব্যবহারের জন্য `MAC` (password ছাড়া auto-login), `Cookie` (মনে রাখা থাকে) '
                . 'এবং `HTTP-PAP` (user name + password) — এই তিনটি চালু রাখুন।';
        }

        $dnsName = trim((string) ($data['dnsName'] ?? ''));
        if ($dnsName === '') {
            $errors[] = 'Login DNS name প্রয়োজন (যেমন login.hotspot.local)।';
        } elseif (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $dnsName)) {
            $errors[] = "Login DNS name `{$dnsName}` একটি valid hostname নয়।";
        }

        $gateway = trim((string) ($data['gateway'] ?? ''));
        if ($gateway !== '' && !filter_var($gateway, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $errors[] = "Hotspot gateway `{$gateway}` সঠিক IPv4 নয়।";
        }

        $macMode = self::macAuthMode($data);
        $macPassword = trim((string) ($data['macAuthPassword'] ?? ''));
        $macOn = in_array('mac', $loginBy, true) || in_array('mac-cookie', $loginBy, true);
        if ($macOn) {
            if ($macMode === 'mac-as-username-and-password' && $macPassword === '') {
                $errors[] = 'mac-as-username-and-password mode-এ `mac-auth-password` খালি রাখা যাবে না।';
            }
            // mac-as-username matches the client MAC against each user's mac-address
            // field, so the mode is fine — the user's MAC binding is what matters.
            $bound = 0;
            foreach ($this->safe('/ip/hotspot/user/print') as $user) {
                if (trim((string) ($user['mac-address'] ?? '')) !== '') {
                    $bound++;
                }
            }
            if ($bound === 0) {
                $warnings[] = 'MAC auto-login চালু, কিন্তু রাউটারে কোনো user-এর `mac-address` সেট করা নেই। MAC auto-login কাজ করতে user-এর সাথে MAC বাঁধতে হবে (Step 05, অথবা billing panel)।';
            }
        } elseif (trim((string) ($data['macAuthPassword'] ?? '')) !== '') {
            $warnings[] = 'MAC login নির্বাচন করা নেই, তাই `mac-auth-password` কাজে লাগবে না।';
        }

        if ($loginBy !== []
            && !in_array('cookie', $loginBy, true)
            && !in_array('mac-cookie', $loginBy, true)
        ) {
            $warnings[] = 'Cookie login বন্ধ থাকলে client প্রতিবার browser খুললেই আর কার user name ও password দিতে হবে।';
        }
        $cookieLife = trim((string) ($data['httpCookieLifetime'] ?? ''));
        if ($cookieLife !== '' && $cookieLife !== '0' && !preg_match('/^\d+[dhms]$/', $cookieLife)) {
            $errors[] = 'HTTP cookie lifetime `3d`, `1h`, `30m` এর মতো format-এ দিন।';
        }

        $htmlDirectory = trim((string) ($data['htmlDirectory'] ?? ''));

        // Analyze never receives the base64 payload, so the browser sends a light
        // "uploadsPending" manifest (paths + sizes) instead. When files are queued
        // the directory is allowed to be missing because upload will create it.
        $pending = is_array($data['uploadsPending'] ?? null) ? $data['uploadsPending'] : [];
        $pendingCount = count($pending);

        if ($htmlDirectory !== '') {
            $found = false;
            foreach ($this->safe('/file/print') as $file) {
                if (($file['type'] ?? '') === 'directory' && ($file['name'] ?? '') === $htmlDirectory) {
                    $found = true;
                    break;
                }
            }
            if (!$found && $pendingCount > 0) {
                $warnings[] = "Login page directory `{$htmlDirectory}` এখনো রাউটারে নেই, তবে {$pendingCount}টি ফাইল আপলোডের জন্য সংযুক্ত আছে — Apply করলে directory তৈরি হয়ে ফাইলগুলো বসবে।";
            } elseif (!$found) {
                $errors[] = "Login page directory `{$htmlDirectory}` রাউটারে নেই। নিচের upload থেকে ফাইলগুলো আগে আপলোড করুন, অথবা `htmlDirectory` খালি রাখুন (রাউটারের default login page ব্যবহার হবে)।";
            }
        }

        $files = is_array($data['uploads'] ?? null) ? $data['uploads'] : [];
        $manifest = $files !== [] ? $files : $pending;
        $totalBytes = 0;
        foreach ($manifest as $file) {
            $path = (string) ($file['path'] ?? '');
            if ($path === '' || str_contains($path, '..')) {
                $errors[] = "আপলোড করা ফাইলের path অবৈধ: `{$path}`।";
                continue;
            }
            $size = (int) ($file['size'] ?? 0);
            $totalBytes += $size;
            if ($size > self::MAX_UPLOAD_BYTES) {
                $errors[] = "`{$path}` সর্বোচ্চ " . round(self::MAX_UPLOAD_BYTES / 1024) . ' KB লম্বা হতে পারে।';
            }
        }
        if (count($manifest) > self::MAX_UPLOAD_FILES) {
            $errors[] = 'একসাথে সর্বোচ্চ ' . self::MAX_UPLOAD_FILES . 'টি ফাইল আপলোড করা যাবে।';
        }
        if ($totalBytes > self::MAX_UPLOAD_TOTAL_BYTES) {
            $errors[] = 'সব ফাইল মিলিয়ে সর্বোচ্চ '
                . round(self::MAX_UPLOAD_TOTAL_BYTES / 1024 / 1024, 1) . ' MB হতে পারে।';
        }

        return $this->report($errors, $warnings, [
            'loginBy' => implode(',', $loginBy),
            'macAuthMode' => $macMode,
            'htmlDirectory' => $htmlDirectory,
            'uploadCount' => count($manifest),
        ]);
    }

    /**
     * Apply the Hotspot server profile plus the login-page file upload.
     *
     * RouterOS has no "replace directory" concept, so uploaded files are written
     * individually via /file/add (name + contents) and then html-directory is
     * pointed at them. /file/put is not available on RouterOS 7.16.2.
     */
    private function applyServerProfile(array $data): array
    {
        $name = trim((string) $data['profileName']);
        $profile = $this->find($this->safe('/ip/hotspot/profile/print'), 'name', $name);
        if ($profile === null) {
            throw new InvalidArgumentException("Server profile `{$name}` পাওয়া যায়নি। আগে Step 03 save করুন।");
        }

        $htmlDirectory = trim((string) ($data['htmlDirectory'] ?? ''));
        $uploaded = $this->uploadFiles($data, $htmlDirectory);

        $loginBy = $this->parseLoginBy($data);
        $attributes = [
            '.id' => $profile['.id'],
            'login-by' => implode(',', $loginBy),
            'mac-auth-mode' => self::macAuthMode($data),
        ];
        $dnsName = trim((string) ($data['dnsName'] ?? ''));
        if ($dnsName !== '') {
            $attributes['dns-name'] = $dnsName;
        }
        $gateway = trim((string) ($data['gateway'] ?? ''));
        if ($gateway !== '') {
            $attributes['hotspot-address'] = $gateway;
        }
        if ($htmlDirectory !== '') {
            $attributes['html-directory'] = $htmlDirectory;
        }
        $cookieLife = trim((string) ($data['httpCookieLifetime'] ?? ''));
        if ($cookieLife !== '') {
            $attributes['http-cookie-lifetime'] = $cookieLife;
        }
        $macPassword = trim((string) ($data['macAuthPassword'] ?? ''));
        $attributes['mac-auth-password'] = $macPassword;

        if (isset($data['useRadius'])) {
            $attributes['use-radius'] = $this->yesNo($data['useRadius']);
        }
        // NOTE: there is no settable "https" property on /ip/hotspot or
        // /ip/hotspot/profile in RouterOS 7.16.2 - sending it traps with
        // "unknown parameter name". HTTPS is reached through the login-by
        // "https" value instead, which the user can tick in the form.

        $this->router->command('/ip/hotspot/profile/set', $attributes);

        $message = 'Server profile আপডেট হয়েছে।';
        if ($uploaded > 0) {
            $message = "{$uploaded}টি ফাইল আপলোড হয়েছে এবং server profile আপডেট হয়েছে।";
        }
        return ['message' => $message, 'uploaded' => $uploaded, 'htmlDirectory' => $htmlDirectory];
    }

    /**
     * Upload login-page files to the router.
     *
     * $data['uploads'] is a list of ['path' => ..., 'contents' => base64].
     * The first path segment is used as the target directory so a folder picked in
     * the browser lands as a RouterOS directory, which is what html-directory needs.
     */
    private function uploadFiles(array $data, ?string &$htmlDirectory = null): int
    {
        $uploads = is_array($data['uploads'] ?? null) ? $data['uploads'] : [];
        if ($uploads === []) {
            return 0;
        }
        if (count($uploads) > self::MAX_UPLOAD_FILES) {
            throw new \RuntimeException('একসাথে সর্বোচ্চ ' . self::MAX_UPLOAD_FILES . 'টি ফাইল আপলোড করা যাবে।');
        }

        $count = 0;
        $created = [];
        $totalBytes = 0;
        $existingFiles = [];
        foreach ($this->safe('/file/print') as $file) {
            $existingFiles[(string) ($file['name'] ?? '')] = (string) ($file['type'] ?? '');
        }
        // Create the whole directory chain first: /file/put does not reliably
        // create intermediate directories on every RouterOS build.
        $dirs = [];
        foreach ($uploads as $file) {
            $path = ltrim(str_replace('\\', '/', (string) ($file['path'] ?? '')), '/');
            if ($path === '' || str_contains($path, '..')) {
                continue;
            }
            $parts = explode('/', $path);
            array_pop($parts);
            for ($i = 1; $i <= count($parts); $i++) {
                $dirs[implode('/', array_slice($parts, 0, $i))] = true;
            }
        }
        foreach (array_keys($dirs) as $dir) {
            if (($existingFiles[$dir] ?? '') === 'directory') {
                continue;
            }
            $this->router->command('/file/add', ['name' => $dir, 'type' => 'directory']);
            $created[explode('/', $dir)[0]] = true;
        }

        foreach ($uploads as $file) {
            $path = ltrim(str_replace('\\', '/', (string) ($file['path'] ?? '')), '/');
            if ($path === '' || str_contains($path, '..')) {
                continue;
            }
            $contents = base64_decode((string) ($file['contents'] ?? ''), true);
            if ($contents === false) {
                continue;
            }
            $size = strlen($contents);
            if ($size > self::MAX_UPLOAD_BYTES) {
                throw new \RuntimeException("`{$path}` ফাইলটি সর্বোচ্চ "
                    . round(self::MAX_UPLOAD_BYTES / 1024) . ' KB লম্বা হতে পারে।');
            }
            $totalBytes += $size;
            if ($totalBytes > self::MAX_UPLOAD_TOTAL_BYTES) {
                throw new \RuntimeException('সব ফাইল মিলিয়ে সর্বোচ্চ '
                    . round(self::MAX_UPLOAD_TOTAL_BYTES / 1024 / 1024, 1) . ' MB হতে পারে।');
            }
            // /file/put does not exist on RouterOS 7.16.2 ("no such command"),
            // and /file/add refuses to overwrite. So remove the old file by .id
            // and re-create it with its contents.
            if (isset($existingFiles[$path]) && $existingFiles[$path] !== 'directory') {
                $old = $this->find($this->safe('/file/print'), 'name', $path);
                if ($old !== null) {
                    $this->router->command('/file/remove', ['.id' => $old['.id']]);
                }
                unset($existingFiles[$path]);
            }
            $this->router->command('/file/add', ['name' => $path, 'contents' => $contents]);
            $existingFiles[$path] = 'file';
            $count++;
            $top = explode('/', $path)[0];
            if ($top !== '' && !str_contains($top, '.')) {
                $created[$top] = true;
            }
        }

        if ($htmlDirectory === null || $htmlDirectory === '') {
            $createdDirs = array_keys($created);
            if ($createdDirs !== []) {
                $htmlDirectory = $createdDirs[0];
            }
        }
        return $count;
    }

    /** @return string[] */
    private function parseLoginBy(array $data): array
    {
        // Verified on RouterOS 7.16.2: login-by accepts mac, cookie, mac-cookie,
        // http-chap, http-pap and https. "radius" is rejected there, so RADIUS
        // login is controlled by the separate use-radius property instead.
        $allowed = ['mac', 'cookie', 'http-chap', 'http-pap', 'mac-cookie', 'https'];
        $raw = $data['loginBy'] ?? [];
        if (is_string($raw)) {
            $raw = array_map('trim', explode(',', $raw));
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $item) {
            $item = strtolower(trim((string) $item));
            if (in_array($item, $allowed, true) && !in_array($item, $out, true)) {
                $out[] = $item;
            }
        }
        // RouterOS rejects https/radius unless explicitly present, and cookie methods
        // are meaningless on their own, so keep the order stable for readability.
        return $out;
    }

    private function suggestInterface(array $interfaces): ?string
    {
        foreach ($interfaces as $interface) {
            if ($interface['free'] && $interface['name'] !== 'ether1') {
                return $interface['name'];
            }
        }
        return null;
    }

    /* ---------------------------------------------------------------------
       Live object manager: list / save / delete / diagnose / auto-fix
       --------------------------------------------------------------------- */

    private const MAX_UPLOAD_FILES = 50;
    private const MAX_UPLOAD_BYTES = 512 * 1024;
    private const MAX_UPLOAD_TOTAL_BYTES = 4 * 1024 * 1024;

    private const COMMAND_FOR_TYPE = [
        'servers' => '/ip/hotspot',
        'serverProfiles' => '/ip/hotspot/profile',
        'userProfiles' => '/ip/hotspot/user/profile',
        'users' => '/ip/hotspot/user',
        'pools' => '/ip/pool',
        'walledGarden' => '/ip/hotspot/walled-garden',
        'walledGardenIp' => '/ip/hotspot/walled-garden/ip',
        'dhcpNetworks' => '/ip/dhcp-server/network',
        'actives' => '/ip/hotspot/active',
        'hosts' => '/ip/hotspot/host',
    ];

    private const FIELDS_FOR_TYPE = [
        'servers' => ['name', 'interface', 'address-pool', 'profile', 'addresses-per-mac', 'idle-timeout', 'keepalive-timeout', 'login-timeout', 'HTTPS', 'disabled'],
        'serverProfiles' => ['name', 'hotspot-address', 'dns-name', 'html-directory', 'login-by', 'mac-auth-mode', 'mac-auth-password', 'http-cookie-lifetime', 'use-radius'],
        'userProfiles' => ['name', 'shared-users', 'rate-limit', 'add-mac-cookie', 'idle-timeout', 'address-list'],
        'users' => ['name', 'password', 'profile', 'server', 'mac-address', 'limit-uptime', 'limit-bytes-total', 'comment'],
        'pools' => ['name', 'ranges'],
        'walledGarden' => ['dst-host', 'dst-port', 'action', 'comment'],
        'walledGardenIp' => ['address', 'action', 'comment'],
        'dhcpNetworks' => ['address', 'gateway', 'dns-server', 'comment'],
        'actives' => [],
        'hosts' => [],
    ];

    public function inventory(string $type): array
    {
        if ($type === 'dns') {
            return $this->safe('/ip/dns/print');
        }
        if ($type === 'files') {
            return $this->safe('/file/print');
        }
        if ($type === 'interfaces') {
            return $this->router->command('/interface/print');
        }
        if ($type === 'addresses') {
            return $this->router->command('/ip/address/print');
        }
        if ($type === 'nat') {
            return $this->safe('/ip/firewall/nat/print');
        }
        $command = self::COMMAND_FOR_TYPE[$type] ?? null;
        if ($command === null) {
            throw new InvalidArgumentException('Unknown object type.');
        }
        return $this->safe($command . '/print');
    }

    public function save(string $type, array $data): array
    {
        if ($type === 'dns') {
            $attributes = [];
            if (trim((string) ($data['servers'] ?? '')) !== '') {
                $attributes['servers'] = (string) $data['servers'];
            }
            if (isset($data['allow-remote-requests'])) {
                $attributes['allow-remote-requests'] = $this->yesNo($data['allow-remote-requests']);
            }
            if ($attributes === []) {
                throw new InvalidArgumentException('কোনো পরিবর্তন দেওয়া হয়নি।');
            }
            $this->router->command('/ip/dns/set', $attributes);
            return ['message' => 'DNS settings সংরক্ষিত হয়েছে।'];
        }

        $command = self::COMMAND_FOR_TYPE[$type] ?? null;
        $allowed = self::FIELDS_FOR_TYPE[$type] ?? null;
        if ($command === null || $allowed === null || $allowed === []) {
            throw new InvalidArgumentException('এই object type edit করা যায় না।');
        }

        $attributes = [];
        foreach ($allowed as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if (is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $attributes[$field] = $value;
            }
        }
        if ($attributes === []) {
            throw new InvalidArgumentException('কোনো পরিবর্তনযোগ্য ক্ষেত্র পাওয়া যায়নি।');
        }

        $id = (string) ($data['id'] ?? '');
        if ($id !== '') {
            $this->router->command($command . '/set', ['.id' => $id] + $attributes);
            return ['message' => 'Object আপডেট হয়েছে।'];
        }

        $this->assertUnique($command, $attributes, $type);
        $this->router->command($command . '/add', $attributes);
        return ['message' => 'নতুন object তৈরি হয়েছে।'];
    }

    public function remove(string $type, string $id): array
    {
        $command = self::COMMAND_FOR_TYPE[$type] ?? null;
        if ($command === null) {
            throw new InvalidArgumentException('এই object remove করা যায় না।');
        }
        if ($id === '') {
            throw new InvalidArgumentException('Remove করার object নির্বাচন করুন।');
        }
        $this->router->command($command . '/remove', ['.id' => $id]);
        return ['message' => 'Object remove করা হয়েছে।'];
    }

    /** One-click health scan of the whole Hotspot stack. */
    public function diagnose(): array
    {
        $checks = [];
        $servers = $this->safe('/ip/hotspot/print');
        $profiles = $this->safe('/ip/hotspot/profile/print');
        $users = $this->safe('/ip/hotspot/user/print');
        $dhcpServers = $this->safe('/ip/dhcp-server/print');
        $networks = $this->safe('/ip/dhcp-server/network/print');
        $addresses = $this->router->command('/ip/address/print');
        $pools = $this->router->command('/ip/pool/print');
        $nat = $this->safe('/ip/firewall/nat/print');
        $dns = $this->safe('/ip/dns/print');
        $walled = $this->safe('/ip/hotspot/walled-garden/print');
        $files = $this->safe('/file/print');

        $hotspotSubnets = [];

        if ($servers === []) {
            $checks[] = ['key' => 'no-server', 'label' => 'Hotspot server', 'status' => 'fail',
                'detail' => 'কোনো Hotspot server নেই। Hotspot Setup Wizard চালিয়ে setup করুন।'];
        }

        foreach ($servers as $server) {
            $iface = (string) ($server['interface'] ?? '');
            $serverName = (string) ($server['name'] ?? $iface);

            // Which IP is *actually* the hotspot gateway? An interface can carry several
            // addresses (e.g. a stale one plus the real hotspot subnet), so the first match
            // is not reliable. Prefer the server's own address, then the profile's
            // hotspot-address, and only then fall back to the first address on the interface.
            $serverProfile = null;
            foreach ($profiles as $candidate) {
                if (($candidate['name'] ?? '') === ($server['profile'] ?? '')) {
                    $serverProfile = $candidate;
                    break;
                }
            }
            $wanted = trim((string) ($server['address'] ?? ''));
            if ($wanted === '' && $serverProfile !== null) {
                $wanted = trim((string) ($serverProfile['hotspot-address'] ?? ''));
            }

            $gateway = '';
            $subnet = '';
            $fallbackCidr = '';
            foreach ($addresses as $address) {
                if (($address['interface'] ?? '') !== $iface) {
                    continue;
                }
                $cidr = (string) ($address['address'] ?? '');
                if ($cidr === '') {
                    continue;
                }
                if ($fallbackCidr === '') {
                    $fallbackCidr = $cidr;
                }
                if ($wanted !== '' && explode('/', $cidr)[0] === $wanted) {
                    $gateway = explode('/', $cidr)[0];
                    $subnet = $cidr;
                    break;
                }
            }
            if ($subnet === '' && $fallbackCidr !== '') {
                $gateway = explode('/', $fallbackCidr)[0];
                $subnet = $fallbackCidr;
            }

            if ($subnet === '') {
                $checks[] = ['key' => 'iface-ip', 'label' => "{$serverName} gateway IP", 'status' => 'fail',
                    'detail' => "{$iface} interface-এ কোনো IP address নেই; Step 1 থেকে save করুন।"];
                continue;
            }
            $hotspotSubnets[] = $subnet;
            $usableSubnet = $this->subnetCidr($subnet);

            $extraOnIface = 0;
            foreach ($addresses as $address) {
                if (($address['interface'] ?? '') === $iface && (string) ($address['address'] ?? '') !== $subnet) {
                    $extraOnIface++;
                }
            }
            $checks[] = ['key' => 'iface-ip-' . $iface, 'label' => "{$serverName} gateway IP", 'status' => 'ok',
                'detail' => "{$gateway} on {$iface}"
                    . ($extraOnIface > 0
                        ? " | সতর্কতা: {$iface}-এ আরও {$extraOnIface}টি অতিরিক্ত IP আছে; client DNS/gateway ঠিক থাকতে হলে সেগুলো সরান।"
                        : '')];

            $hasDhcp = false;
            foreach ($dhcpServers as $dhcp) {
                if (($dhcp['interface'] ?? '') === $iface && ($dhcp['disabled'] ?? 'false') === 'false') {
                    $hasDhcp = true;
                }
            }
            $checks[] = $hasDhcp
                ? ['key' => 'dhcp-' . $iface, 'label' => "{$serverName} DHCP server", 'status' => 'ok', 'detail' => "{$iface} তে active DHCP server আছে।"]
                : ['key' => 'dhcp-' . $iface, 'label' => "{$serverName} DHCP server", 'status' => 'fail',
                    'detail' => "{$iface} তে DHCP server নেই; client IP বণ্টন হবে না।"];

            $hasNetwork = false;
            foreach ($networks as $network) {
                if (($network['address'] ?? '') === $usableSubnet) {
                    $hasNetwork = true;
                }
            }
            if ($hasNetwork) {
                $checks[] = ['key' => 'network-' . $iface, 'label' => "{$serverName} DHCP network", 'status' => 'ok',
                    'detail' => "{$usableSubnet} gateway+DNS সহ সংজ্ঞায়িত।"];
            } else {
                $checks[] = ['key' => 'network-' . $iface, 'label' => "{$serverName} DHCP network", 'status' => 'fail',
                    'detail' => "{$usableSubnet} এর জন্য DHCP network নেই; gateway ও DNS broadcast হবে না।",
                    'fix' => 'dhcp-network',
                    'fixData' => ['entries' => [['interface' => $iface, 'network' => $usableSubnet, 'gateway' => $gateway]]]];
            }

            $hasPool = false;
            foreach ($pools as $pool) {
                if (($pool['name'] ?? '') === ($server['address-pool'] ?? '')) {
                    $hasPool = true;
                }
            }
            $checks[] = $hasPool
                ? ['key' => 'pool-' . $iface, 'label' => "{$serverName} address pool", 'status' => 'ok',
                    'detail' => 'Pool "' . ($server['address-pool'] ?? '') . '" পাওয়া যায়েছে।']
                : ['key' => 'pool-' . $iface, 'label' => "{$serverName} address pool", 'status' => 'fail',
                    'detail' => 'Pool "' . ($server['address-pool'] ?? '') . '" নেই।'];

            $profile = $serverProfile;
            if ($profile === null) {
                $checks[] = ['key' => 'profile-' . $iface, 'label' => "{$serverName} server profile", 'status' => 'fail',
                    'detail' => 'Server profile "' . ($server['profile'] ?? '') . '" পাওয়া যায়নি।'];
                continue;
            }

            $loginBy = strtolower((string) ($profile['login-by'] ?? ''));
            $profileName = (string) ($profile['name'] ?? '');
            if (str_contains($loginBy, 'mac')) {
                // mac-auth-mode only has two legal values in RouterOS 7.x
                // (mac-as-username, mac-as-username-and-password). An empty value
                // means the router is using its own default, which is
                // mac-as-username — that is correct for voucher + user mac-address.
                $macMode = trim((string) ($profile['mac-auth-mode'] ?? ''));
                $macPassword = trim((string) ($profile['mac-auth-password'] ?? ''));
                $effective = $macMode !== '' ? $macMode : 'mac-as-username (router default)';
                $unexpected = $macMode !== ''
                    && !in_array($macMode, ['mac-as-username', 'mac-as-username-and-password'], true);
                if ($unexpected) {
                    $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'fail',
                        'detail' => "mac-auth-mode = `{$macMode}` — RouterOS 7.x-এ এই মানটি নেই। বৈধ মান: mac-as-username অথবা mac-as-username-and-password।",
                        'fix' => 'login-by', 'fixData' => ['profiles' => [$profileName]]];
                } elseif ($macMode === 'mac-as-username-and-password' && $macPassword === '') {
                    $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'fail',
                        'detail' => 'mac-auth-mode = mac-as-username-and-password কিন্তু mac-auth-password খালি, তাই কোনো MAC login কাজ করবে না।',
                        'fix' => 'login-by', 'fixData' => ['profiles' => [$profileName]]];
                } else {
                    // mac-as-username matches the client MAC against each hotspot user's
                    // mac-address field, so a MAC-bound user is what actually enables it.
                    $bound = 0;
                    foreach ($users as $user) {
                        if (trim((string) ($user['mac-address'] ?? '')) !== '') {
                            $bound++;
                        }
                    }
                    $detail = 'login-by: ' . ($profile['login-by'] ?? '') . ' | mac-auth-mode: ' . $effective
                        . ' | MAC বাঁধা user: ' . $bound;
                    if ($bound === 0) {
                        $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'warn',
                            'detail' => $detail . ' — MAC auto-login চালু আছে, কিন্তু কোনো user-এর mac-address সেট করা নেই। Step 05 বা billing panel থেকে user-এর MAC বাঁধলে password ছাড়াই auto-login হবে।',
                            'fix' => 'login-by', 'fixData' => ['profiles' => [$profileName]]];
                    } else {
                        $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'ok',
                            'detail' => $detail . ' — MAC auto-login প্রস্তুত।'];
                    }
                }
            } elseif (str_contains($loginBy, 'cookie')) {
                $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'warn',
                    'detail' => 'cookie আছে, কিন্তু MAC auto-login নেই। প্রথমবার login করলেই cookie auto-login কাজ করবে।',
                    'fix' => 'login-by', 'fixData' => ['profiles' => [$profileName]]];
            } else {
                $checks[] = ['key' => 'autologin-' . $iface, 'label' => "{$serverName} auto-login (MAC)", 'status' => 'fail',
                    'detail' => 'login-by তে MAC/cookie নেই; auto-login কাজ করবে না।',
                    'fix' => 'login-by', 'fixData' => ['profiles' => [$profileName]]];
            }

            $htmlDirectory = trim((string) ($profile['html-directory'] ?? ''));
            if ($htmlDirectory === '') {
                $checks[] = ['key' => 'html-' . $iface, 'label' => "{$serverName} login page files", 'status' => 'warn',
                    'detail' => 'html-directory সেট করা নেই; router-এর default login page ব্যবহৃত হবে।'];
            } else {
                $dirExists = false;
                foreach ($files as $file) {
                    if (($file['type'] ?? '') === 'directory' && ($file['name'] ?? '') === $htmlDirectory) {
                        $dirExists = true;
                    }
                }
                $checks[] = $dirExists
                    ? ['key' => 'html-' . $iface, 'label' => "{$serverName} login page files", 'status' => 'ok',
                        'detail' => "Directory '{$htmlDirectory}' router-এ আছে।"]
                    : ['key' => 'html-' . $iface, 'label' => "{$serverName} login page files", 'status' => 'fail',
                        'detail' => "Directory '{$htmlDirectory}' router-এ নেই; Winbox/FTP দিয়ে login folder upload করুন।"];
            }
        }

        $remoteDns = str_contains(strtolower((string) ($dns['allow-remote-requests'] ?? '')), 'true')
            || ($dns['allow-remote-requests'] ?? '') === 'yes';
        $checks[] = $remoteDns
            ? ['key' => 'dns', 'label' => 'DNS resolver', 'status' => 'ok', 'detail' => 'allow-remote-requests = yes']
            : ['key' => 'dns', 'label' => 'DNS resolver', 'status' => 'fail',
                'detail' => 'client-রা router কে DNS হিসেবে ব্যবহার করতে পারবে না (allow-remote-requests বন্ধ)।',
                'fix' => 'dns', 'fixData' => []];

        foreach (array_unique($hotspotSubnets) as $subnet) {
            $found = false;
            foreach ($nat as $rule) {
                if (($rule['chain'] ?? '') === 'srcnat' && ($rule['action'] ?? '') === 'masquerade'
                    && ($rule['src-address'] ?? '') === $subnet) {
                    $found = true;
                }
            }
            if ($found) {
                $checks[] = ['key' => 'nat-' . $subnet, 'label' => "{$subnet} masquerade NAT", 'status' => 'ok',
                    'detail' => 'Hotspot subnet এর জন্য masquerade rule আছে।'];
            } else {
                $checks[] = ['key' => 'nat-' . $subnet, 'label' => "{$subnet} masquerade NAT", 'status' => 'fail',
                    'detail' => 'Masquerade NAT নেই; hotspot client internet পাবে না।',
                    'fix' => 'nat', 'fixData' => ['subnets' => [$subnet]]];
            }
        }

        $walledHosts = [];
        foreach ($walled as $rule) {
            $host = strtolower(ltrim((string) ($rule['dst-host'] ?? ''), '*'));
            if ($host !== '') {
                $walledHosts[] = $host;
            }
        }
        $portalHosts = $this->detectPortalHosts($files, $profiles);
        if ($portalHosts !== []) {
            $missing = [];
            foreach ($portalHosts as $portalHost) {
                $portalHostLower = strtolower($portalHost);
                $allowed = false;
                foreach ($walledHosts as $allowedHost) {
                    if ($allowedHost === $portalHostLower || str_ends_with($portalHostLower, '.' . $allowedHost)) {
                        $allowed = true;
                    }
                }
                if (!$allowed) {
                    $missing[] = $portalHost;
                }
            }
            if ($missing === []) {
                $checks[] = ['key' => 'walled', 'label' => 'Walled garden (billing portal)', 'status' => 'ok',
                    'detail' => implode(', ', $portalHosts) . ' reachable before login.'];
            } else {
                $checks[] = ['key' => 'walled', 'label' => 'Walled garden (billing portal)', 'status' => 'fail',
                    'detail' => 'Login page ব্যাহার্য হবে, কিন্তু client login-এর আগে এই host(s) পাবে না: ' . implode(', ', $missing),
                    'fix' => 'walled-garden', 'fixData' => ['hosts' => $missing]];
            }
        }

        return ['checks' => $checks];
    }

    /** Apply a fix suggestion produced by diagnose(). */
    public function applyFix(string $fix, array $data = []): array
    {
        if ($fix === 'dns') {
            $dns = $this->safe('/ip/dns/print');
            $attributes = ['allow-remote-requests' => 'yes'];
            if (trim((string) ($dns['servers'] ?? '')) === '') {
                $attributes['servers'] = '8.8.8.8,1.1.1.1';
            }
            $this->router->command('/ip/dns/set', $attributes);
            return ['message' => 'DNS resolver চালু হয়েছে।'];
        }

        if ($fix === 'login-by') {
            $profiles = is_array($data['profiles'] ?? null) ? $data['profiles'] : [];
            foreach ($this->safe('/ip/hotspot/profile/print') as $profile) {
                if (in_array((string) ($profile['name'] ?? ''), $profiles, true)) {
                    $this->router->command('/ip/hotspot/profile/set', [
                        '.id' => $profile['.id'],
                        'login-by' => 'mac,cookie,http-chap,http-pap,mac-cookie',
                        // RouterOS 7.x only accepts mac-as-username / mac-as-username-and-password.
                        'mac-auth-mode' => self::macAuthMode($data),
                    ]);
                }
            }
            return ['message' => 'MAC/cookie auto-login enable করা হয়েছে। MAC auto-login চালু করতে user-এর mac-address বাঁধতে হবে।'];
        }

        if ($fix === 'walled-garden') {
            $hosts = is_array($data['hosts'] ?? null) ? $data['hosts'] : [];
            $this->ensureWalledGardenHosts(implode(',', $hosts));
            return ['message' => 'Walled garden rules তৈরি হয়েছে (port 80 + 443)।'];
        }

        if ($fix === 'nat') {
            $subnets = is_array($data['subnets'] ?? null) ? $data['subnets'] : [];
            foreach (array_unique($subnets) as $subnet) {
                $exists = false;
                foreach ($this->safe('/ip/firewall/nat/print') as $rule) {
                    if (($rule['chain'] ?? '') === 'srcnat' && ($rule['action'] ?? '') === 'masquerade' && ($rule['src-address'] ?? '') === $subnet) {
                        $exists = true;
                    }
                }
                if (!$exists) {
                    $this->router->command('/ip/firewall/nat/add', [
                        'chain' => 'srcnat', 'src-address' => $subnet, 'action' => 'masquerade',
                        'comment' => 'Mikroitk Configure - Hotspot NAT',
                    ]);
                }
            }
            return ['message' => 'Masquerade NAT rules তৈরি হয়েছে।'];
        }

        if ($fix === 'dhcp-network') {
            $entries = is_array($data['entries'] ?? null) ? $data['entries'] : [];
            foreach ($entries as $entry) {
                if (trim((string) ($entry['network'] ?? '')) === '' || trim((string) ($entry['gateway'] ?? '')) === '') {
                    continue;
                }
                $exists = false;
                foreach ($this->safe('/ip/dhcp-server/network/print') as $network) {
                    if (($network['address'] ?? '') === $entry['network']) {
                        $exists = true;
                    }
                }
                if (!$exists) {
                    $this->router->command('/ip/dhcp-server/network/add', [
                        'address' => $entry['network'],
                        'gateway' => $entry['gateway'],
                        'dns-server' => $entry['gateway'],
                        'comment' => 'Mikroitk Configure - Hotspot',
                    ]);
                }
            }
            return ['message' => 'DHCP network (gateway + DNS) তৈরি হয়েছে।'];
        }

        throw new InvalidArgumentException('Unknown fix action.');
    }

    private function detectPortalHosts(array $files, array $profiles): array
    {
        $directories = [];
        foreach ($profiles as $profile) {
            $dir = trim((string) ($profile['html-directory'] ?? ''));
            if ($dir !== '') {
                $directories[] = $dir;
            }
        }
        $hosts = [];
        foreach ($files as $file) {
            if (($file['type'] ?? '') !== '.html file' || !str_ends_with((string) ($file['name'] ?? ''), '/login.html')) {
                continue;
            }
            $name = (string) ($file['name'] ?? '');
            $pos = (int) strrpos($name, '/');
            if ($pos <= 0) {
                continue;
            }
            $directory = substr($name, 0, $pos);
            if ($directory !== '' && !in_array($directory, $directories, true)) {
                continue;
            }
            $contents = (string) ($file['contents'] ?? '');
            if (preg_match_all('/https?:\/\/([A-Za-z0-9.-]+)(?::\d+)?/i', $contents, $matches)) {
                foreach ($matches[1] as $host) {
                    if (str_contains((string) $host, '$')) {
                        continue;
                    }
                    if (str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP)) {
                        $hosts[] = strtolower($host);
                    }
                }
            }
        }
        return array_values(array_unique($hosts));
    }

    private function ensureWalledGardenHosts(string $input): void
    {
        $existing = $this->safe('/ip/hotspot/walled-garden/print');
        foreach ($this->parseHostList($input) as $host) {
            foreach (['80', '443'] as $port) {
                $present = false;
                foreach ($existing as $rule) {
                    if (strtolower(ltrim((string) ($rule['dst-host'] ?? ''), '*')) === strtolower(ltrim($host, '*'))
                        && (string) ($rule['dst-port'] ?? '') === $port
                        && ($rule['action'] ?? '') === 'allow') {
                        $present = true;
                    }
                }
                if ($present) {
                    continue;
                }
                $this->router->command('/ip/hotspot/walled-garden/add', [
                    'dst-host' => $this->wildcardHost($host),
                    'dst-port' => $port,
                    'action' => 'allow',
                    'comment' => 'Mikroitk Configure - billing portal',
                ]);
            }
        }
    }

    private function parseHostList(string $input): array
    {
        $hosts = [];
        foreach (explode(',', $input) as $item) {
            $host = trim($item);
            if ($host !== '') {
                $hosts[] = $host;
            }
        }
        return $hosts;
    }

    private function wildcardHost(string $host): string
    {
        if (str_starts_with($host, '*')) {
            return $host;
        }
        return '*' . $host;
    }

    private function assertUnique(string $command, array $attributes, string $type): void
    {
        $nameField = match ($type) {
            'walledGarden' => 'dst-host',
            'walledGardenIp' => 'address',
            default => 'name',
        };
        if (!isset($attributes[$nameField]) || $attributes[$nameField] === '') {
            return;
        }
        foreach ($this->safe($command . '/print') as $row) {
            if (($row[$nameField] ?? '') === $attributes[$nameField]) {
                throw new InvalidArgumentException("{$attributes[$nameField]} নামে object আগে থেকেই আছে। Edit করুন।");
            }
        }
    }

    private function yesNo(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        $value = strtolower(trim((string) $value));
        return in_array($value, ['yes', 'true', '1', 'on'], true) ? 'yes' : 'no';
    }

    private function subnetCidr(string $cidr): string
    {
        $errors = [];
        $network = $this->parseCidr($cidr, $errors);
        return $network ? "{$network['network']}/{$network['prefix']}" : $cidr;
    }

    private function suggestSubnet(array $addresses): string
    {
        foreach ([10, 20, 30, 40, 50, 60, 70, 80, 90, 100] as $third) {
            $candidate = "192.168.{$third}.1/24";
            $busy = false;
            foreach ($addresses as $address) {
                if ($this->cidrOverlap($candidate, $address['address'] ?? '')) {
                    $busy = true;
                }
            }
            if (!$busy) {
                return $candidate;
            }
        }
        return '10.20.30.1/24';
    }

    /** বড়-ছোট বেশ কয়েকটি conflict-free subnet বিকল্প তৈরি করে। */
    private function suggestSubnets(array $addresses): array
    {
        $occupied = [];
        foreach ($addresses as $address) {
            $ignored = [];
            $parsed = $this->parseCidr((string) ($address['address'] ?? ''), $ignored);
            if ($parsed) {
                $occupied[] = "{$parsed['network']}/{$parsed['prefix']}";
            }
        }
        $bases = ['10.10.10', '10.20.20', '172.16.16', '192.168.10'];
        $prefixes = [28, 26, 25, 24, 23, 22, 21, 20, 19, 18, 17, 16];
        $options = [];
        foreach ($bases as $base) {
            foreach ($prefixes as $prefix) {
                $gateway = "{$base}.1";
                $candidate = "{$gateway}/{$prefix}";
                $busy = false;
                foreach ($occupied as $existing) {
                    if ($this->cidrOverlap($candidate, $existing)) {
                        $busy = true;
                        break;
                    }
                }
                if ($busy) {
                    continue;
                }
                $capacity = (1 << (32 - $prefix)) - 3;
                $options[] = [
                    'value' => $candidate,
                    'gateway' => $gateway,
                    'prefix' => $prefix,
                    'capacity' => $capacity,
                    'label' => "{$candidate} · {$capacity} client",
                ];
            }
        }
        $suggested = $this->suggestSubnet($addresses);
        if (!in_array($suggested, array_column($options, 'value'), true)) {
            [$host, $prefix] = explode('/', $suggested, 2);
            $capacity = (1 << (32 - (int) $prefix)) - 3;
            array_unshift($options, [
                'value' => $suggested,
                'gateway' => $host,
                'prefix' => (int) $prefix,
                'capacity' => $capacity,
                'label' => "{$suggested} · {$capacity} client",
            ]);
        }
        return $options;
    }

    /** ক্লায়েন্ট সংখ্যা অনুযায়ী ওই subnet-এর ভেতরে pool range সাজেস্ট করে। */
    public function suggestRanges(array $data): array
    {
        $errors = [];
        $network = $this->parseCidr((string) ($data['network'] ?? ''), $errors);
        if (!$network) {
            throw new InvalidArgumentException($errors[0] ?? 'Subnet পাওয়া যায়নি। Step 1 থেকে subnet নির্বাচন করুন।');
        }
        $clients = max(1, min(65534, (int) ($data['clients'] ?? 0)));

        $first = $network['networkLong'] + 1;
        $last = $network['broadcastLong'] - 1;
        $gatewayLong = $network['networkLong'] + 1;
        if ($gatewayLong === $first) {
            $first++;
        } elseif ($gatewayLong >= $first && $gatewayLong < $last) {
            $first = $gatewayLong + 1;
        } elseif ($gatewayLong === $last) {
            $last--;
        }
        $total = $last - $first + 1;

        $range = static fn (int $count): string => long2ip($first) . '-' . long2ip($first + max(1, min($count, $total)) - 1);

        $options = [];
        $fits = $clients <= $total;
        if ($fits) {
            $double = max($clients, (int) round($clients * 2));
            $options[] = ['range' => $range($clients), 'count' => $clients, 'label' => "{$range($clients)} · {$clients} IP (প্রয়োজনমত)"];
            if ($double > $clients && $double < $total) {
                $options[] = ['range' => $range($double), 'count' => $double, 'label' => "{$range($double)} · {$double} IP (ভবিষ্যতে বাড়বে)"];
            }
        }
        $options[] = ['range' => $range($total), 'count' => $total, 'label' => "{$range($total)} · {$total} IP (পুরো subnet)"];

        return [
            'network' => "{$network['network']}/{$network['prefix']}",
            'gateway' => $gatewayLong === $network['networkLong'] + 1 ? long2ip($gatewayLong) : $network['ip'],
            'capacity' => $total,
            'clients' => $clients,
            'fits' => $fits,
            'options' => $options,
            'full' => $range($total),
        ];
    }

    private function parseCidr(string $cidr, array &$errors): ?array
    {
        if (!preg_match('/^([^\/]+)\/(\d{1,2})$/', $cidr, $parts)
            || !filter_var($parts[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || (int) $parts[2] < 8 || (int) $parts[2] > 30) {
            $errors[] = 'Address অবশ্যই valid IPv4/CIDR হতে হবে (prefix /8 থেকে /30), যেমন 192.168.10.1/24।';
            return null;
        }
        $prefix = (int) $parts[2];
        $ipLong = ip2long($parts[1]);
        $mask = (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
        $network = $ipLong & $mask;
        return [
            'ip' => $parts[1],
            'prefix' => $prefix,
            'network' => long2ip($network),
            'broadcast' => long2ip($network | (~$mask & 0xFFFFFFFF)),
            'networkLong' => $network,
            'broadcastLong' => $network | (~$mask & 0xFFFFFFFF),
        ];
    }

    private function poolRange(array $network): string
    {
        $first = $network['networkLong'] + 1;
        $last = $network['broadcastLong'] - 1;
        $gateway = ip2long($network['ip']);
        if ($gateway === $first) {
            $first++;
        } elseif ($gateway >= $first && $gateway < $last) {
            $first = $gateway + 1;
        } elseif ($gateway === $last) {
            $last--;
        }
        return long2ip($first) . '-' . long2ip($last);
    }

    private function cidrOverlap(string $first, string $second): bool
    {
        $errors = [];
        $a = $this->parseCidr($first, $errors);
        $b = $this->parseCidr($second, $errors);
        return $a && $b && $a['networkLong'] <= $b['broadcastLong'] && $b['networkLong'] <= $a['broadcastLong'];
    }

    private function parseRange(string $range, array &$errors): array
    {
        $parts = explode('-', $range, 2);
        if (count($parts) === 1 && filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return [$parts[0], $parts[0]];
        }
        if (count($parts) !== 2 || !filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !filter_var($parts[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $errors[] = 'Pool range সঠিক নয়; যেমন 192.168.10.2-192.168.10.254।';
            return [null, null];
        }
        return $parts;
    }

    private function rangesOverlap(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
    {
        return ip2long($aStart) <= ip2long($bEnd) && ip2long($bStart) <= ip2long($aEnd);
    }

    private function ipInRange(string $ip, string $start, string $end): bool
    {
        $value = ip2long($ip);
        return $value !== false && $value >= ip2long($start) && $value <= ip2long($end);
    }

    private function report(array $errors, array $warnings, array $suggestions = []): array
    {
        return ['valid' => $errors === [], 'errors' => $errors, 'warnings' => $warnings, 'suggestions' => $suggestions];
    }

    private function find(array $rows, string $key, string $value): ?array
    {
        foreach ($rows as $row) {
            if (($row[$key] ?? null) === $value) {
                return $row;
            }
        }
        return null;
    }

    private function findByComment(array $rows, string $comment): ?array
    {
        return $this->find($rows, 'comment', $comment);
    }

    private function safe(string $command): array
    {
        try {
            return $this->router->command($command);
        } catch (\Throwable) {
            return [];
        }
    }
}
