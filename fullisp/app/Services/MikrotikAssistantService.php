<?php

namespace App\Services;

use App\Models\Router;

class MikrotikAssistantService
{
    public function inspect(Router $router): array
    {
        $mt = new MikroTikService;
        if (! $mt->connectTo($router->ip_address, (int) $router->api_port, $router->username, $router->password)) {
            return ['connected' => false, 'message' => 'MikroTik connection failed.'];
        }

        $snapshot = [
            'connected' => true,
            'identity' => $mt->getIdentity(),
            'routeros_version' => $mt->getRouterOsVersion(),
            'interfaces' => $mt->comm('/interface/print') ?: [],
            'addresses' => $mt->comm('/ip/address/print') ?: [],
            'routes' => $mt->comm('/ip/route/print') ?: [],
            'dns' => $mt->comm('/ip/dns/print') ?: [],
            'nat_rules' => $mt->comm('/ip/firewall/nat/print') ?: [],
            'dhcp_clients' => $mt->comm('/ip/dhcp-client/print') ?: [],
            'pools' => $mt->comm('/ip/pool/print') ?: [],
            'ppp_profiles' => $mt->comm('/ppp/profile/print') ?: [],
            'pppoe_servers' => $mt->comm('/interface/pppoe-server/server/print') ?: [],
            'logging_actions' => $mt->comm('/system/logging/action/print') ?: [],
            'logging_rules' => $mt->comm('/system/logging/print') ?: [],
        ];

        $mt->disconnect();

        return $snapshot;
    }

    public function buildPlan(Router $router, string $task, array $data): array
    {
        $snapshot = $this->inspect($router);
        if (! ($snapshot['connected'] ?? false)) {
            return ['ok' => false, 'message' => $snapshot['message'] ?? 'Could not inspect router.'];
        }

        return match ($task) {
            'static_ip_pppoe_setup' => $this->staticIpPppoePlan($snapshot, $data),
            'pppoe_setup' => $this->pppoePlan($snapshot, $data),
            'dhcp_client_setup' => $this->dhcpClientPlan($snapshot, $data),
            'btrc_log_setup' => $this->btrcPlan($snapshot),
            default => $this->summaryPlan($snapshot),
        };
    }

    public function apply(Router $router, string $task, array $data): array
    {
        $mt = new MikroTikService;
        if (! $mt->connectTo($router->ip_address, (int) $router->api_port, $router->username, $router->password)) {
            return ['ok' => false, 'message' => 'MikroTik connection failed.'];
        }

        $results = match ($task) {
            'static_ip_pppoe_setup' => $this->applyStaticIpPppoe($mt, $data),
            'pppoe_setup' => $this->applyPppoe($mt, $data),
            'dhcp_client_setup' => $this->applyDhcpClient($mt, $data),
            'btrc_log_setup' => $this->applyBtrc($mt, $data),
            default => ['Nothing applied.'],
        };

        $mt->disconnect();

        return ['ok' => true, 'results' => $results];
    }

    public function suggest(Router $router, string $task, array $data): array
    {
        $snapshot = $this->inspect($router);
        if (! ($snapshot['connected'] ?? false)) {
            return ['ok' => false, 'message' => $snapshot['message'] ?? 'Could not inspect router.'];
        }

        $interfaces = array_values(array_filter(array_map(fn ($i) => $i['name'] ?? null, $snapshot['interfaces'] ?? [])));
        $wan = $data['wan_interface'] ?: ($interfaces[0] ?? 'ether1');
        $lan = $data['lan_interface'] ?: ($interfaces[1] ?? ($data['interface'] ?? 'ether2'));
        $defaultRoute = collect($snapshot['routes'] ?? [])->first(fn ($r) => ($r['dst-address'] ?? '') === '0.0.0.0/0');
        $dns = $snapshot['dns'][0]['servers'] ?? '8.8.8.8,8.8.4.4';

        $form = [
            'task' => $task,
            'identity' => $data['identity'] ?: ($router->name ?: 'ISP-Gateway'),
            'wan_interface' => $wan,
            'lan_interface' => $lan,
            'interface' => $data['interface'] ?: $lan,
            'wan_ip_address' => $data['wan_ip_address'] ?: $this->addressOnInterface($snapshot, $wan),
            'gateway' => $data['gateway'] ?: ($defaultRoute['gateway'] ?? ''),
            'dns_server' => $data['dns_server'] ?: ($dns ?: '8.8.8.8,8.8.4.4'),
            'pool_name' => $data['pool_name'] ?: 'pppoe-pool',
            'pool_range' => $data['pool_range'] ?: $this->suggestPoolRange($snapshot),
            'profile_name' => $data['profile_name'] ?: 'pppoe-profile',
            'server_name' => $data['server_name'] ?: 'isp-manager-pppoe',
            'pppoe_service_name' => $data['pppoe_service_name'] ?: 'isp-manager-pppoe',
            'local_address' => $data['local_address'] ?: $this->gatewayFromPool($data['pool_range'] ?: $this->suggestPoolRange($snapshot)),
            'customer_username' => $data['customer_username'] ?: 'test-user',
            'customer_password' => $data['customer_password'] ?: '123456',
            'dns_name' => $data['dns_name'] ?: 'login.isp.local',
            'log_server_host' => $data['log_server_host'] ?: parse_url(config('app.url'), PHP_URL_HOST),
            'syslog_port' => $data['syslog_port'] ?: config('mikrotik.syslog_port', 514),
        ];

        return [
            'ok' => true,
            'form' => $form,
            'message' => 'Suggested values are based on MikroTik interfaces, routes, DNS and existing pools. Edit anything before applying.',
        ];
    }

