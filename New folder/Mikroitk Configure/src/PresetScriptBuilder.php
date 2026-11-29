<?php

declare(strict_types=1);

namespace Mikroitk;

/**
 * Preset Script builder.
 *
 * Reads the live router, suggests the WAN (ISP side, in/out) and LAN
 * (client side) ports together with an address/pool plan, and generates a
 * paste-ready RouterOS terminal script for the classic four steps:
 *
 *   1. WAN uplink      (DHCP client / PPPoE client / static IP)
 *   2. LAN address     (single port or a bridge of several ports)
 *   3. DHCP server     (pool + network + server)
 *   4. NAT masquerade  (out-interface = WAN)
 *
 * Nothing is written to the router. Every generated object command is either
 * wrapped in a ":if ([:len [... find ...]] = 0)" guard or, for the SSTP client,
 * updates the matching existing client instead of adding a second one, so the
 * script is safe to paste more than once and never duplicates an object.
 */
final class PresetScriptBuilder
{
    public const COMMENT_PREFIX = 'MIK-PRESET:';

    public function __construct(private readonly RouterOsClient $router)
    {
    }

    /* ---------------------------------------------------------------------
       Discovery - everything the UI needs to pre-fill its fields.
       --------------------------------------------------------------------- */

    public function discover(): array
    {
        $reads = $this->reads();
        $identity = (string) ($reads['identity'][0]['name'] ?? 'MikroTik');
        $resource = $reads['resource'][0] ?? [];

        $interfaces = [];
        $uses = $this->interfaceUses($reads);
        foreach ($reads['interfaces'] as $row) {
            $name = (string) ($row['name'] ?? '');
            $type = (string) ($row['type'] ?? '');
            if ($name === '' || !in_array($type, ['ether', 'bridge', 'vlan', 'wlan', 'bond'], true)) {
                continue;
            }
            $interfaces[] = [
                'name' => $name,
                'type' => $type,
                'running' => ($row['running'] ?? 'false') === 'true',
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
                'addresses' => $this->addressesOf($name, $reads['addresses']),
                'uses' => $uses[$name] ?? [],
                'free' => ($uses[$name] ?? []) === [],
            ];
        }

        $suggestWan = $this->suggestWan($reads, $interfaces);
        $suggestLan = $this->suggestLan($reads, $interfaces, $suggestWan['interface']);

        $plan = $this->suggestPlan($reads, $suggestLan['interface']);

        foreach ($interfaces as &$interface) {
            $interface['recommended'] = match ($interface['name']) {
                $suggestWan['interface'] => 'wan',
                $suggestLan['interface'] => 'lan',
                default => '',
            };
        }
        unset($interface);

        return [
            'router' => [
                'identity' => $identity,
                'model' => (string) ($resource['board-name'] ?? ''),
                'version' => (string) ($resource['version'] ?? ''),
            ],
            'interfaces' => $interfaces,
            'suggest' => [
                'wanInterface' => $suggestWan['interface'],
                'wanMode' => $suggestWan['mode'],
                'pppoeUser' => $suggestWan['pppoeUser'],
                'lanPorts' => [$suggestLan['interface']],
                'lanInterface' => $suggestLan['interface'],
                'lanAddress' => $plan['address'],
                'lanCidr' => $plan['cidr'],
                'poolName' => $plan['poolName'],
                'poolRange' => $plan['poolRange'],
                'dnsServers' => $plan['dnsServers'],
                'dhcp' => true,
                'nat' => true,
                'dnsResolver' => true,
            ],
            'inventory' => [
                'dhcpClients' => $this->pick($reads['dhcpClients'], ['name', 'interface', 'add-default-route', 'disabled']),
                'pppoeClients' => $this->pick($reads['pppoeClients'], ['name', 'interface', 'user', 'add-default-route', 'running', 'disabled']),
                'sstpClients' => $this->pick($reads['sstpClients'], ['name', 'connect-to', 'user', 'running', 'disabled']),
                'addresses' => $this->pick($reads['addresses'], ['address', 'interface', 'comment', 'disabled']),
                'dhcpServers' => $this->pick($reads['dhcpServers'], ['name', 'interface', 'address-pool', 'disabled']),
                'dhcpNetworks' => $this->pick($reads['dhcpNetworks'], ['address', 'gateway', 'dns-server']),
                'pools' => $this->pick($reads['pools'], ['name', 'ranges']),
                'nat' => $this->pick($reads['nat'], ['chain', 'action', 'out-interface', 'src-address', 'comment', 'disabled']),
                'hotspots' => $this->pick($reads['hotspots'], ['name', 'interface', 'profile', 'disabled']),
                'bridges' => $this->pick($reads['bridges'], ['name', 'disabled']),
                'bridgePorts' => $this->pick($reads['bridgePorts'], ['bridge', 'interface', 'disabled']),
            ],
            'defaultRoute' => $this->defaultRoute($reads),
            'generatedAt' => date(DATE_ATOM),
        ];
    }

