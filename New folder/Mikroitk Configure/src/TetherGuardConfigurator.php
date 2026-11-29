<?php

declare(strict_types=1);

namespace Mikroitk;

use InvalidArgumentException;
use RuntimeException;

/**
 * Hotspot Tether Guard.
 *
 * Blocks every device that sits BEHIND a hotspot client (mobile hotspot, USB /
 * WiFi tethering, a NAT router) while leaving the primary device online.
 *
 * How it works: a tethered packet arrives with its TTL decremented by one
 * (64 -> 63, 128 -> 127).  The guard installs an IPv4 TTL allow-list on the
 * hotspot interface in /ip/firewall/mangle prerouting:
 *
 *   accept udp 67,68            (DHCP must keep working)
 *   accept ttl=equal:64         (Android / iOS / macOS / Linux, direct)
 *   accept ttl=equal:128        (Windows, direct)
 *   drop                        (everything else = tethered / secondary)
 *
 * Safety: only rules whose comment starts with "HS-TTL:" are created or
 * removed.  The drop rule is only added when BOTH TTL accept rules are
 * verified present, so a failed run can never black-hole the hotspot.
 */
final class TetherGuardConfigurator
{
    public const PREFIX = 'HS-TTL:';
    public const DHCP_COMMENT = 'HS-TTL: DHCP allow';
    public const TTL64_COMMENT = 'HS-TTL: ttl64 allow';
    public const TTL128_COMMENT = 'HS-TTL: ttl128 allow';
    public const DROP_COMMENT = 'HS-TTL: block tethered';

    public function __construct(private readonly RouterOsClient $router)
    {
    }