    private function summaryPlan(array $snapshot): array
    {
        return [
            'ok' => true,
            'title' => 'MikroTik current condition',
            'summary' => [
                'Identity: '.($snapshot['identity'] ?? 'Unknown'),
                'RouterOS: '.($snapshot['routeros_version'] ?? 'Unknown'),
                'Interfaces: '.count($snapshot['interfaces']),
                'IP addresses: '.count($snapshot['addresses']),
                'PPP profiles: '.count($snapshot['ppp_profiles']),
                'PPPoE servers: '.count($snapshot['pppoe_servers']),
                'Logging rules: '.count($snapshot['logging_rules']),
            ],
            'steps' => ['No change will be made in read-only summary mode.'],
            'warnings' => [],
            'details' => $this->details($snapshot),
        ];
    }

    private function staticIpPppoePlan(array $snapshot, array $data): array
    {
        $identity = $data['identity'] ?: 'ISP-Gateway';
        $wan = $data['wan_interface'] ?: 'ether1';
        $lan = $data['lan_interface'] ?: ($data['interface'] ?: 'ether2');
        $wanIp = $data['wan_ip_address'] ?: 'ISP_STATIC_IP/CIDR';
        $gateway = $data['gateway'] ?: 'ISP_GATEWAY_IP';
        $dns = $data['dns_server'] ?: '8.8.8.8,8.8.4.4';
        $poolName = $data['pool_name'] ?: 'pppoe-pool';
        $poolRange = $data['pool_range'] ?: '10.10.10.10-10.10.10.254';
        $profileName = $data['profile_name'] ?: 'pppoe-profile';
        $serviceName = $data['pppoe_service_name'] ?: ($data['server_name'] ?: 'isp-manager-pppoe');
        $localAddress = $data['local_address'] ?: $this->gatewayFromPool($poolRange);
        $secretUser = $data['customer_username'] ?: 'test-user';

        return [
            'ok' => true,
            'title' => 'Static IP gateway + PPPoE server setup plan',
            'summary' => [
                'Interfaces: '.count($snapshot['interfaces']),
                'IP addresses: '.count($snapshot['addresses']),
                'Routes: '.count($snapshot['routes']),
                'Existing IP pools: '.count($snapshot['pools']),
                'Existing PPP profiles: '.count($snapshot['ppp_profiles']),
                'Existing PPPoE servers: '.count($snapshot['pppoe_servers']),
                'NAT rules: '.count($snapshot['nat_rules'] ?? []),
            ],
            'steps' => [
                "Set router identity: {$identity}",
                "Configure WAN static IP {$wanIp} on {$wan}",
                "Configure default gateway {$gateway}",
                "Configure DNS servers {$dns}",
                "Configure NAT masquerade out {$wan}",
                "Create/update PPPoE pool {$poolName}",
                "Create/update PPP profile {$profileName}",
                "Enable PPPoE server {$serviceName} on {$lan}",
                "Create optional test PPP secret {$secretUser}",
                'Existing unrelated MikroTik rules/config will not be removed.',
            ],
            'warnings' => [
                'WAN IP and gateway must be exactly from ISP.',
                'LAN/PPPoE interface must be customer-facing interface.',
                'Pool range must not overlap existing pool/address plan.',
            ],
            'details' => $this->details($snapshot, ['interfaces', 'addresses', 'routes', 'pools', 'ppp_profiles', 'pppoe_servers', 'nat_rules']),
            'blueprint' => [
                [
                    'title' => 'Base identity',
                    'will_do' => 'Set router identity.',
                    'values' => ['identity' => $identity],
                    'conflict_check' => [['status' => 'info', 'text' => 'Identity change is reversible and does not affect traffic.']],
                    'safe_rule' => 'Only system identity value will be changed.',
                ],
                [
                    'title' => 'WAN static IP',
                    'will_do' => 'Add ISP static IP address to WAN interface.',
                    'values' => ['address' => $wanIp, 'interface' => $wan],
                    'conflict_check' => [$this->interfaceCheck($snapshot, $wan), $this->wanIpCheck($snapshot, $wanIp)],
                    'safe_rule' => 'Only ISP Manager commented WAN address will be replaced on repeat apply.',
                ],
                [
                    'title' => 'Default gateway',
                    'will_do' => 'Add default route 0.0.0.0/0 through ISP gateway.',
                    'values' => ['dst-address' => '0.0.0.0/0', 'gateway' => $gateway],
                    'conflict_check' => $this->defaultRouteChecks($snapshot, $gateway),
                    'safe_rule' => 'Only ISP Manager commented default route will be replaced on repeat apply.',
                ],
                [
                    'title' => 'DNS',
                    'will_do' => 'Set router DNS servers.',
                    'values' => ['servers' => $dns, 'allow-remote-requests' => 'yes'],
                    'conflict_check' => [['status' => 'info', 'text' => 'DNS server list will be updated to the values shown here.']],
                    'safe_rule' => 'Only /ip dns settings will be updated.',
                ],
                [
                    'title' => 'NAT masquerade',
                    'will_do' => 'Add srcnat masquerade rule for customer internet.',
                    'values' => ['chain' => 'srcnat', 'out-interface' => $wan, 'action' => 'masquerade'],
                    'conflict_check' => [$this->natCheck($snapshot, $wan)],
                    'safe_rule' => 'Only ISP Manager commented NAT rule will be replaced on repeat apply.',
                ],
                $this->poolBlueprint($snapshot, $poolName, $poolRange),
                [
                    'title' => "PPP profile: {$profileName}",
                    'will_do' => 'Create/update PPP profile for PPPoE users.',
                    'values' => ['local-address' => $localAddress, 'remote-address' => $poolName, 'dns-server' => $dns, 'only-one' => 'yes'],
                    'conflict_check' => $this->nameConflict($snapshot['ppp_profiles'] ?? [], 'name', $profileName, 'PPP profile'),
                    'safe_rule' => 'Only same-name PPP profile will be replaced.',
                ],
                [
                    'title' => "PPPoE server: {$serviceName}",
                    'will_do' => 'Enable PPPoE server on LAN/customer interface.',
                    'values' => ['interface' => $lan, 'default-profile' => $profileName, 'service-name' => $serviceName],
                    'conflict_check' => array_merge($this->nameConflict($snapshot['pppoe_servers'] ?? [], 'service-name', $serviceName, 'PPPoE server'), [$this->interfaceCheck($snapshot, $lan)]),
                    'safe_rule' => 'Only same service-name PPPoE server will be replaced.',
                ],
                [
                    'title' => "PPP secret: {$secretUser}",
                    'will_do' => 'Create/update optional test customer username.',
                    'values' => ['name' => $secretUser, 'service' => 'pppoe', 'profile' => $profileName],
                    'conflict_check' => [['status' => 'info', 'text' => 'If username already exists, MikroTik may reject duplicate; use unique customer username.']],
                    'safe_rule' => 'This creates a PPP secret only when username/password are provided.',
                ],
            ],
        ];
    }