    /* ---------------------------------------------------------------------
       Build - validate the form and return the terminal script.
       --------------------------------------------------------------------- */

    public function build(array $data): array
    {
        $errors = [];
        $warnings = [];
        $notes = [];

        $wan = trim((string) ($data['wanInterface'] ?? ''));
        $lanPorts = $this->stringList($data['lanPorts'] ?? ($data['lanInterface'] ?? []));
        $lanPorts = array_values(array_unique(array_filter($lanPorts, static fn ($p) => $p !== '')));

        if ($wan === '' || !$this->validInterfaceName($wan)) {
            $errors[] = 'WAN port সঠিক নয়।';
        }
        if ($lanPorts === []) {
            $errors[] = 'কমপক্ষে একটি LAN port নির্বাচন করুন।';
        }
        foreach ($lanPorts as $port) {
            if (!$this->validInterfaceName($port)) {
                $errors[] = "LAN port name `{$port}` সঠিক নয়।";
            }
        }
        if ($wan !== '' && in_array($wan, $lanPorts, true)) {
            $errors[] = 'WAN আর LAN একই port হতে পারে না — আলাদা port নির্বাচন করুন।';
        }

        $lanInterface = count($lanPorts) > 1 ? 'bridge-lan' : ($lanPorts[0] ?? '');

        $lanAddress = trim((string) ($data['lanAddress'] ?? ''));
        $lanCidr = (int) ($data['lanCidr'] ?? 24);
        if (!filter_var($lanAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $errors[] = 'LAN gateway IP সঠিক IPv4 নয় (যেমন 192.168.88.1)।';
        }
        if ($lanCidr < 8 || $lanCidr > 30) {
            $errors[] = 'Subnet /8 থেকে /30-এর মধ্যে হতে হবে।';
        }

        $network = null;
        if ($errors === [] || ($lanAddress !== '' && filter_var($lanAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))) {
            $network = $this->subnetInfo($lanAddress, $lanCidr);
            if ($network !== null) {
                if (ip2long($lanAddress) === $network['networkLong'] || ip2long($lanAddress) === $network['broadcastLong']) {
                    $errors[] = "Gateway IP `{$lanAddress}` subnet-এর network/broadcast ঠিকানায় পড়েছে — ব্যবহারযোগ্য host IP দিন।";
                }
                if ($this->usableHosts($lanCidr) < 2) {
                    $errors[] = 'এই subnet-এ client রাখার মতো যথেষ্ট host নেই।';
                }
            }
        }

        $poolName = trim((string) ($data['poolName'] ?? 'lan-pool'));
        if ($poolName === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $poolName)) {
            $errors[] = 'Pool name শুধু A-Z, 0-9, `.`, `_`, `-` দিয়ে দিন।';
        }

        $poolRange = trim((string) ($data['poolRange'] ?? ''));
        if ($poolRange === '' && $network !== null) {
            $poolRange = $this->defaultPool($network);
        }
        $pool = $this->parseRange($poolRange);
        if ($pool === null) {
            $errors[] = 'DHCP pool range `IP-IP` আকারে দিন (যেমন 192.168.88.2-192.168.88.254)।';
        } elseif ($network !== null) {
            if (ip2long($pool['start']) < $network['networkLong'] + 1 || ip2long($pool['end']) > $network['broadcastLong'] - 1) {
                $errors[] = "Pool `{$poolRange}` subnet-এর usable range-এর বাইরে।";
            }
            if (ip2long($pool['start']) <= ip2long($lanAddress) && ip2long($pool['end']) >= ip2long($lanAddress)) {
                $errors[] = "Pool-এর ভেতরে gateway IP (`{$lanAddress}`) পড়েছে — gateway বাদ দিয়ে range দিন।";
            }
        }

        $dnsServers = $this->stringList($data['dnsServers'] ?? []);
        if ($dnsServers === []) {
            $dnsServers = ['1.1.1.1', '8.8.8.8'];
        }
        foreach ($dnsServers as $dns) {
            if (!filter_var($dns, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $errors[] = "DNS server `{$dns}` সঠিক IPv4 নয়।";
            }
        }

        $wanMode = (string) ($data['wanMode'] ?? 'dhcp');
        if (!in_array($wanMode, ['dhcp', 'pppoe', 'static', 'none'], true)) {
            $errors[] = 'WAN connection type সঠিক নয়।';
        }

        $pppoeUser = trim((string) ($data['pppoeUser'] ?? ''));
        $pppoePassword = (string) ($data['pppoePassword'] ?? '');
        $wanAddress = trim((string) ($data['wanAddress'] ?? ''));
        $wanGateway = trim((string) ($data['wanGateway'] ?? ''));

        if ($wanMode === 'pppoe') {
            if ($pppoeUser === '' || $pppoePassword === '') {
                $errors[] = 'PPPoE mode-এ user ও password দুটোই দরকার।';
            }
        }
        if ($wanMode === 'static') {
            if (!$this->validCidr($wanAddress)) {
                $errors[] = 'Static WAN IP `IP/CIDR` আকারে দিন (যেমন 203.0.113.5/24)।';
            }
            if (!filter_var($wanGateway, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $errors[] = 'Static WAN gateway সঠিক IPv4 নয়।';
            }
        }

        $withDhcp = (bool) ($data['dhcp'] ?? true);
        $withNat = (bool) ($data['nat'] ?? true);
        $withDns = (bool) ($data['dnsResolver'] ?? true);

        $withSstp = (bool) ($data['sstp'] ?? false);
        $sstpHost = trim((string) ($data['sstpHost'] ?? ''));
        $sstpUser = trim((string) ($data['sstpUser'] ?? ''));
        $sstpPassword = (string) ($data['sstpPassword'] ?? '');
        if ($withSstp) {
            if ($sstpHost === '' || preg_match('/\s/', $sstpHost)) {
                $errors[] = 'SSTP host সঠিক নয় (যেমন vpn.torongo.app)।';
            }
            if ($sstpUser === '' || $sstpPassword === '') {
                $errors[] = 'SSTP user ও password দিন।';
            }
        }

        $reads = $this->reads();
        $live = $this->liveWarnings($reads, $wanMode, $wan, $lanPorts, $lanInterface, $lanAddress, $lanCidr, $network, $poolName, $pool);
        $warnings = array_values(array_unique(array_merge($warnings, $live)));
        $notes = $this->notes($reads, $wanMode, $wan, $lanInterface, $lanAddress);

        if ($errors !== []) {
            return ['errors' => $errors, 'warnings' => $warnings, 'script' => '', 'summary' => []];
        }

        assert($network !== null && $pool !== null);

        $wanOut = match ($wanMode) {
            'pppoe' => 'pppoe-wan',
            default => $wan,
        };

        $lines = [];
        $lines[] = '# ============================================================';
        $lines[] = '# Mikroitk Configure - Preset Script';
        $lines[] = '# Generated: ' . date('Y-m-d H:i');
        $lines[] = '# WAN (in+out): ' . $wan . ($wanMode === 'pppoe' ? ' -> pppoe-wan' : '');
        $lines[] = '# LAN         : ' . $lanInterface . '  ' . $lanAddress . '/' . $lanCidr;
        $lines[] = '# Pool        : ' . $poolName . ' ' . $pool['start'] . '-' . $pool['end'];
        $lines[] = '# NAT out     : ' . $wanOut;
        $lines[] = '# ------------------------------------------------------------';
        $lines[] = '# Terminal-এ পুরোটা একবারে paste করুন। প্রতিটি লাইন guarded,';
        $lines[] = '# তাই দুইবার চালালেও duplicate object তৈরি হবে না।';
        $lines[] = '# ============================================================';
        $lines[] = '';

        $lines[] = '# STEP 1 - WAN / ISP uplink (এই port-ই in ও out, একই port)';
        if ($wanMode === 'dhcp') {
            $lines[] = $this->guard(
                "/interface dhcp-client find where interface=\"{$wan}\"",
                "/interface dhcp-client add interface={$wan} add-default-route=yes use-peer-dns=yes use-peer-ntp=no disabled=no comment=\"" . self::COMMENT_PREFIX . ' WAN DHCP"'
            );
        } elseif ($wanMode === 'pppoe') {
            $lines[] = $this->guard(
                '/interface pppoe-client find where name="pppoe-wan"',
                '/interface pppoe-client add name=pppoe-wan interface=' . $wan
                . ' user=' . $this->quote($pppoeUser)
                . ' password=' . $this->quote($pppoePassword)
                . ' add-default-route=yes use-peer-dns=yes disabled=no comment="' . self::COMMENT_PREFIX . ' WAN PPPoE"'
            );
        } elseif ($wanMode === 'static') {
            $lines[] = $this->guard(
                "/ip address find where address=\"{$wanAddress}\" and interface=\"{$wan}\"",
                '/ip address add address=' . $wanAddress . ' interface=' . $wan . ' comment="' . self::COMMENT_PREFIX . ' WAN IP"'
            );
            $lines[] = $this->guard(
                "/ip route find where dst-address=\"0.0.0.0/0\" and gateway=\"{$wanGateway}\"",
                '/ip route add dst-address=0.0.0.0/0 gateway=' . $wanGateway . ' comment="' . self::COMMENT_PREFIX . ' WAN route"'
            );
        } else {
            $lines[] = '# আগে থেকেই কনফিগার করা আছে ধরা হয়েছে — WAN-এ কিছু যোগ করা হচ্ছে না।';
        }
        $lines[] = '';

        $lines[] = '# STEP 2 - LAN port ও gateway IP';
        if (count($lanPorts) > 1) {
            $lines[] = $this->guard(
                '/interface bridge find where name="bridge-lan"',
                '/interface bridge add name=bridge-lan comment="' . self::COMMENT_PREFIX . ' LAN bridge"'
            );
            foreach ($lanPorts as $port) {
                $lines[] = $this->guard(
                    "/interface bridge port find where interface=\"{$port}\"",
                    '/interface bridge port add bridge=bridge-lan interface=' . $port
                );
            }
        }
        $lines[] = $this->guard(
            "/ip address find where address=\"{$lanAddress}/{$lanCidr}\" and interface=\"{$lanInterface}\"",
            '/ip address add address=' . $lanAddress . '/' . $lanCidr . ' interface=' . $lanInterface
            . ' comment="' . self::COMMENT_PREFIX . ' LAN"'
        );
        $lines[] = '';

        if ($withDhcp) {
            $lines[] = '# STEP 3 - DHCP server (local device auto IP)';
            $lines[] = $this->guard(
                '/ip pool find where name="' . $poolName . '"',
                '/ip pool add name=' . $poolName . ' ranges=' . $pool['start'] . '-' . $pool['end']
                . ' comment="' . self::COMMENT_PREFIX . ' LAN pool"'
            );
            $dnsForClients = $withDns ? $lanAddress : implode(',', $dnsServers);
            $lines[] = $this->guard(
                '/ip dhcp-server network find where address="' . $network['cidr'] . '"',
                '/ip dhcp-server network add address=' . $network['cidr']
                . ' gateway=' . $lanAddress
                . ' dns-server=' . $dnsForClients
                . ' comment="' . self::COMMENT_PREFIX . ' DHCP network"'
            );
            $dhcpName = $this->dhcpName($reads, $lanInterface);
            $lines[] = $this->guard(
                "/ip dhcp-server find where interface=\"{$lanInterface}\"",
                '/ip dhcp-server add name=' . $dhcpName . ' interface=' . $lanInterface
                . ' address-pool=' . $poolName . ' lease-time=1h disabled=no'
                . ' comment="' . self::COMMENT_PREFIX . ' DHCP"'
            );
            $lines[] = '';
        }

        if ($withDns) {
            $lines[] = '# DNS resolver (router নিজেই client-দের DNS দেবে)';
            $lines[] = '/ip dns set allow-remote-requests=yes servers=' . implode(',', $dnsServers);
            $lines[] = '';
        }

        if ($withNat) {
            $lines[] = '# STEP 4 - NAT masquerade (out-interface = WAN, LAN নয়)';
            $lines[] = $this->guard(
                "/ip firewall nat find where chain=\"srcnat\" and action=\"masquerade\" and out-interface=\"{$wanOut}\"",
                '/ip firewall nat add chain=srcnat out-interface=' . $wanOut
                . ' action=masquerade comment="' . self::COMMENT_PREFIX . ' NAT"'
            );
            $lines[] = '';
        }

        if ($withSstp) {
            $lines[] = '# OPTIONAL - SSTP client (default route নেবে না, শুধু tunnel)';
            $lines[] = $this->sstpComment($reads['sstpClients']);
            $lines[] = $this->sstpCommand($sstpHost, $sstpUser, $sstpPassword);
            $lines[] = '';
        }

        $lines[] = '# ------------------------------------------------------------';
        $lines[] = '# যাচাই: /ip address print | /ip dhcp-server print';
        $lines[] = '#        /ip firewall nat print | /ip route print';
        $lines[] = '# ============================================================';

        return [
            'errors' => [],
            'warnings' => $warnings,
            'notes' => $notes,
            'script' => implode("\n", $lines),
            'summary' => [
                'wanInterface' => $wan,
                'wanMode' => $wanMode,
                'wanOut' => $wanOut,
                'lanInterface' => $lanInterface,
                'lanPorts' => $lanPorts,
                'lanAddress' => $lanAddress . '/' . $lanCidr,
                'network' => $network['cidr'],
                'gateway' => $lanAddress,
                'poolName' => $poolName,
                'poolRange' => $pool['start'] . '-' . $pool['end'],
                'dnsServers' => $dnsServers,
                'dhcp' => $withDhcp,
                'nat' => $withNat,
                'dnsResolver' => $withDns,
                'sstp' => $withSstp,
            ],
        ];
    }

    /* ---------------------------------------------------------------------
       Live reads
       --------------------------------------------------------------------- */

    /** @return array<string, array<int, array<string, string>>> */
    private function reads(): array
    {
        return [
            'identity' => $this->safe('/system/identity/print'),
            'resource' => $this->safe('/system/resource/print'),
            'interfaces' => $this->safe('/interface/print'),
            'addresses' => $this->safe('/ip/address/print'),
            'dhcpClients' => $this->safe('/ip/dhcp-client/print'),
            'pppoeClients' => $this->safe('/interface/pppoe-client/print'),
            'sstpClients' => $this->safe('/interface/sstp-client/print'),
            'dhcpServers' => $this->safe('/ip/dhcp-server/print'),
            'dhcpNetworks' => $this->safe('/ip/dhcp-server/network/print'),
            'pools' => $this->safe('/ip/pool/print'),
            'nat' => $this->safe('/ip/firewall/nat/print'),
            'routes' => $this->safe('/ip/route/print'),
            'bridges' => $this->safe('/interface/bridge/print'),
            'bridgePorts' => $this->safe('/interface/bridge/port/print'),
            'hotspots' => $this->safe('/ip/hotspot/print'),
            'dns' => $this->safe('/ip/dns/print'),
        ];
    }

    /** @return array<int, array<string, string>> */
    private function safe(string $command): array
    {
        try {
            return $this->router->command($command);
        } catch (\Throwable) {
            return [];
        }
    }

    /* ---------------------------------------------------------------------
       Suggestions
       --------------------------------------------------------------------- */

    private function suggestWan(array $reads, array $interfaces): array
    {
        foreach ($reads['pppoeClients'] as $client) {
            if (($client['disabled'] ?? 'false') === 'true') {
                continue;
            }
            $iface = (string) ($client['interface'] ?? '');
            if ($iface !== '') {
                return ['interface' => $iface, 'mode' => 'pppoe', 'pppoeUser' => (string) ($client['user'] ?? '')];
            }
        }
        foreach ($reads['dhcpClients'] as $client) {
            if (($client['disabled'] ?? 'false') === 'true') {
                continue;
            }
            $iface = (string) ($client['interface'] ?? '');
            if ($iface !== '') {
                return ['interface' => $iface, 'mode' => 'dhcp', 'pppoeUser' => ''];
            }
        }
        $names = array_column($interfaces, 'name');
        $wan = in_array('ether1', $names, true) ? 'ether1' : ($names[0] ?? 'ether1');
        return ['interface' => $wan, 'mode' => 'dhcp', 'pppoeUser' => ''];
    }

    private function suggestLan(array $reads, array $interfaces, string $wan): array
    {
        foreach ($reads['hotspots'] as $hotspot) {
            $iface = (string) ($hotspot['interface'] ?? '');
            if ($iface !== '' && $iface !== $wan) {
                return ['interface' => $iface];
            }
        }
        $best = '';
        foreach ($reads['dhcpServers'] as $server) {
            $iface = (string) ($server['interface'] ?? '');
            if ($iface !== '' && $iface !== $wan) {
                $best = $iface;
                break;
            }
        }
        if ($best !== '') {
            return ['interface' => $best];
        }
        foreach ($interfaces as $interface) {
            if ($interface['name'] !== $wan && $interface['addresses'] !== []) {
                return ['interface' => $interface['name']];
            }
        }
        foreach ($interfaces as $interface) {
            if ($interface['name'] !== $wan && $interface['running'] && $interface['free']) {
                return ['interface' => $interface['name']];
            }
        }
        $names = array_values(array_filter(array_column($interfaces, 'name'), static fn ($n) => $n !== $wan));
        return ['interface' => $names[0] ?? 'ether2'];
    }

    /** @return array{address: string, cidr: int, poolName: string, poolRange: string, dnsServers: string} */
    private function suggestPlan(array $reads, string $lan): array
    {
        $address = '';
        $cidr = 24;
        foreach ($reads['addresses'] as $row) {
            if (($row['interface'] ?? '') !== $lan) {
                continue;
            }
            $raw = (string) ($row['address'] ?? '');
            if (!str_contains($raw, '/')) {
                continue;
            }
            [$ip, $bits] = explode('/', $raw, 2);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $address = $ip;
                $cidr = (int) $bits;
                break;
            }
        }
        if ($address === '') {
            $address = '192.168.88.1';
            $cidr = 24;
        }

        $network = $this->subnetInfo($address, $cidr);
        $poolName = 'lan-pool';
        $poolRange = $network !== null ? $this->defaultPool($network) : '192.168.88.2-192.168.88.254';

        foreach ($reads['pools'] as $pool) {
            $ranges = (string) ($pool['ranges'] ?? '');
            $parsed = $this->parseRange($ranges);
            if ($parsed === null || $network === null) {
                continue;
            }
            if (ip2long($parsed['start']) > $network['networkLong'] && ip2long($parsed['end']) < $network['broadcastLong']) {
                $poolName = (string) ($pool['name'] ?? $poolName);
                $poolRange = $parsed['start'] . '-' . $parsed['end'];
                break;
            }
        }

        $dns = '1.1.1.1,8.8.8.8';
        $existing = (string) ($reads['dns'][0]['servers'] ?? '');
        if (trim($existing) !== '') {
            $dns = $existing;
        }

        return [
            'address' => $address,
            'cidr' => $cidr,
            'poolName' => $poolName,
            'poolRange' => $poolRange,
            'dnsServers' => $dns,
        ];
    }

    /* ---------------------------------------------------------------------
       Conflict detection
       --------------------------------------------------------------------- */

    /** @return string[] */
    private function liveWarnings(
        array $reads,
        string $wanMode,
        string $wan,
        array $lanPorts,
        string $lanInterface,
        string $lanAddress,
        int $lanCidr,
        ?array $network,
        string $poolName,
        ?array $pool
    ): array {
        $warnings = [];

        if ($network !== null) {
            foreach ($reads['addresses'] as $row) {
                $raw = (string) ($row['address'] ?? '');
                $iface = (string) ($row['interface'] ?? '');
                if ($raw === '' || !str_contains($raw, '/') || $iface === $lanInterface) {
                    continue;
                }
                [$ip, $bits] = explode('/', $raw, 2);
                $bits = (int) $bits;
                $other = $this->subnetInfo($ip, $bits);
                if ($other === null) {
                    continue;
                }
                if ($other['networkLong'] === $network['networkLong'] && $bits === $lanCidr) {
                    $warnings[] = "{$other['cidr']} subnet ইতিমধ্যে `{$iface}`-এ আছে (`{$raw}`) — একই subnet দুই জায়গায় দিলে routing ভাঙবে।";
                }
            }
        }

        foreach ($reads['dhcpClients'] as $client) {
            if (($client['interface'] ?? '') === $wan && ($client['disabled'] ?? 'false') !== 'true') {
                $warnings[] = "`{$wan}`-এ আগে থেকেই একটি DHCP client আছে — script সেটি duplicate করবে না (guard আছে)।";
            }
        }
        if ($wanMode === 'dhcp') {
            foreach ($reads['pppoeClients'] as $client) {
                if (($client['add-default-route'] ?? 'false') === 'true' && ($client['disabled'] ?? 'false') !== 'true') {
                    $warnings[] = 'একটি PPPoE client আগে থেকেই default route নিচ্ছে — এখন DHCP client যোগ করলে দুই default route হতে পারে।';
                    break;
                }
            }
        }

        foreach ($reads['dhcpServers'] as $server) {
            if (($server['interface'] ?? '') === $lanInterface && ($server['disabled'] ?? 'false') !== 'true') {
                $name = (string) ($server['name'] ?? '?');
                $warnings[] = "`{$lanInterface}`-এ আগে থেকেই DHCP server `{$name}` আছে — script নতুনটি তৈরি করবে না। অন্য pool ব্যবহার করতে চাইলে পুরনোটি সরান।";
            }
        }

        foreach ($reads['pools'] as $row) {
            if (($row['name'] ?? '') === $poolName && $pool !== null) {
                $ranges = (string) ($row['ranges'] ?? '');
                $existing = $this->parseRange($ranges);
                if ($existing !== null && ($existing['start'] !== $pool['start'] || $existing['end'] !== $pool['end'])) {
                    $warnings[] = "`{$poolName}` নামে pool আগেই আছে কিন্তু range আলাদা (`{$ranges}`) — নাম বদলান, নাহলে script কিছু যোগ করবে না।";
                }
            }
        }

        foreach ($reads['nat'] as $rule) {
            if (($rule['chain'] ?? '') === 'srcnat'
                && ($rule['action'] ?? '') === 'masquerade'
                && in_array((string) ($rule['out-interface'] ?? ''), [$wan, 'pppoe-wan'], true)
            ) {
                $warnings[] = 'এই WAN-এর জন্য masquerade NAT আগেই আছে — script duplicate NAT বানাবে না।';
                break;
            }
        }

        foreach ($reads['hotspots'] as $hotspot) {
            if (($hotspot['interface'] ?? '') === $lanInterface && ($hotspot['disabled'] ?? 'false') !== 'true') {
                $warnings[] = "`{$lanInterface}`-এ Hotspot server `" . (string) ($hotspot['name'] ?? '?') . '` চলছে — সাধারণ DHCP server যোগ করলে hotspot-এর সাথে সংঘর্ষ হতে পারে। Hotspot wizard আলাদাভাবে চালান।';
            }
        }

        foreach ($reads['bridgePorts'] as $port) {
            if (in_array((string) ($port['interface'] ?? ''), $lanPorts, true)) {
                $bridge = (string) ($port['bridge'] ?? '?');
                $warnings[] = "`" . (string) ($port['interface'] ?? '?') . "` আগে থেকেই `{$bridge}` bridge-এর port — আগে bridge থেকে সরান বা bridge interface-টাই LAN হিসেবে বেছে নিন।";
            }
        }

        $names = array_map(static fn ($row) => (string) ($row['name'] ?? ''), $reads['interfaces']);
        if ($wan !== '' && !in_array($wan, $names, true)) {
            $warnings[] = "`{$wan}` নামে কোনো interface রাউটারে পাওয়া যায়নি — নাম মিলিয়ে নিন।";
        }
        foreach ($lanPorts as $port) {
            if (!in_array($port, $names, true)) {
                $warnings[] = "`{$port}` নামে কোনো interface রাউটারে পাওয়া যায়নি — নাম মিলিয়ে নিন।";
            }
        }

        return $warnings;
    }

    /** @return string[] */
    private function notes(array $reads, string $wanMode, string $wan, string $lanInterface, string $lanAddress): array
    {
        $notes = [
            '`' . $wan . '` একই port-এ ISP থেকে traffic ঢোকে (in) আর ইন্টারনেটে বেরোয় (out) — NAT-এর `out-interface` তাই WAN-ই হবে, LAN নয়।',
        ];
        if ($wanMode === 'dhcp') {
            $notes[] = 'DHCP client `add-default-route=yes` দিয়ে default route নেবে।';
        }
        $notes[] = "LAN gateway `{$lanAddress}` — DHCP network ও NAT এই subnet ব্যবহার করবে।";
        if ($lanInterface === 'bridge-lan') {
            $notes[] = 'একাধিক LAN port বেছে নেওয়ায় `bridge-lan` তৈরি হবে এবং সব port তার ভেতরে যাবে।';
        }
        return $notes;
    }

    /* ---------------------------------------------------------------------
       Small helpers
       --------------------------------------------------------------------- */

    /** @param array<int, array<string, string>> $rows */
    private function pick(array $rows, array $keys): array
    {
        $out = [];
        foreach ($rows as $row) {
            $item = [];
            foreach ($keys as $key) {
                if (isset($row[$key])) {
                    $item[$key] = $row[$key];
                }
            }
            if ($item !== []) {
                $out[] = $item;
            }
        }
        return $out;
    }

    /** @return string[] */
    private function addressesOf(string $interface, array $addresses): array
    {
        $out = [];
        foreach ($addresses as $row) {
            if (($row['interface'] ?? '') === $interface) {
                $out[] = (string) ($row['address'] ?? '');
            }
        }
        return array_values(array_filter($out));
    }

    /** @return array<string, string[]> */
    private function interfaceUses(array $reads): array
    {
        $uses = [];
        foreach ($reads['addresses'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '') {
                $uses[$iface][] = 'IP ' . (string) ($row['address'] ?? '');
            }
        }
        foreach ($reads['dhcpClients'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '' && ($row['disabled'] ?? 'false') !== 'true') {
                $uses[$iface][] = 'DHCP client';
            }
        }
        foreach ($reads['pppoeClients'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '' && ($row['disabled'] ?? 'false') !== 'true') {
                $uses[$iface][] = 'PPPoE ' . (string) ($row['name'] ?? '');
            }
        }
        foreach ($reads['dhcpServers'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '' && ($row['disabled'] ?? 'false') !== 'true') {
                $uses[$iface][] = 'DHCP ' . (string) ($row['name'] ?? '');
            }
        }
        foreach ($reads['hotspots'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '' && ($row['disabled'] ?? 'false') !== 'true') {
                $uses[$iface][] = 'Hotspot ' . (string) ($row['name'] ?? '');
            }
        }
        foreach ($reads['bridgePorts'] as $row) {
            $iface = (string) ($row['interface'] ?? '');
            if ($iface !== '') {
                $uses[$iface][] = 'Bridge ' . (string) ($row['bridge'] ?? '');
            }
        }
        foreach ($uses as $iface => $list) {
            $uses[$iface] = array_values(array_unique($list));
        }
        return $uses;
    }

    private function defaultRoute(array $reads): array
    {
        foreach ($reads['routes'] as $row) {
            if (($row['dst-address'] ?? '') === '0.0.0.0/0' && ($row['active'] ?? 'false') === 'true') {
                return [
                    'gateway' => (string) ($row['gateway'] ?? ''),
                    'distance' => (string) ($row['distance'] ?? ''),
                    'dynamic' => ($row['dynamic'] ?? 'false') === 'true',
                ];
            }
        }
        return ['gateway' => '', 'distance' => '', 'dynamic' => false];
    }

    private function dhcpName(array $reads, string $interface): string
    {
        $base = 'lan-dhcp';
        $taken = [];
        foreach ($reads['dhcpServers'] as $row) {
            $taken[] = (string) ($row['name'] ?? '');
        }
        if (!in_array($base, $taken, true)) {
            return $base;
        }
        for ($i = 2; $i < 20; $i++) {
            if (!in_array($base . $i, $taken, true)) {
                return $base . $i;
            }
        }
        return $base . '-' . preg_replace('/[^a-z0-9]/i', '', $interface);
    }

    /** @param array<int, array<string, string>> $clients */
    private function sstpComment(array $clients): string
    {
        if ($clients === []) {
            return '# এখন কোনো SSTP client নেই — নতুন `sstp-client` যোগ হবে।';
        }
        $names = [];
        foreach ($clients as $client) {
            $name = (string) ($client['name'] ?? '?');
            $to = (string) ($client['connect-to'] ?? '');
            $names[] = $to !== '' ? "{$name} ({$to})" : $name;
        }
        return '# আগে থেকেই আছে: ' . implode(', ', $names) . ' — সেটাই update হবে (connect-to অপরিবর্তিত), নতুন duplicate হবে না।';
    }

    /**
     * Reuse the router's SSTP client when one already exists, otherwise add a
     * new one. Matching order:
     *   1. same connect-to (the real Torongo endpoint, even if renamed)
     *   2. same username (the Torongo account, even if the endpoint is an IP)
     *   3. same name (sstp-client)
     *   4. the only SSTP client on the router
     *
     * Existing clients keep their own `connect-to`, so a working IP-based
     * endpoint (e.g. 38.60.235.19:443) is never replaced by the hostname from
     * the form. Only credentials/profile are refreshed. RouterOS has no inline
     * ternary, so the chain is spelled out with :local.
     */
    private function sstpCommand(string $host, string $user, string $password): string
    {
        $common = ' user=' . $this->quote($user)
            . ' password=' . $this->quote($password)
            . ' profile=default-encryption verify-server-certificate=no add-default-route=no disabled=no'
            . ' comment="' . self::COMMENT_PREFIX . ' SSTP"';
        $add = 'connect-to=' . $this->quote($host) . $common;
        $update = ltrim($common);

        $hostMatch = ':local sid [/interface sstp-client find where connect-to=' . $this->quote($host) . '];';

        return $hostMatch
            . ' :if ([:len $sid] = 0) do={ :set sid [/interface sstp-client find where user=' . $this->quote($user) . '] };'
            . ' :if ([:len $sid] = 0) do={ :set sid [/interface sstp-client find where name="sstp-client"] };'
            . ' :if ([:len $sid] = 0) do={ :local only [/interface sstp-client find]; :if ([:len $only] = 1) do={ :set sid $only } };'
            . ' :if ([:len $sid] = 0) do={ /interface sstp-client add name=sstp-client ' . $add . ' }'
            . ' else={ /interface sstp-client set $sid ' . $update . ' }';
    }

    private function guard(string $findExpression, string $command): string
    {
        return ':if ([:len [' . $findExpression . ']] = 0) do={' . $command . '}';
    }

    private function quote(string $value): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    private function validInterfaceName(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9._-]{1,32}$/', $name);
    }

