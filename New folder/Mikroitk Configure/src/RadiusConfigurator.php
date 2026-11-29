<?php

declare(strict_types=1);

namespace Mikroitk;

use InvalidArgumentException;

/**
 * RadiusConfigurator wires a MikroTik to an external RADIUS-based API billing
 * server. Hotspot (captive portal) is implemented; PPPoE is deliberately left
 * for a later release because it uses /ppp/aaa instead of /ip/hotspot/profile.
 */
final class RadiusConfigurator
{
    /** UDP ports that must be reachable for Radius to work end to end. */
    private const AUTH_PORT = 1812;
    private const ACCT_PORT = 1813;
    private const INCOMING_PORT = 1700;

    public function __construct(private readonly RouterOsClient $router)
    {
    }

    public function discover(): array
    {
        $identity = $this->router->command('/system/identity/print');
        $resource = $this->router->command('/system/resource/print');

        $servers = [];
        foreach ($this->safe('/radius/print') as $row) {
            $servers[] = [
                'id' => $row['.id'] ?? '',
                'address' => $row['address'] ?? '',
                'service' => $row['service'] ?? '',
                'secret' => $this->maskSecret((string) ($row['secret'] ?? '')),
                'authentication-port' => $row['authentication-port'] ?? (string) self::AUTH_PORT,
                'accounting-port' => $row['accounting-port'] ?? (string) self::ACCT_PORT,
                'timeout' => $row['timeout'] ?? '1s',
            ];
        }

        $profiles = [];
        foreach ($this->safe('/ip/hotspot/profile/print') as $row) {
            $profiles[] = [
                'name' => $row['name'] ?? '',
                'use-radius' => $this->truthy($row['use-radius'] ?? false) ? 'yes' : 'no',
                'radius-accounting' => $this->truthy($row['radius-accounting'] ?? true) ? 'yes' : 'no',
                'radius-interim-update' => $row['radius-interim-update'] ?? 'received',
                'nas-port-type' => $row['nas-port-type'] ?? '',
                'radius-mac-format' => $row['radius-mac-format'] ?? '',
                'radius-default-domain' => $row['radius-default-domain'] ?? '',
                'radius-location-name' => $row['radius-location-name'] ?? '',
            ];
        }

        $incoming = $this->safe('/radius/incoming/print');
        $userProfiles = array_map(
            static fn (array $row): string => (string) ($row['name'] ?? ''),
            $this->safe('/ip/hotspot/user/profile/print'),
        );

        return [
            'router' => [
                'identity' => $identity[0]['name'] ?? 'MikroTik',
                'model' => $resource[0]['board-name'] ?? 'Unknown',
                'version' => $resource[0]['version'] ?? 'Unknown',
            ],
            'servers' => $servers,
            'profiles' => $profiles,
            'hotspotServers' => $this->hotspotServers($profiles),
            'localUsers' => $this->localUsers(),
            'userProfiles' => array_values(array_filter($userProfiles)),
            'incoming' => [
                'accept' => $this->truthy($incoming[0]['accept'] ?? false) ? 'yes' : 'no',
                'port' => $incoming[0]['port'] ?? (string) self::INCOMING_PORT,
            ],
            'firewallRules' => $this->firewallRules(),
            'activeUsers' => count($this->safe('/ip/hotspot/active/print')),
            'suggestedProfile' => $this->suggestedProfile($profiles),
        ];
    }

    /**
     * Each enabled Hotspot server and the profile it is bound to. A server whose
     * profile has use-radius=no never contacts the billing server, so the
     * wizard has to show this to explain "login works but no Radius request".
     */
    private function hotspotServers(array $profiles): array
    {
        $radiusEnabled = [];
        foreach ($profiles as $profile) {
            if ($this->truthy($profile['use-radius'] ?? false)) {
                $radiusEnabled[] = (string) ($profile['name'] ?? '');
            }
        }

        $servers = [];
        foreach ($this->safe('/ip/hotspot/print') as $row) {
            $profileName = (string) ($row['profile'] ?? 'default');
            $disabled = $this->truthy($row['disabled'] ?? false);
            $servers[] = [
                'name' => $row['name'] ?? '',
                'interface' => $row['interface'] ?? '',
                'profile' => $profileName,
                'disabled' => $disabled ? 'yes' : 'no',
                'radius' => in_array($profileName, $radiusEnabled, true) ? 'yes' : 'no',
            ];
        }
        return $servers;
    }