    private function pppoePlan(array $snapshot, array $data): array
    {
        $poolName = $data['pool_name'] ?: 'pppoe-pool';
        $poolRange = $data['pool_range'] ?: '10.10.10.10-10.10.10.254';
        $profileName = $data['profile_name'] ?: 'pppoe-profile';
        $serverName = $data['server_name'] ?: 'isp-manager-pppoe';
        $interface = $data['interface'] ?: 'ether2';

        return [
            'ok' => true,
            'title' => 'PPPoE full setup plan',
            'summary' => [
                'Interfaces: '.count($snapshot['interfaces']),
                'IP addresses: '.count($snapshot['addresses']),
                'Existing IP pools: '.count($snapshot['pools']),
                'Existing PPP profiles: '.count($snapshot['ppp_profiles']),
                'Existing PPPoE servers: '.count($snapshot['pppoe_servers']),
            ],
            'steps' => [
                "Create/update IP pool: {$poolName}",
                "Create/update PPP profile: {$profileName}",
                "Enable PPPoE server '{$serverName}' on selected interface",
                'Existing unrelated MikroTik rules/config will not be removed.',
            ],
            'warnings' => [
                'Interface must be correct LAN/customer-facing port.',
                'IP pool range must not conflict with existing IP plan.',
            ],
            'details' => $this->details($snapshot, ['interfaces', 'addresses', 'pools', 'ppp_profiles', 'pppoe_servers']),
            'blueprint' => [
                $this->poolBlueprint($snapshot, $poolName, $poolRange),
                [
                    'title' => "PPP profile: {$profileName}",
                    'will_do' => "Create or replace PPP profile named {$profileName}.",
                    'values' => [
                        'local-address' => $data['local_address'] ?: '10.10.10.1',
                        'remote-address' => $poolName,
                        'dns-server' => $data['dns_server'] ?: '8.8.8.8,1.1.1.1',
                        'only-one' => 'yes',
                    ],
                    'conflict_check' => $this->nameConflict($snapshot['ppp_profiles'] ?? [], 'name', $profileName, 'Profile'),
                    'safe_rule' => 'Only same-name profile will be replaced; other profiles will not be touched.',
                ],
                [
                    'title' => "PPPoE server: {$serverName}",
                    'will_do' => "Create or replace PPPoE server service {$serverName}.",
                    'values' => [
                        'interface' => $interface,
                        'default-profile' => $profileName,
                        'disabled' => 'no',
                    ],
                    'conflict_check' => array_merge(
                        $this->nameConflict($snapshot['pppoe_servers'] ?? [], 'service-name', $serverName, 'PPPoE server'),
                        [$this->interfaceCheck($snapshot, $interface)]
                    ),
                    'safe_rule' => 'Only same service-name PPPoE server will be replaced.',
                ],
            ],
        ];
    }