    /** Full read-only snapshot used by the UI. */
    public function discover(): array
    {
        $identity = $this->safe('/system/identity/print');
        $resource = $this->safe('/system/resource/print');
        $hotspots = $this->safe('/ip/hotspot/print');
        $serverProfiles = $this->safe('/ip/hotspot/profile/print');
        $userProfiles = $this->safe('/ip/hotspot/user/profile/print');
        $users = $this->safe('/ip/hotspot/user/print');
        $bindings = $this->safe('/ip/hotspot/ip-binding/print');
        $active = $this->safe('/ip/hotspot/active/print');
        $interfaces = $this->safe('/interface/print');
        $addresses = $this->safe('/ip/address/print');
        $bridgePorts = $this->safe('/interface/bridge/port/print');
        $mangle = $this->safe('/ip/firewall/mangle/print');
        $ipv6 = $this->safe('/ipv6/settings/print');

        $version = (string) ($resource[0]['version'] ?? '');
        $major = $this->majorVersion($version);

        $hotspotInterface = '';
        foreach ($hotspots as $hotspot) {
            if (($hotspot['disabled'] ?? 'false') === 'true') {
                continue;
            }
            if (($hotspot['interface'] ?? '') !== '') {
                $hotspotInterface = (string) $hotspot['interface'];
                break;
            }
        }
        if ($hotspotInterface === '' && isset($hotspots[0]['interface'])) {
            $hotspotInterface = (string) $hotspots[0]['interface'];
        }

        $bridgeOf = [];
        foreach ($bridgePorts as $port) {
            if (isset($port['interface'], $port['bridge'])) {
                $bridgeOf[(string) $port['interface']] = (string) $port['bridge'];
            }
        }

        $interfaceList = [];
        foreach ($interfaces as $interface) {
            $name = (string) ($interface['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $interfaceList[] = [
                'name' => $name,
                'type' => (string) ($interface['type'] ?? ''),
                'running' => ($interface['running'] ?? 'false') === 'true',
                'disabled' => ($interface['disabled'] ?? 'false') === 'true',
                'bridge' => $bridgeOf[$name] ?? '',
            ];
        }

        $serverOnInterface = null;
        foreach ($hotspots as $hotspot) {
            if ((string) ($hotspot['interface'] ?? '') === $hotspotInterface) {
                $serverOnInterface = $hotspot;
                break;
            }
        }

        $guard = $this->status($mangle, $hotspotInterface, $major);

        return [
            'router' => [
                'identity' => (string) ($identity[0]['name'] ?? 'MikroTik'),
                'model' => (string) ($resource[0]['board-name'] ?? 'Unknown'),
                'version' => $version !== '' ? $version : 'Unknown',
                'uptime' => (string) ($resource[0]['uptime'] ?? ''),
                'major' => $major,
            ],
            'hotspotInterface' => $hotspotInterface,
            'hotspotServer' => $serverOnInterface === null ? null : [
                'name' => (string) ($serverOnInterface['name'] ?? ''),
                'profile' => (string) ($serverOnInterface['profile'] ?? ''),
                'disabled' => ($serverOnInterface['disabled'] ?? 'false') === 'true',
                'addressesPerMac' => (string) ($serverOnInterface['addresses-per-mac'] ?? ''),
            ],
            'servers' => array_map(static fn (array $row): array => [
                'name' => (string) ($row['name'] ?? ''),
                'interface' => (string) ($row['interface'] ?? ''),
                'profile' => (string) ($row['profile'] ?? ''),
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
            ], $hotspots),
            'serverProfiles' => array_map(static fn (array $row): array => [
                'name' => (string) ($row['name'] ?? ''),
                'loginBy' => (string) ($row['login-by'] ?? ''),
            ], $serverProfiles),
            'interfaces' => $interfaceList,
            'addresses' => array_map(static fn (array $row): array => [
                'address' => (string) ($row['address'] ?? ''),
                'interface' => (string) ($row['interface'] ?? ''),
            ], $addresses),
            'userProfiles' => array_map(static fn (array $row): array => [
                'name' => (string) ($row['name'] ?? ''),
                'sharedUsers' => (string) ($row['shared-users'] ?? ''),
                'rateLimit' => (string) ($row['rate-limit'] ?? ''),
            ], $userProfiles),
            'users' => array_map(static fn (array $row): array => [
                'name' => (string) ($row['name'] ?? ''),
                'mac' => (string) ($row['mac-address'] ?? ''),
                'profile' => (string) ($row['profile'] ?? ''),
                'server' => (string) ($row['server'] ?? ''),
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
                'uptime' => (string) ($row['uptime'] ?? ''),
                'comment' => (string) ($row['comment'] ?? ''),
            ], $users),
            'bindings' => array_map(static fn (array $row): array => [
                'mac' => (string) ($row['mac-address'] ?? ''),
                'address' => (string) ($row['address'] ?? ''),
                'type' => (string) ($row['type'] ?? ''),
                'server' => (string) ($row['server'] ?? ''),
                'comment' => (string) ($row['comment'] ?? ''),
            ], $bindings),
            'active' => array_map(static fn (array $row): array => [
                'user' => (string) ($row['user'] ?? ''),
                'address' => (string) ($row['address'] ?? ''),
                'mac' => (string) ($row['mac-address'] ?? ''),
                'server' => (string) ($row['server'] ?? ''),
                'uptime' => (string) ($row['uptime'] ?? ''),
            ], $active),
            'ipv6' => [
                'supported' => $ipv6 !== [],
                'disabled' => ($ipv6[0]['disable-ipv6'] ?? 'false') === 'true',
            ],
            'guard' => $guard,
        ];
    }

    /**
     * Read-only analysis of a planned apply.  Never writes to the router.
     *
     * @param array{interface?:string,killV6?:bool|string,forceSharedUsers?:bool|string} $data
     */
    public function analyze(array $data): array
    {
        $interface = trim((string) ($data['interface'] ?? ''));
        $errors = [];
        $warnings = [];
        $plan = [];

        if ($interface === '') {
            $errors[] = 'Hotspot interface নির্বাচন করুন।';
        } elseif (!$this->interfaceExists($interface)) {
            $errors[] = "Interface \"{$interface}\" এই রাউটারে নেই।";
        }

        $mangle = $this->safe('/ip/firewall/mangle/print');
        $major = $this->majorVersion((string) ($this->safe('/system/resource/print')[0]['version'] ?? ''));
        $status = $interface !== '' ? $this->status($mangle, $interface, $major) : null;

        if ($status !== null) {
            if ($status['state'] === 'broken') {
                $warnings[] = 'এখন রাউটারে drop rule আছে কিন্তু TTL accept নেই — অর্থাৎ হটস্পটের সব ট্রাফিক ব্লক হচ্ছে। Apply করলে সাথে সাথে ঠিক হয়ে যাবে।';
            }
            if ($status['orderOk'] === false && $status['state'] !== 'off') {
                $warnings[] = 'Rule-গুলোর ক্রম ঠিক নেই (DHCP → ttl64 → ttl128 → drop হওয়া উচিত)। Apply করলে নতুন করে সাজানো হবে।';
            }
            if ($status['foreignDrop'] !== '') {
                $warnings[] = 'এই interface-এ একটি drop rule আছে যেটি এই অ্যাপ তৈরি করেনি (' . $status['foreignDrop'] . ')। সেটি মুছবেন না — প্রয়োজনে WinBox থেকে দেখুন।';
            }
        }

        $bridge = $this->bridgeParent($interface);
        if ($bridge !== '') {
            $warnings[] = "\"{$interface}\" একটি bridge port। যদি হটস্পট bridge-এর উপর চলে, তাহলে interface হিসেবে \"{$bridge}\" দিন — নাহলে rule কাজ করবে না।";
        }

        $hotspotInterface = '';
        foreach ($this->safe('/ip/hotspot/print') as $hotspot) {
            if (($hotspot['disabled'] ?? 'false') !== 'true' && (string) ($hotspot['interface'] ?? '') !== '') {
                $hotspotInterface = (string) $hotspot['interface'];
                break;
            }
        }
        if ($hotspotInterface !== '' && $interface !== '' && $interface !== $hotspotInterface) {
            $warnings[] = "সক্রিয় hotspot server চলে \"{$hotspotInterface}\" interface-এ, কিন্তু আপনি \"{$interface}\" দিয়েছেন। সাধারণত hotspot-এর interface-ই দিতে হয়।";
        }

        $hotspots = $this->safe('/ip/hotspot/print');
        $onInterface = false;
        foreach ($hotspots as $hotspot) {
            if ((string) ($hotspot['interface'] ?? '') === $interface) {
                $onInterface = true;
                break;
            }
        }
        if ($interface !== '' && !$onInterface) {
            $warnings[] = 'এই interface-এ কোনো hotspot server পাওয়া যায়নি। Rule তবুও বসবে, কিন্তু কাজ করবে শুধু যদি এখান দিয়ে হটস্পট ক্লায়েন্ট আসে।';
        }

        $ipv6 = $this->safe('/ipv6/settings/print');
        $ipv6Disabled = ($ipv6[0]['disable-ipv6'] ?? 'false') === 'true';
        $killV6 = $this->yes($data['killV6'] ?? false);
        if (!$ipv6Disabled && !$killV6) {
            $warnings[] = 'IPv6 এখনো চালু। TTL rule শুধু IPv4-এ কাজ করে, তাই IPv6 দিয়ে টিথার্ড ডিভাইস বাইপাস করতে পারে। "IPv6 বন্ধ করুন" টিক দিলে সবচেয়ে নিরাপদ।';
        }

        $forceShared = $this->yes($data['forceSharedUsers'] ?? false);
        $loose = [];
        foreach ($this->safe('/ip/hotspot/user/profile/print') as $profile) {
            if ((string) ($profile['shared-users'] ?? '1') !== '1') {
                $loose[] = (string) ($profile['name'] ?? '?');
            }
        }
        if ($loose !== [] && !$forceShared) {
            $warnings[] = 'এই user profile-গুলোতে shared-users ১-এর বেশি: ' . implode(', ', $loose) . '। "shared-users=1" টিক দিলে একই user দুই ডিভাইসে লগইন করতে পারবে না।';
        }

        if ($interface !== '') {
            $plan = [
                'পুরনো "HS-TTL:" rule সব সরানো হবে (শুধু এই অ্যাপের নিজের rule)।',
                'DHCP allow (udp 67,68) — না থাকলে যোগ হবে।',
                "ttl64 accept — RouterOS v{$major}-এ " . ($major >= 7 ? 'ttl=equal:64' : 'ttl=64'),
                "ttl128 accept — RouterOS v{$major}-এ " . ($major >= 7 ? 'ttl=equal:128' : 'ttl=128'),
                'drop — শুধু উপরের দুটো accept সত্যিই তৈরি হলে যোগ হবে (safety gate)।',
            ];
            if ($killV6) {
                $plan[] = 'IPv6 বন্ধ করা হবে (/ipv6 settings disable-ipv6=yes)।';
            }
            if ($forceShared) {
                $plan[] = 'সব hotspot user profile-এ shared-users=1 বসবে।';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
            'plan' => $plan,
            'status' => $status,
            'major' => $major,
        ];
    }

    /**
     * Idempotent apply.  Safe to run again and again.
     *
     * @param array{interface?:string,killV6?:bool|string,forceSharedUsers?:bool|string} $data
     */
    public function apply(array $data): array
    {
        $interface = trim((string) ($data['interface'] ?? ''));
        if ($interface === '') {
            throw new InvalidArgumentException('Hotspot interface নির্বাচন করুন।');
        }
        if (!$this->interfaceExists($interface)) {
            throw new InvalidArgumentException("Interface \"{$interface}\" এই রাউটারে নেই।");
        }

        $actions = [];
        $syntaxUsed = '';

        // 1) Remove only our own previous rules for this interface.  This
        //    moment is safe: no guard rule on this port, so nothing can be
        //    black-holed by accident.  Other interfaces are left untouched.
        $removed = 0;
        foreach ($this->managedRules($interface) as $rule) {
            $this->router->command('/ip/firewall/mangle/remove', ['.id' => (string) $rule['.id']]);
            $removed++;
        }
        if ($removed > 0) {
            $actions[] = ['kind' => 'remove', 'text' => "পুরনো HS-TTL rule সরানো হয়েছে ({$removed}টি)।"];
        }

        // 2) DHCP must keep working before anything is filtered.
        $dhcpBefore = $this->findDhcpRule($interface);
        if ($dhcpBefore === null) {
            $this->router->command('/ip/firewall/mangle/add', [
                'chain' => 'prerouting',
                'in-interface' => $interface,
                'protocol' => 'udp',
                'dst-port' => '67,68',
                'action' => 'accept',
                'comment' => self::DHCP_COMMENT,
            ]);
            $actions[] = ['kind' => 'add', 'text' => 'DHCP allow rule যোগ হয়েছে (udp 67,68)।'];
        } else {
            $actions[] = ['kind' => 'keep', 'text' => 'DHCP allow আগে থেকেই ছিল — অপরিবর্তিত রাখা হয়েছে।'];
        }

        if ($this->findDhcpRule($interface) === null) {
            $this->removeManaged($interface);
            throw new RuntimeException('DHCP allow rule তৈরি করা যায়নি, তাই drop যোগ করা হয়নি — হটস্পট নিরাপদ আছে।');
        }

        // 3) TTL allow-list.  Try the v7 "mode:value" syntax first, then the
        //    plain v6 form, so the same build works on both versions.
        $ttl64 = $this->addTtlRule($interface, 64, $actions, $syntaxUsed);
        $ttl128 = $this->addTtlRule($interface, 128, $actions, $syntaxUsed);

        // 4) Safety gate: verify both accepts really exist before dropping.
        $managed = $this->managedRules($interface);
        $have64 = $this->hasComment($managed, self::TTL64_COMMENT);
        $have128 = $this->hasComment($managed, self::TTL128_COMMENT);

        if (!$ttl64 || !$ttl128 || !$have64 || !$have128) {
            $this->removeManaged($interface);
            throw new RuntimeException('TTL accept rule দুটো তৈরি করা যায়নি, তাই drop যোগ করা হয়নি — কোনো ট্রাফিক ব্লক হবে না। RouterOS সংস্করণ/অনুমতি দেখে আবার চেষ্টা করুন।');
        }
        $actions[] = ['kind' => 'add', 'text' => 'ttl64 accept যোগ হয়েছে (' . $syntaxUsed . ') — Android/iPhone/Mac/Linux সরাসরি।'];
        $actions[] = ['kind' => 'add', 'text' => 'ttl128 accept যোগ হয়েছে — Windows সরাসরি।'];

        // 5) Only now the drop.
        $this->router->command('/ip/firewall/mangle/add', [
            'chain' => 'prerouting',
            'in-interface' => $interface,
            'action' => 'drop',
            'comment' => self::DROP_COMMENT,
        ]);
        $actions[] = ['kind' => 'add', 'text' => 'drop rule যোগ হয়েছে — টিথার্ড/সেকেন্ডারি ডিভাইস ব্লক।'];

        // 6) Optional hardening.
        if ($this->yes($data['killV6'] ?? false)) {
            try {
                $this->router->command('/ipv6/settings/set', ['disable-ipv6' => 'yes']);
                $actions[] = ['kind' => 'extra', 'text' => 'IPv6 বন্ধ করা হয়েছে।'];
            } catch (\Throwable $error) {
                $actions[] = ['kind' => 'warn', 'text' => 'IPv6 বন্ধ করা যায়নি: ' . $error->getMessage()];
            }
        }

        if ($this->yes($data['forceSharedUsers'] ?? false)) {
            $changed = 0;
            foreach ($this->safe('/ip/hotspot/user/profile/print') as $profile) {
                if ((string) ($profile['shared-users'] ?? '1') === '1') {
                    continue;
                }
                try {
                    $this->router->command('/ip/hotspot/user/profile/set', [
                        '.id' => (string) $profile['.id'],
                        'shared-users' => '1',
                    ]);
                    $changed++;
                } catch (\Throwable $error) {
                    $actions[] = ['kind' => 'warn', 'text' => 'Profile "' . ($profile['name'] ?? '?') . '" আপডেট হয়নি: ' . $error->getMessage()];
                }
            }
            $actions[] = ['kind' => 'extra', 'text' => $changed === 0
                ? 'সব profile-এ আগেই shared-users=1 ছিল।'
                : "{$changed}টি profile-এ shared-users=1 করা হয়েছে।"];
        }

        // 7) Final verification from live state.
        $snapshot = $this->discover();
        $state = $snapshot['guard']['state'] ?? 'unknown';
        if ($state !== 'active') {
            $actions[] = ['kind' => 'warn', 'text' => 'Rule যোগ হয়েছে কিন্তু চূড়ান্ত অবস্থা "' . $state . '" — Refresh দিয়ে দেখুন।'];
        }

        return [
            'applied' => true,
            'message' => $state === 'active' ? 'Tether Guard চালু হয়েছে — এখন এক ইউজার এক ডিভাইস।' : 'Rule প্রয়োগ হয়েছে, তবে অবস্থা যাচাই করুন।',
            'actions' => $actions,
            'syntax' => $syntaxUsed,
            'data' => $snapshot,
        ];
    }

    /** Remove every rule this app owns on the given interface (all when empty). */
    public function remove(string $interface = ''): array
    {
        $interface = trim($interface);
        $removed = [];
        foreach ($this->managedRules($interface) as $rule) {
            $this->router->command('/ip/firewall/mangle/remove', ['.id' => (string) $rule['.id']]);
            $removed[] = (string) ($rule['comment'] ?? $rule['.id']);
        }

        $snapshot = $this->discover();
        $where = $interface !== '' ? "\"{$interface}\" interface থেকে " : '';

        return [
            'removed' => count($removed),
            'message' => $removed === []
                ? 'মুছার মতো কোনো HS-TTL rule পাওয়া যায়নি।'
                : "{$where}" . count($removed) . 'টি rule সরানো হয়েছে — এখন টিথারিং আবার কাজ করবে।',
            'rules' => $removed,
            'data' => $snapshot,
        ];
    }

    /** Live counters + status.  Read-only. */
    public function verify(): array
    {
        return [
            'checkedAt' => date(DATE_ATOM),
            'data' => $this->discover(),
        ];
    }

    /** Bind a hotspot user to one physical device (MAC). */
    public function bindMac(string $user, string $mac): array
    {
        $user = trim($user);
        if ($user === '') {
            throw new InvalidArgumentException('কোন user-এর সাথে MAC বাঁধবেন সেটি নির্বাচন করুন।');
        }

        $mac = strtoupper(str_replace('-', ':', trim($mac)));
        if (!preg_match('/^[0-9A-F]{2}(:[0-9A-F]{2}){5}$/', $mac)) {
            throw new InvalidArgumentException('MAC address সঠিক নয়। উদাহরণ: AA:BB:CC:DD:EE:FF');
        }

        $users = $this->safe('/ip/hotspot/user/print');
        $target = null;
        foreach ($users as $row) {
            if ((string) ($row['name'] ?? '') === $user) {
                $target = $row;
                break;
            }
        }
        if ($target === null) {
            throw new InvalidArgumentException("User \"{$user}\" পাওয়া যায়নি।");
        }

        foreach ($users as $row) {
            if ((string) ($row['name'] ?? '') !== $user
                && strtoupper((string) ($row['mac-address'] ?? '')) === $mac) {
                throw new InvalidArgumentException("এই MAC আগেই user \"" . ($row['name'] ?? '?') . "\"-এ বাঁধা আছে।");
            }
        }

        $this->router->command('/ip/hotspot/user/set', [
            '.id' => (string) $target['.id'],
            'mac-address' => $mac,
        ]);

        return [
            'message' => "User \"{$user}\" এখন শুধু {$mac} ডিভাইস থেকে লগইন করতে পারবে।",
            'data' => $this->discover(),
        ];
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** @param array<int, array<string, string>> $mangle */
    private function status(array $mangle, string $interface, int $major): array
    {
        $rules = [];
        $dhcpIndex = null;
        $ttl64Index = null;
        $ttl128Index = null;
        $dropIndex = null;
        $foreignDrop = '';

        foreach ($mangle as $index => $row) {
            $inInterface = (string) ($row['in-interface'] ?? '');
            $chain = (string) ($row['chain'] ?? '');
            $action = (string) ($row['action'] ?? '');
            $comment = (string) ($row['comment'] ?? '');
            $managed = str_starts_with($comment, self::PREFIX);

            if ($chain === 'prerouting' && $inInterface === $interface) {
                $rules[] = [
                    'id' => (string) ($row['.id'] ?? ''),
                    'action' => $action,
                    'ttl' => (string) ($row['ttl'] ?? ''),
                    'comment' => $comment,
                    'protocol' => (string) ($row['protocol'] ?? ''),
                    'dstPort' => (string) ($row['dst-port'] ?? ''),
                    'packets' => (int) ($row['packets'] ?? 0),
                    'bytes' => (int) ($row['bytes'] ?? 0),
                    'disabled' => ($row['disabled'] ?? 'false') === 'true',
                    'managed' => $managed,
                ];

                if ($action === 'accept' && $this->isDhcpAccept($row) && $dhcpIndex === null) {
                    $dhcpIndex = $index;
                }
                if ($action === 'accept') {
                    $ttl = $this->ttlValue((string) ($row['ttl'] ?? ''));
                    if ($ttl === 64 && $ttl64Index === null) {
                        $ttl64Index = $index;
                    }
                    if ($ttl === 128 && $ttl128Index === null) {
                        $ttl128Index = $index;
                    }
                }
                if ($action === 'drop') {
                    if ($dropIndex === null) {
                        $dropIndex = $index;
                    }
                    if (!$managed && $foreignDrop === '') {
                        $foreignDrop = $comment !== '' ? $comment : (string) ($row['.id'] ?? '');
                    }
                }
            }
        }

        $haveDhcp = $dhcpIndex !== null;
        $have64 = $ttl64Index !== null;
        $have128 = $ttl128Index !== null;
        $haveDrop = $dropIndex !== null;

        $orderOk = true;
        if ($haveDrop) {
            $orderOk = $haveDhcp && $have64 && $have128
                && $dhcpIndex < $ttl64Index
                && $ttl64Index < $ttl128Index
                && $ttl128Index < $dropIndex;
        }

        if (!$haveDrop && !$have64 && !$have128) {
            $state = 'off';
        } elseif ($haveDrop && $have64 && $have128 && $orderOk) {
            $state = 'active';
        } elseif ($haveDrop && (!$have64 || !$have128)) {
            $state = 'broken';
        } else {
            $state = 'partial';
        }

        return [
            'state' => $state,
            'interface' => $interface,
            'major' => $major,
            'dhcp' => $haveDhcp,
            'ttl64' => $have64,
            'ttl128' => $have128,
            'drop' => $haveDrop,
            'orderOk' => $orderOk,
            'foreignDrop' => $foreignDrop,
            'rules' => $rules,
        ];
    }

    /** @param array<string, string> $row */
    private function isDhcpAccept(array $row): bool
    {
        if ((string) ($row['protocol'] ?? '') !== 'udp') {
            return false;
        }
        $ports = (string) ($row['dst-port'] ?? '');
        if ($ports === '') {
            return false;
        }
        $has67 = preg_match('/(^|[,:\-\s])67($|[,:\-\s])/', $ports) === 1;
        $has68 = preg_match('/(^|[,:\-\s])68($|[,:\-\s])/', $ports) === 1;
        return $has67 && $has68;
    }

    private function ttlValue(string $ttl): ?int
    {
        $ttl = trim($ttl);
        if ($ttl === '') {
            return null;
        }
        $ttl = (string) preg_replace('/^[a-z\-]+:/i', '', $ttl);
        return ctype_digit($ttl) ? (int) $ttl : null;
    }

    /** @return array<int, array<string, string>> */
    private function managedRules(string $interface = ''): array
    {
        $rows = [];
        foreach ($this->safe('/ip/firewall/mangle/print') as $row) {
            if (!str_starts_with((string) ($row['comment'] ?? ''), self::PREFIX)) {
                continue;
            }
            if ($interface !== '' && (string) ($row['in-interface'] ?? '') !== $interface) {
                continue;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private function removeManaged(string $interface = ''): void
    {
        foreach ($this->managedRules($interface) as $row) {
            try {
                $this->router->command('/ip/firewall/mangle/remove', ['.id' => (string) $row['.id']]);
            } catch (\Throwable) {
                // Nothing else to do — report through the thrown exception.
            }
        }
    }

    /** @param array<string, string>|null $row */
    private function findDhcpRule(string $interface): ?array
    {
        foreach ($this->safe('/ip/firewall/mangle/print') as $row) {
            if ((string) ($row['chain'] ?? '') !== 'prerouting') {
                continue;
            }
            if ((string) ($row['in-interface'] ?? '') !== $interface) {
                continue;
            }
            if ((string) ($row['action'] ?? '') !== 'accept') {
                continue;
            }
            if ($this->isDhcpAccept($row)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Add one TTL accept rule, trying the RouterOS 7 syntax first and the
     * RouterOS 6 syntax second.
     *
     * @param array<int, array{kind:string,text:string}> $actions
     */
    private function addTtlRule(string $interface, int $ttl, array &$actions, string &$syntaxUsed): bool
    {
        $comment = $ttl === 64 ? self::TTL64_COMMENT : self::TTL128_COMMENT;
        $candidates = $ttl === 64 ? ['equal:64', '64'] : ['equal:128', '128'];
        $lastError = '';

        foreach ($candidates as $candidate) {
            try {
                $this->router->command('/ip/firewall/mangle/add', [
                    'chain' => 'prerouting',
                    'in-interface' => $interface,
                    'ttl' => $candidate,
                    'action' => 'accept',
                    'comment' => $comment,
                ]);
                $syntaxUsed = 'ttl=' . $candidate;
                return true;
            } catch (\Throwable $error) {
                $lastError = $error->getMessage();
            }
        }

        $actions[] = ['kind' => 'warn', 'text' => $ttl . '-এর accept rule যোগ হয়নি: ' . $lastError];
        return false;
    }

    /** @param array<int, array<string, string>> $rules */
    private function hasComment(array $rules, string $comment): bool
    {
        foreach ($rules as $rule) {
            if ((string) ($rule['comment'] ?? '') === $comment) {
                return true;
            }
        }
        return false;
    }

    private function interfaceExists(string $name): bool
    {
        foreach ($this->safe('/interface/print') as $interface) {
            if ((string) ($interface['name'] ?? '') === $name) {
                return true;
            }
        }
        return false;
    }

    private function bridgeParent(string $name): string
    {
        foreach ($this->safe('/interface/bridge/port/print') as $port) {
            if ((string) ($port['interface'] ?? '') === $name) {
                return (string) ($port['bridge'] ?? '');
            }
        }
        return '';
    }

    private function majorVersion(string $version): int
    {
        if (preg_match('/^(\d+)\./', $version, $matches) === 1) {
            return (int) $matches[1];
        }
        return 7;
    }

    private function yes(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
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
}