    private function validCidr(string $value): bool
    {
        if (!str_contains($value, '/')) {
            return false;
        }
        [$ip, $bits] = explode('/', $value, 2);
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && ctype_digit($bits) && (int) $bits >= 8 && (int) $bits <= 30;
    }

    /** @return string[] */
    private function stringList(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $out[] = $item;
            }
        }
        return $out;
    }

    /** @return array{start: string, end: string}|null */
    private function parseRange(string $range): ?array
    {
        if (!preg_match('/^([0-9.]+)\s*-\s*([0-9.]+)$/', trim($range), $match)) {
            return null;
        }
        if (!filter_var($match[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || !filter_var($match[2], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
        ) {
            return null;
        }
        if (ip2long($match[1]) > ip2long($match[2])) {
            return null;
        }
        return ['start' => $match[1], 'end' => $match[2]];
    }

    /** @return array{networkLong: int, broadcastLong: int, cidr: string, start: string, end: string}|null */
    private function subnetInfo(string $ip, int $cidr): ?array
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $cidr < 0 || $cidr > 32) {
            return null;
        }
        $long = ip2long($ip);
        $mask = $cidr === 0 ? 0 : ((0xFFFFFFFF << (32 - $cidr)) & 0xFFFFFFFF);
        $network = $long & $mask;
        $broadcast = $network | (~$mask & 0xFFFFFFFF);
        return [
            'networkLong' => $network,
            'broadcastLong' => $broadcast,
            'cidr' => long2ip($network) . '/' . $cidr,
            'start' => long2ip($network + 1),
            'end' => long2ip($broadcast - 1),
        ];
    }

    private function defaultPool(array $network): string
    {
        $start = $network['networkLong'] + 2;
        $end = min($network['broadcastLong'] - 1, $network['networkLong'] + 254);
        return long2ip($start) . '-' . long2ip($end);
    }

    private function usableHosts(int $cidr): int
    {
        return max(0, (1 << (32 - $cidr)) - 2);
    }
}