    private function btrcPlan(array $snapshot): array
    {
        $hasRemoteAction = collect($snapshot['logging_actions'])->contains(fn ($a) => ($a['name'] ?? '') === 'isp-manager-remote');

        return [
            'ok' => true,
            'title' => 'BTRC log server setup plan',
            'summary' => [
                'Remote syslog action: '.($hasRemoteAction ? 'exists' : 'missing'),
                'Logging rules: '.count($snapshot['logging_rules']),
            ],
            'steps' => [
                'Configure MikroTik remote syslog action to this software server.',
                'Enable PPP, DNS, firewall and system logging topics.',
                'Add ISP Manager web activity firewall log rule for TCP 80/443.',
                'Existing ISP Manager logging rules may be replaced safely.',
            ],
            'warnings' => [
                'APP_URL must be reachable from MikroTik, not localhost.',
                'High traffic routers can generate many logs; storage planning is needed.',
            ],
            'details' => $this->details($snapshot, ['logging_actions', 'logging_rules', 'interfaces']),
            'blueprint' => [
                [
                    'title' => 'Remote syslog action',
                    'will_do' => 'Create isp-manager-remote logging action.',
                    'values' => [
                        'target' => 'remote',
                        'remote' => 'log_server_host from form',
                        'remote-port' => config('mikrotik.syslog_port', 514),
                    ],
                    'conflict_check' => $this->nameConflict($snapshot['logging_actions'] ?? [], 'name', 'isp-manager-remote', 'Logging action'),
                    'safe_rule' => 'Only ISP Manager named logging action will be replaced.',
                ],
                [
                    'title' => 'Logging topics',
                    'will_do' => 'Enable PPP, DNS, firewall and system logging to remote action.',
                    'values' => [
                        'topics' => 'ppp,info / ppp,account / dns,debug / firewall,info / system,info',
                    ],
                    'conflict_check' => [['status' => 'info', 'text' => 'Existing ISP Manager remote logging rules will be replaced to avoid duplicates.']],
                    'safe_rule' => 'Rules using other actions will not be removed.',
                ],
            ],
        ];
    }