    /**
     * Local Hotspot users shadow Radius for the same username, so any enabled
     * entry here silently suppresses billing.
     */
    private function localUsers(): array
    {
        $users = [];
        foreach ($this->safe('/ip/hotspot/user/print') as $row) {
            $users[] = [
                'name' => $row['name'] ?? '',
                'profile' => $row['profile'] ?? '',
                'server' => $row['server'] ?? 'all',
                'disabled' => $this->truthy($row['disabled'] ?? false) ? 'yes' : 'no',
            ];
        }
        return $users;
    }

    public function analyze(string $step, array $data): array
    {
        return match ($step) {
            'server' => $this->analyzeServer($data),
            'profile' => $this->analyzeProfile($data),
            'attributes' => $this->analyzeAttributes($data),
            'coa' => $this->analyzeCoa($data),
            'firewall' => $this->analyzeFirewall($data),
            default => throw new InvalidArgumentException('Unknown Radius setup step.'),
        };
    }

    public function apply(string $step, array $data): array
    {
        $analysis = $this->analyze($step, $data);
        if (!$analysis['valid']) {
            return $analysis;
        }

        $result = match ($step) {
            'server' => $this->applyServer($data),
            'profile' => $this->applyProfile($data),
            'attributes' => $this->applyAttributes($data),
            'coa' => $this->applyCoa($data),
            'firewall' => $this->applyFirewall($data),
        };

        return $analysis + ['applied' => true, 'result' => $result];
    }

    /* ---------------------------------------------------------------
       Step 01 - Radius server entry
       --------------------------------------------------------------- */

    private function analyzeServer(array $data): array
    {
        $errors = [];
        $warnings = [];
        $address = trim((string) ($data['address'] ?? ''));
        $secret = (string) ($data['secret'] ?? '');
        $service = trim((string) ($data['service'] ?? 'hotspot'));

        if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $errors[] = 'Billing server-এর IPv4 বা IPv6 address সঠিক নয়।';
        }
        if (strlen($secret) < 8) {
            $errors[] = 'Shared secret কমপক্ষে ৮ অক্ষরের হতে হবে।';
        }
        if ($service === '') {
            $errors[] = 'Service প্রয়োজন; Hotspot-এর জন্য `hotspot`।';
        }
        if (!in_array($service, ['hotspot', 'ppp'], true)) {
            $warnings[] = "`{$service}` RouterOS-এর একটি পরিচিত service নয়; সাধারণত `hotspot` বা `ppp`।";
        }

        $authPort = $this->port($data, 'authenticationPort', self::AUTH_PORT, $errors);
        $acctPort = $this->port($data, 'accountingPort', self::ACCT_PORT, $errors);
        if ($authPort !== null && $acctPort !== null && $authPort === $acctPort) {
            $errors[] = 'Authentication ও accounting port এক হতে পারে না।';
        }
        $timeout = trim((string) ($data['timeout'] ?? '300ms'));
        if ($timeout !== '' && !$this->validDuration($timeout)) {
            $errors[] = "Timeout `{$timeout}` সঠিক নয়; উদাহরণ `300ms`, `1s`, `2s`।";
        }

        if ($address !== '' && filter_var($address, FILTER_VALIDATE_IP)) {
            foreach ($this->safe('/radius/print') as $row) {
                if (($row['address'] ?? '') === $address) {
                    $warnings[] = 'এই address-এ Radius server আগে থেকেই আছে; secret ও port update হবে।';
                }
            }
            foreach ($this->safe('/ip/address/print') as $row) {
                $cidr = (string) ($row['address'] ?? '');
                if ($cidr === '' || !str_contains($cidr, '/')) {
                    continue;
                }
                [$localIp, $prefix] = explode('/', $cidr, 2);
                if ($this->sameSubnet($address, $localIp, (int) $prefix)) {
                    $warnings[] = "Billing server এই router-এর local subnet ({$cidr})-এ মনে হচ্ছে; internet-এর billing server হলে address ঠিক করুন।";
                }
            }
        }