    private function dhcpClientPlan(array $snapshot, array $data): array
    {
        $interface = $data['interface'] ?? 'ether1';

        return [
            'ok' => true,
            'title' => 'WAN DHCP client setup plan',
            'summary' => [
                'Interfaces found: '.count($snapshot['interfaces']),
                'Routes found: '.count($snapshot['routes']),
            ],
            'steps' => [
                "Create/replace DHCP client on interface {$interface}",
                'Use peer DNS and peer NTP from upstream if available',
                'Add default route from upstream DHCP',
                'Existing unrelated DHCP clients will not be removed.',
            ],
            'warnings' => [
                'Only use this on WAN/upstream interface.',
                'Do not run this on customer LAN interface.',
            ],
            'details' => $this->details($snapshot, ['interfaces', 'addresses', 'routes']),
            'blueprint' => [
                [
                    'title' => "DHCP client on {$interface}",
                    'will_do' => "Create ISP Manager WAN DHCP client on {$interface}.",
                    'values' => [
                        'use-peer-dns' => 'yes',
                        'use-peer-ntp' => 'yes',
                        'add-default-route' => 'yes',
                    ],
                    'conflict_check' => [$this->interfaceCheck($snapshot, $interface)],
                    'safe_rule' => 'Only DHCP client with comment "ISP Manager WAN DHCP client" will be replaced.',
                ],
            ],
        ];
    }

    private function poolBlueprint(array $snapshot, string $poolName, string $poolRange): array
    {
        return [
            'title' => "IP pool: {$poolName}",
            'will_do' => "Create or replace IP pool {$poolName}.",
            'values' => [
                'name' => $poolName,
                'ranges' => $poolRange,
            ],
            'conflict_check' => array_merge(
                $this->nameConflict($snapshot['pools'] ?? [], 'name', $poolName, 'IP pool'),
                $this->poolRangeConflicts($snapshot['pools'] ?? [], $poolName, $poolRange)
            ),
            'safe_rule' => 'Only same-name pool will be replaced; other pools will not be touched.',
        ];
    }

    private function nameConflict(array $items, string $field, string $target, string $label): array
    {
        foreach ($items as $item) {
            if (($item[$field] ?? null) === $target) {
                return [[
                    'status' => 'warning',
                    'text' => "{$label} named {$target} already exists; assistant will replace only this same-name item.",
                ]];
            }
        }

        return [[
            'status' => 'ok',
            'text' => "{$label} named {$target} not found; new item will be created.",
        ]];
    }

    private function interfaceCheck(array $snapshot, string $interface): array
    {
        foreach (($snapshot['interfaces'] ?? []) as $item) {
            if (($item['name'] ?? null) === $interface) {
                return [
                    'status' => (($item['disabled'] ?? 'false') === 'true') ? 'warning' : 'ok',
                    'text' => "Interface {$interface} found; running=".($item['running'] ?? '-').', disabled='.($item['disabled'] ?? '-'),
                ];
            }
        }

        return [
            'status' => 'danger',
            'text' => "Interface {$interface} was not found. Do not apply until interface name is fixed.",
        ];
    }

    private function poolRangeConflicts(array $pools, string $poolName, string $targetRange): array
    {
        $checks = [];
        foreach ($pools as $pool) {
            $existingName = $pool['name'] ?? '';
            $existingRange = $pool['ranges'] ?? '';
            if ($existingName === $poolName || $existingRange === '') {
                continue;
            }

            if ($this->rangesOverlap($targetRange, $existingRange)) {
                $checks[] = [
                    'status' => 'danger',
                    'text' => "Pool range {$targetRange} overlaps existing pool {$existingName} ({$existingRange}).",
                ];
            }
        }

        if (empty($checks)) {
            $checks[] = [
                'status' => 'ok',
                'text' => "Pool range {$targetRange} does not overlap other detected pools.",
            ];
        }

        return $checks;
    }

    private function rangesOverlap(string $a, string $b): bool
    {
        $ra = $this->rangeBounds($a);
        $rb = $this->rangeBounds($b);
        if (! $ra || ! $rb) {
            return false;
        }

        return $ra[0] <= $rb[1] && $rb[0] <= $ra[1];
    }

    private function rangeBounds(string $range): ?array
    {
        $first = explode(',', $range)[0];
        $parts = explode('-', $first);
        $start = ip2long(trim($parts[0] ?? ''));
        $end = ip2long(trim($parts[1] ?? $parts[0] ?? ''));

        if ($start === false || $end === false) {
            return null;
        }

        return [min($start, $end), max($start, $end)];
    }

    private function details(array $snapshot, ?array $only = null): array
    {
        $all = [
            'interfaces' => [
                'title' => 'Interfaces',
                'headers' => ['Name', 'Type', 'Running', 'Disabled', 'Comment'],
                'rows' => $this->rows($snapshot['interfaces'] ?? [], ['name', 'type', 'running', 'disabled', 'comment']),
            ],
            'addresses' => [
                'title' => 'IP Addresses',
                'headers' => ['Address', 'Interface', 'Network', 'Disabled'],
                'rows' => $this->rows($snapshot['addresses'] ?? [], ['address', 'interface', 'network', 'disabled']),
            ],
            'routes' => [
                'title' => 'Routes',
                'headers' => ['Dst Address', 'Gateway', 'Distance', 'Active'],
                'rows' => $this->rows($snapshot['routes'] ?? [], ['dst-address', 'gateway', 'distance', 'active']),
            ],
            'pools' => [
                'title' => 'IP Pools',
                'headers' => ['Name', 'Ranges', 'Next Pool'],
                'rows' => $this->rows($snapshot['pools'] ?? [], ['name', 'ranges', 'next-pool']),
            ],
            'ppp_profiles' => [
                'title' => 'PPP Profiles',
                'headers' => ['Name', 'Local Address', 'Remote Address', 'Rate Limit', 'Only One'],
                'rows' => $this->rows($snapshot['ppp_profiles'] ?? [], ['name', 'local-address', 'remote-address', 'rate-limit', 'only-one']),
            ],
            'pppoe_servers' => [
                'title' => 'PPPoE Servers',
                'headers' => ['Service Name', 'Interface', 'Default Profile', 'Disabled'],
                'rows' => $this->rows($snapshot['pppoe_servers'] ?? [], ['service-name', 'interface', 'default-profile', 'disabled']),
            ],
            'logging_actions' => [
                'title' => 'Logging Actions',
                'headers' => ['Name', 'Target', 'Remote', 'Remote Port'],
                'rows' => $this->rows($snapshot['logging_actions'] ?? [], ['name', 'target', 'remote', 'remote-port']),
            ],
            'logging_rules' => [
                'title' => 'Logging Rules',
                'headers' => ['Topics', 'Action', 'Disabled'],
                'rows' => $this->rows($snapshot['logging_rules'] ?? [], ['topics', 'action', 'disabled']),
            ],
            'nat_rules' => [
                'title' => 'NAT Rules',
                'headers' => ['Chain', 'Out Interface', 'Action', 'Comment'],
                'rows' => $this->rows($snapshot['nat_rules'] ?? [], ['chain', 'out-interface', 'action', 'comment']),
            ],
        ];

        if ($only === null) {
            return $all;
        }

        return array_intersect_key($all, array_flip($only));
    }

    private function rows(array $items, array $keys): array
    {
        return array_map(function ($item) use ($keys) {
            return array_map(fn ($key) => $item[$key] ?? '-', $keys);
        }, $items);
    }

    private function wanIpCheck(array $snapshot, string $wanIp): array
    {
        if (! str_contains($wanIp, '/')) {
            return ['status' => 'danger', 'text' => 'WAN IP must include CIDR, example 192.168.1.2/24.'];
        }

        foreach (($snapshot['addresses'] ?? []) as $address) {
            if (($address['address'] ?? '') === $wanIp) {
                return ['status' => 'warning', 'text' => "WAN IP {$wanIp} already exists on interface ".($address['interface'] ?? '-').'.'];
            }
        }

        return ['status' => 'ok', 'text' => "WAN IP {$wanIp} is not already assigned."];
    }

    private function defaultRouteChecks(array $snapshot, string $gateway): array
    {
        $checks = [];
        foreach (($snapshot['routes'] ?? []) as $route) {
            if (($route['dst-address'] ?? '') === '0.0.0.0/0') {
                $checks[] = [
                    'status' => (($route['gateway'] ?? '') === $gateway) ? 'ok' : 'warning',
                    'text' => 'Existing default route gateway: '.($route['gateway'] ?? '-'),
                ];
            }
        }

        if (empty($checks)) {
            $checks[] = ['status' => 'ok', 'text' => 'No existing default route detected.'];
        }

        return $checks;
    }