        return $this->report($errors, $warnings);
    }

    private function applyServer(array $data): array
    {
        $errors = [];
        $address = trim((string) ($data['address'] ?? ''));
        $values = [
            'address' => $address,
            'secret' => (string) ($data['secret'] ?? ''),
            'service' => trim((string) ($data['service'] ?? 'hotspot')),
            'authentication-port' => (string) ($this->port($data, 'authenticationPort', self::AUTH_PORT, $errors) ?? self::AUTH_PORT),
            'accounting-port' => (string) ($this->port($data, 'accountingPort', self::ACCT_PORT, $errors) ?? self::ACCT_PORT),
            'timeout' => trim((string) ($data['timeout'] ?? '300ms')),
            'disabled' => 'no',
        ];

        $existing = $this->find($this->safe('/radius/print'), 'address', $address);
        $existing
            ? $this->router->command('/radius/set', ['.id' => $existing['.id']] + $values)
            : $this->router->command('/radius/add', $values);

        return ['message' => "Radius server {$address} যোগ হয়েছে।", 'address' => $address];
    }

    /* ---------------------------------------------------------------
       Step 02 - Hotspot profile
       --------------------------------------------------------------- */

    private function analyzeProfile(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['profileName'] ?? ''));
        $profile = $this->find($this->safe('/ip/hotspot/profile/print'), 'name', $name);
        if ($profile === null) {
            $errors[] = "Hotspot server profile `{$name}` পাওয়া যায়নি।";
        }

        if ($this->find($this->safe('/radius/print'), 'address', trim((string) ($data['serverAddress'] ?? ''))) === null
            && trim((string) ($data['serverAddress'] ?? '')) !== '') {
            $warnings[] = 'ধাপ ০১-এ যোগ করা Radius server-টি এখন পাওয়া যাচ্ছে না।';
        }

        $nasPortType = trim((string) ($data['nasPortType'] ?? ''));
        if ($nasPortType !== '' && !in_array($nasPortType, ['ethernet', 'wireless-802.11'], true)) {
            $errors[] = 'NAS port type `ethernet` বা `wireless-802.11` হতে হবে।';
        }
        $macFormat = trim((string) ($data['macFormat'] ?? ''));
        if ($macFormat !== '' && !$this->validMacFormat($macFormat)) {
            $errors[] = 'MAC format ভুল; উদাহরণ `XX:XX:XX:XX:XX:XX` বা `XX-XX-XX-XX-XX-XX`।';
        }
        $interim = trim((string) ($data['interimUpdate'] ?? '5m'));
        if ($interim !== '' && $interim !== 'received' && !$this->validDuration($interim)) {
            $errors[] = "Interim update `{$interim}` সঠিক নয়; উদাহরণ `5m`, `300s` অথবা `received`।";
        }

        if (empty($data['useRadius'])) {
            $errors[] = 'Use Radius ছাড়া login লোকাল database থেকেই হবে, billing server-এ যাবে না।';
        }
        if (!empty($data['useRadius']) && empty($data['radiusAccounting'])) {
            $warnings[] = 'Radius accounting বন্ধ থাকলে বিলিং server-এ usage হিসাব জমা হবে না।';
        }
        if (!empty($data['useRadius']) && !$this->hasRadiusService('hotspot')) {
            $errors[] = 'কোনো Radius server-এ `service=hotspot` নেই; ধাপ ০১ আগে save করুন।';
        }
        if ($profile !== null && !$this->truthy($profile['use-radius'] ?? false) && !empty($data['useRadius'])) {
            $warnings[] = 'এই profile-এ এখনো `use-radius=no`; save করলে চালু হবে।';
        }

        // Enabling the profile is not enough: the running Hotspot server must be
        // bound to it, otherwise clients keep using the old profile.
        $servers = $this->safe('/ip/hotspot/print');
        if ($servers === []) {
            $warnings[] = 'কোনো `/ip/hotspot/server` নেই; profile বদলালেও captive portal চালু হবে না।';
        } else {
            $enabled = array_values(array_filter(
                $servers,
                fn (array $row): bool => !$this->truthy($row['disabled'] ?? false),
            ));
            $bound = array_values(array_filter(
                $enabled,
                fn (array $row): bool => ($row['profile'] ?? 'default') === $name,
            ));
            $unbound = array_values(array_filter(
                $enabled,
                fn (array $row): bool => ($row['profile'] ?? 'default') !== $name,
            ));

            if ($bound === []) {
                $using = implode(', ', array_unique(array_map(
                    static fn (array $row): string => (string) ($row['profile'] ?? 'default'),
                    $unbound,
                )));
                $errors[] = "চালু কোনো Hotspot server `{$name}` profile ব্যবহার করছে না (এখন: {$using})। "
                    . "এই অবস্থায় একটি request-ও billing server-এ যাবে না।";
            }
            foreach ($unbound as $row) {
                $warnings[] = sprintf(
                    'Hotspot server `%s` এখনো `%s` profile ব্যবহার করছে; সেটির জন্য Radius চালু করতে `/ip hotspot server set [find name=%s] profile=%s` চালান।',
                    $row['name'] ?? '?',
                    $row['profile'] ?? 'default',
                    $row['name'] ?? '?',
                    $name,
                );
            }
        }

        $shadowed = array_values(array_filter(
            $this->safe('/ip/hotspot/user/print'),
            fn (array $row): bool => !$this->truthy($row['disabled'] ?? false)
                && !empty($row['name'])
                && !empty($row['password']),
        ));
        if ($shadowed !== []) {
            $names = implode(', ', array_map(static fn (array $row): string => (string) $row['name'], $shadowed));
            $warnings[] = "লোকাল Hotspot user আছে ({$names})। এই নামগুলো RouterOS আগে লোকাল database-এ মেলে, "
                . 'তাই RADIUS-এ request যায় না। যে user বিলিং panel থেকে আসবে সেগুলো সরিয়ে দিন।';
        }

        return $this->report($errors, $warnings);
    }

    private function applyProfile(array $data): array
    {
        $name = trim((string) $data['profileName']);
        $profile = $this->find($this->safe('/ip/hotspot/profile/print'), 'name', $name);
        if ($profile === null) {
            throw new InvalidArgumentException("Hotspot server profile `{$name}` পাওয়া যায়নি।");
        }

        $values = [
            '.id' => $profile['.id'],
            'use-radius' => $this->yesNo($data['useRadius'] ?? false),
            'radius-accounting' => $this->yesNo($data['radiusAccounting'] ?? false),
        ];
        $interim = trim((string) ($data['interimUpdate'] ?? ''));
        if ($interim !== '') {
            $values['radius-interim-update'] = $interim;
        }
        $nasPortType = trim((string) ($data['nasPortType'] ?? ''));
        if ($nasPortType !== '') {
            $values['nas-port-type'] = $nasPortType;
        }
        $macFormat = trim((string) ($data['macFormat'] ?? ''));
        if ($macFormat !== '') {
            $values['radius-mac-format'] = $macFormat;
        }
        $domain = trim((string) ($data['defaultDomain'] ?? ''));
        if ($domain !== '') {
            $values['radius-default-domain'] = $domain;
        }
        $location = trim((string) ($data['locationName'] ?? ''));
        if ($location !== '') {
            $values['radius-location-name'] = $location;
        }

        $this->router->command('/ip/hotspot/profile/set', $values);

        return ['message' => "`{$name}` profile-এ RADIUS চালু হয়েছে।", 'profileName' => $name];
    }

    /* ---------------------------------------------------------------
       Step 03 - Mikrotik-Group user profile
       --------------------------------------------------------------- */

    private function analyzeAttributes(array $data): array
    {
        $errors = [];
        $warnings = [];
        $name = trim((string) ($data['groupName'] ?? ''));
        if ($name === '') {
            $errors[] = 'Mikrotik-Group নাম প্রয়োজন; যে নাম billing server পাঠায় সেটাই দিন।';
        } elseif (!preg_match('/^[A-Za-z0-9_. -]{1,64}$/', $name)) {
            $errors[] = 'Group নামে ব্যবহার করা যাবে না এমন অক্ষর আছে।';
        }

        $rateLimit = trim((string) ($data['rateLimit'] ?? ''));
        if ($rateLimit !== '' && !$this->validRateLimit($rateLimit)) {
            $errors[] = "Rate limit `{$rateLimit}` সঠিক নয়; উদাহরণ `2M/5M`, `512k/2M`।";
        }
        $shared = $data['sharedUsers'] ?? '';
        if ($shared !== '' && (!is_numeric($shared) || (int) $shared < 1 || (int) $shared > 100)) {
            $errors[] = 'Shared users ১ থেকে ১০০-এর মধ্যে দিন।';
        }
        $sessionTimeout = trim((string) ($data['sessionTimeout'] ?? ''));
        if ($sessionTimeout !== '' && !$this->validDuration($sessionTimeout)) {
            $errors[] = "Session timeout `{$sessionTimeout}` সঠিক নয়; উদাহরণ `1h`, `30m`।";
        }
        $idleTimeout = trim((string) ($data['idleTimeout'] ?? ''));
        if ($idleTimeout !== '' && $idleTimeout !== 'none' && !$this->validDuration($idleTimeout)) {
            $errors[] = "Idle timeout `{$idleTimeout}` সঠিক নয়; উদাহরণ `5m`, `none`।";
        }

        if ($name !== '' && $this->find($this->safe('/ip/hotspot/user/profile/print'), 'name', $name)) {
            $warnings[] = 'এই নামে profile আগে থেকেই আছে; values update হবে।';
        }

        if ($name !== '' && $this->hasRadiusService('hotspot') === false) {
            $errors[] = 'কোনো Radius server-এ `service=hotspot` নেই; ধাপ ০১ আগে save করুন।';
        }

        return $this->report($errors, $warnings);
    }

    private function applyAttributes(array $data): array
    {
        $name = trim((string) $data['groupName']);
        $values = ['shared-users' => (string) ($data['sharedUsers'] ?? '1')];
        $rateLimit = trim((string) ($data['rateLimit'] ?? ''));
        if ($rateLimit !== '') {
            $values['rate-limit'] = $rateLimit;
        }
        $sessionTimeout = trim((string) ($data['sessionTimeout'] ?? ''));
        if ($sessionTimeout !== '') {
            $values['session-timeout'] = $sessionTimeout;
        }
        $idleTimeout = trim((string) ($data['idleTimeout'] ?? ''));
        if ($idleTimeout !== '') {
            $values['idle-timeout'] = $idleTimeout === 'none' ? 'none' : $idleTimeout;
        }

        $existing = $this->find($this->safe('/ip/hotspot/user/profile/print'), 'name', $name);
        $existing
            ? $this->router->command('/ip/hotspot/user/profile/set', ['.id' => $existing['.id']] + $values)
            : $this->router->command('/ip/hotspot/user/profile/add', ['name' => $name] + $values);

        return [
            'message' => "Mikrotik-Group `{$name}` local profile তৈরি হয়েছে।",
            'groupName' => $name,
        ];
    }

    /* ---------------------------------------------------------------
       Step 04 - CoA / Disconnect incoming
       --------------------------------------------------------------- */

    private function analyzeCoa(array $data): array
    {
        $errors = [];
        $warnings = [];

        if (empty($data['accept'])) {
            $warnings[] = 'CoA/DM বন্ধ থাকলে billing থেকে সেশন ছিঁড়ে দেওয়া বা গতি বদলানো কাজ করবে না।';
        }
        $port = $this->port($data, 'incomingPort', self::INCOMING_PORT, $errors);
        if ($port !== null && $port !== self::INCOMING_PORT) {
            $warnings[] = self::INCOMING_PORT . "-এর বদলে incoming port {$port} ব্যবহার করছেন; RouterOS-এর default 1700 নিরাপদ, তবে billing panel-ও একই port-এ চালু থাকতে হবে।";
        }
        if ($port !== null && ($port === self::AUTH_PORT || $port === self::ACCT_PORT)) {
            $errors[] = 'Incoming port authentication বা accounting port-এর সাথে মিললে conflict হবে।';
        }
        if (!$this->hasRadiusService('hotspot')) {
            $errors[] = 'Radius server entry নেই; ধাপ ০১ আগে save করুন।';
        }

        return $this->report($errors, $warnings);
    }

    private function applyCoa(array $data): array
    {
        $errors = [];
        $port = $this->port($data, 'incomingPort', self::INCOMING_PORT, $errors) ?? self::INCOMING_PORT;
        $this->router->command('/radius/incoming/set', [
            'accept' => $this->yesNo($data['accept'] ?? false),
            'port' => (string) $port,
        ]);

        return ['message' => 'CoA / Disconnect listener কনফিগার হয়েছে।', 'port' => $port];
    }

    /* ---------------------------------------------------------------
       Step 05 - Firewall
       --------------------------------------------------------------- */

    private function analyzeFirewall(array $data): array
    {
        $errors = [];
        $warnings = [];
        $address = trim((string) ($data['serverAddress'] ?? $data['address'] ?? ''));

        if ($address !== '' && !filter_var($address, FILTER_VALIDATE_IP)) {
            $errors[] = 'Billing server address সঠিক IPv4/IPv6 নয়।';
        }
        if ($address === '') {
            $errors[] = 'Firewall rule-এর জন্য billing server address প্রয়োজন।';
        } elseif (!$this->hasRadiusService('hotspot')) {
            $warnings[] = 'Radius server entry নেই; ধাপ ০১ আগে save করুন।';
        }

        foreach ($this->safe('/ip/firewall/filter/print') as $row) {
            $dstPort = (string) ($row['dst-port'] ?? '');
            if ($dstPort === '' || ($row['protocol'] ?? '') !== 'udp' || ($row['chain'] ?? '') !== 'input') {
                continue;
            }
            $ports = array_map('trim', explode(',', $dstPort));
            if (array_intersect($ports, ['1812', '1813'])) {
                $src = (string) ($row['src-address'] ?? '');
                if ($address !== '' && $src !== '' && $src !== $address && !str_contains($src, $address)) {
                    $warnings[] = "আগে থেকেই একটি Radius firewall rule আছে যার src-address `{$src}`; বাইরে থেকে আসা request block হতে পারে।";
                }
            }
        }

        return $this->report($errors, $warnings);
    }

    private function applyFirewall(array $data): array
    {
        $address = trim((string) ($data['serverAddress'] ?? $data['address'] ?? ''));
        $ports = [self::INCOMING_PORT, self::AUTH_PORT, self::ACCT_PORT];
        $comment = 'Radius from billing';

        $values = [
            'chain' => 'input',
            'protocol' => 'udp',
            'src-address' => $address,
            'dst-port' => implode(',', $ports),
            'action' => 'accept',
            'comment' => $comment,
        ];

        $existing = $this->findByComment($this->safe('/ip/firewall/filter/print'), $comment);
        $existing
            ? $this->router->command('/ip/firewall/filter/set', ['.id' => $existing['.id']] + $values)
            : $this->router->command('/ip/firewall/filter/add', $values);

        return ['message' => "Firewall-এ {$address} থেকে UDP 1700, 1812, 1813 allow করা হয়েছে।"];
    }

    /* ---------------------------------------------------------------
       Helpers
       --------------------------------------------------------------- */

    private function firewallRules(): array
    {
        $rules = [];
        foreach ($this->safe('/ip/firewall/filter/print') as $row) {
            $dstPort = (string) ($row['dst-port'] ?? '');
            if ($dstPort === '' || ($row['chain'] ?? '') !== 'input') {
                continue;
            }
            $ports = array_map('trim', explode(',', $dstPort));
            if (!array_intersect($ports, ['1812', '1813', (string) self::INCOMING_PORT])) {
                continue;
            }
            $rules[] = [
                'id' => $row['.id'] ?? '',
                'comment' => $row['comment'] ?? '',
                'src-address' => $row['src-address'] ?? '',
                'dst-port' => $dstPort,
            ];
        }
        return $rules;
    }

    private function suggestedProfile(array $profiles): string
    {
        foreach ($profiles as $profile) {
            if ($this->truthy($profile['use-radius'] ?? false)) {
                return (string) $profile['name'];
            }
        }
        foreach ($profiles as $profile) {
            if (($profile['name'] ?? '') === 'default') {
                return (string) $profile['name'];
            }
        }
        return (string) ($profiles[0]['name'] ?? '');
    }

    private function hasRadiusService(string $service): bool
    {
        foreach ($this->safe('/radius/print') as $row) {
            if ($this->truthy($row['disabled'] ?? false)) {
                continue;
            }
            $list = array_map('trim', explode(',', (string) ($row['service'] ?? '')));
            if (in_array($service, $list, true)) {
                return true;
            }
        }
        return false;
    }

    private function maskSecret(string $secret): string
    {
        if ($secret === '') {
            return '';
        }
        return str_repeat('*', min(strlen($secret), 8)) . (strlen($secret) > 8 ? '…' : '');
    }

    private function port(array $data, string $key, int $default, array &$errors): ?int
    {
        $raw = $data[$key] ?? null;
        if ($raw === null || $raw === '') {
            return $default;
        }
        if (!is_numeric($raw) || (int) $raw < 1 || (int) $raw > 65535) {
            $errors[] = ucfirst(str_replace(['authenticationPort', 'accountingPort', 'incomingPort'], ['Authentication', 'Accounting', 'Incoming'], $key)) . " port 1 থেকে 65535-এর মধ্যে দিন।";
            return null;
        }
        return (int) $raw;
    }

    private function validDuration(string $value): bool
    {
        return (bool) preg_match('/^\d+(\.\d+)?(ms|s|m|h|d|w)$/', $value);
    }

    private function validMacFormat(string $value): bool
    {
        $patterns = [
            '/^XX:XX:XX:XX:XX:XX$/', '/^XX-XX-XX-XX-XX-XX$/', '/^XXXXXXXXXXXX$/',
            '/^XXXXXX-XXXXXX$/', '/^XXXX-XX-XX-XX-XX-XX$/', '/^XXXXXX:XXXXXX$/',
            '/^XX\\.XX\\.XX\\.XX\\.XX\\.XX$/', '/^XXXX-XXXX-XXXX-XXXX$/',
            '/^XXXXXXXX-XXXX$/',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }
        return false;
    }

    private function validRateLimit(string $value): bool
    {
        return (bool) preg_match('/^\d+[kKmMgG]?(\/\d+[kKmMgG]?)?(\s+[^\/]+\s*\/[^\/]+)?$/', $value);
    }

    private function sameSubnet(string $ip, string $localIp, int $prefix): bool
    {
        $ipLong = ip2long($ip);
        $localLong = ip2long($localIp);
        if ($ipLong === false || $localLong === false || $prefix < 0 || $prefix > 32) {
            return false;
        }
        $mask = $prefix === 0 ? 0 : (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
        return ($ipLong & $mask) === ($localLong & $mask);
    }

    private function truthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string) $value)), ['yes', 'true', '1', 'on'], true);
    }

    private function yesNo(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        $value = strtolower(trim((string) $value));
        return in_array($value, ['yes', 'true', '1', 'on'], true) ? 'yes' : 'no';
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