    private function natCheck(array $snapshot, string $wan): array
    {
        foreach (($snapshot['nat_rules'] ?? []) as $rule) {
            if (($rule['chain'] ?? '') === 'srcnat' && ($rule['out-interface'] ?? '') === $wan && ($rule['action'] ?? '') === 'masquerade') {
                return ['status' => 'warning', 'text' => "Masquerade NAT already exists for {$wan}."];
            }
        }

        return ['status' => 'ok', 'text' => "No masquerade NAT detected for {$wan}; new rule will be created."];
    }

    private function applyPppoe(MikroTikService $mt, array $data): array
    {
        $poolName = $data['pool_name'] ?: 'pppoe-pool';
        $poolRange = $data['pool_range'] ?: '10.10.10.10-10.10.10.254';
        $profileName = $data['profile_name'] ?: 'pppoe-profile';
        $localAddress = $data['local_address'] ?: '10.10.10.1';
        $interface = $data['interface'] ?: 'ether2';
        $serverName = $data['server_name'] ?: 'isp-manager-pppoe';

        $this->replaceByName($mt, '/ip/pool', $poolName, ['name' => $poolName, 'ranges' => $poolRange]);
        $this->replaceByName($mt, '/ppp/profile', $profileName, [
            'name' => $profileName,
            'local-address' => $localAddress,
            'remote-address' => $poolName,
            'dns-server' => $data['dns_server'] ?: '8.8.8.8,1.1.1.1',
            'only-one' => 'yes',
        ]);
        $this->replaceByName($mt, '/interface/pppoe-server/server', $serverName, [
            'service-name' => $serverName,
            'interface' => $interface,
            'default-profile' => $profileName,
            'disabled' => 'no',
        ], 'service-name');

        return [
            "IP pool {$poolName} configured.",
            "PPP profile {$profileName} configured.",
            "PPPoE server {$serverName} enabled on {$interface}.",
        ];
    }

    private function applyStaticIpPppoe(MikroTikService $mt, array $data): array
    {
        $identity = $data['identity'] ?: 'ISP-Gateway';
        $wan = $data['wan_interface'] ?: 'ether1';
        $lan = $data['lan_interface'] ?: ($data['interface'] ?: 'ether2');
        $wanIp = $data['wan_ip_address'] ?: null;
        $gateway = $data['gateway'] ?: null;
        $dns = $data['dns_server'] ?: '8.8.8.8,8.8.4.4';
        $poolName = $data['pool_name'] ?: 'pppoe-pool';
        $poolRange = $data['pool_range'] ?: '10.10.10.10-10.10.10.254';
        $profileName = $data['profile_name'] ?: 'pppoe-profile';
        $serviceName = $data['pppoe_service_name'] ?: ($data['server_name'] ?: 'isp-manager-pppoe');
        $localAddress = $data['local_address'] ?: $this->gatewayFromPool($poolRange);
        $customerUsername = $data['customer_username'] ?: null;
        $customerPassword = $data['customer_password'] ?: null;

        $results = [];

        $mt->comm('/system/identity/set', ['name' => $identity]);
        $results[] = "Identity set to {$identity}.";

        if ($wanIp) {
            $this->replaceByComment($mt, '/ip/address', 'ISP Manager WAN static IP', [
                'address' => $wanIp,
                'interface' => $wan,
                'comment' => 'ISP Manager WAN static IP',
            ]);
            $results[] = "WAN static IP {$wanIp} added on {$wan}.";
        }

        if ($gateway) {
            $this->replaceByComment($mt, '/ip/route', 'ISP Manager default route', [
                'dst-address' => '0.0.0.0/0',
                'gateway' => $gateway,
                'comment' => 'ISP Manager default route',
            ]);
            $results[] = "Default gateway {$gateway} configured.";
        }

        $mt->comm('/ip/dns/set', [
            'servers' => $dns,
            'allow-remote-requests' => 'yes',
        ]);
        $results[] = "DNS configured: {$dns}.";

        $this->replaceByComment($mt, '/ip/firewall/nat', 'ISP Manager WAN masquerade', [
            'chain' => 'srcnat',
            'out-interface' => $wan,
            'action' => 'masquerade',
            'comment' => 'ISP Manager WAN masquerade',
        ]);
        $results[] = "NAT masquerade configured on {$wan}.";

        $this->replaceByName($mt, '/ip/pool', $poolName, ['name' => $poolName, 'ranges' => $poolRange]);
        $results[] = "IP pool {$poolName} configured.";

        $this->replaceByName($mt, '/ppp/profile', $profileName, [
            'name' => $profileName,
            'local-address' => $localAddress,
            'remote-address' => $poolName,
            'dns-server' => $dns,
            'only-one' => 'yes',
        ]);
        $results[] = "PPP profile {$profileName} configured.";

        $this->replaceByName($mt, '/interface/pppoe-server/server', $serviceName, [
            'service-name' => $serviceName,
            'interface' => $lan,
            'default-profile' => $profileName,
            'disabled' => 'no',
        ], 'service-name');
        $results[] = "PPPoE server {$serviceName} enabled on {$lan}.";

        if ($customerUsername && $customerPassword) {
            $this->replaceByName($mt, '/ppp/secret', $customerUsername, [
                'name' => $customerUsername,
                'password' => $customerPassword,
                'service' => 'pppoe',
                'profile' => $profileName,
            ]);
            $results[] = "PPP secret {$customerUsername} configured.";
        }

        return $results;
    }

    private function applyBtrc(MikroTikService $mt, array $data): array
    {
        $host = $data['log_server_host'] ?? null;
        $port = (int) ($data['syslog_port'] ?? config('mikrotik.syslog_port', 514));

        if (! $host) {
            return ['Log server host missing. Set APP_URL or provide reachable host.'];
        }

        $results = $mt->configureRemoteSyslog($host, $port);

        return array_values($results);
    }

    private function applyDhcpClient(MikroTikService $mt, array $data): array
    {
        $interface = $data['interface'] ?: 'ether1';
        $comment = 'ISP Manager WAN DHCP client';

        $existing = $mt->comm('/ip/dhcp-client/print') ?: [];
        foreach ($existing as $client) {
            if (($client['comment'] ?? '') === $comment && ! empty($client['.id'])) {
                $mt->comm('/ip/dhcp-client/remove', ['.id' => $client['.id']]);
            }
        }

        $mt->comm('/ip/dhcp-client/add', [
            'interface' => $interface,
            'use-peer-dns' => 'yes',
            'use-peer-ntp' => 'yes',
            'add-default-route' => 'yes',
            'disabled' => 'no',
            'comment' => $comment,
        ]);

        return ["DHCP client enabled on {$interface}."];
    }

    private function replaceByName(MikroTikService $mt, string $menu, string $name, array $params, string $nameField = 'name'): void
    {
        $existing = $mt->comm($menu.'/print', ['?'.$nameField => $name]) ?: [];
        foreach ($existing as $item) {
            if (! empty($item['.id'])) {
                $mt->comm($menu.'/remove', ['.id' => $item['.id']]);
            }
        }

        $mt->comm($menu.'/add', $params);
    }

    private function replaceByComment(MikroTikService $mt, string $menu, string $comment, array $params): void
    {
        $existing = $mt->comm($menu.'/print') ?: [];
        foreach ($existing as $item) {
            if (($item['comment'] ?? '') === $comment && ! empty($item['.id'])) {
                $mt->comm($menu.'/remove', ['.id' => $item['.id']]);
            }
        }

        $mt->comm($menu.'/add', $params);
    }

    private function addressOnInterface(array $snapshot, string $interface): string
    {
        foreach (($snapshot['addresses'] ?? []) as $address) {
            if (($address['interface'] ?? '') === $interface) {
                return $address['address'] ?? '';
            }
        }

        return '';
    }

    private function suggestPoolRange(array $snapshot): string
    {
        foreach (['10.10.10.10-10.10.10.254', '10.20.20.10-10.20.20.254', '172.16.10.10-172.16.10.254'] as $range) {
            if (count($this->poolRangeConflicts($snapshot['pools'] ?? [], '__new__', $range)) === 1
                && ($this->poolRangeConflicts($snapshot['pools'] ?? [], '__new__', $range)[0]['status'] ?? '') === 'ok') {
                return $range;
            }
        }

        return '10.99.99.10-10.99.99.254';
    }

    private function gatewayFromPool(string $range): string
    {
        $bounds = $this->rangeBounds($range);
        if (! $bounds) {
            return '10.10.10.1';
        }

        $start = long2ip($bounds[0]);
        $parts = explode('.', $start);
        $parts[3] = '1';

        return implode('.', $parts);
    }
}
