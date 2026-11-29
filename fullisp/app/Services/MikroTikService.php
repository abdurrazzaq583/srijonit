<?php

namespace App\Services;

use App\Models\Router;
use Illuminate\Support\Facades\Log;

class MikroTikService
{
    private $socket = null;

    private string $currentIp = '';

    public string $lastError = '';

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function connect(Router $router): bool
    {
        return $this->connectTo(
            $router->ip_address,
            (int) $router->api_port,
            $router->username,
            $router->password
        );
    }

    public function connectTo(
        string $ip,
        int $port = 8728,
        string $username = 'admin',
        string $password = ''
    ): bool {
        try {
            $this->lastError = '';
            $this->disconnect();

            $this->currentIp = $ip;
            $this->socket = @fsockopen(
                $ip,
                $port,
                $errno,
                $errstr,
                10
            );

            if (! $this->socket) {
                $this->lastError = "Cannot reach {$ip} on port {$port} — {$errstr} ({$errno})";
                Log::error("MikroTik connection failed: {$ip} - {$errstr} ({$errno})");

                return false;
            }

            stream_set_timeout($this->socket, 10);

            $loginResponse = $this->comm('/login', [
                '=name='.$username,
                '=password='.$password,
            ]);

            if ($loginResponse === false) {
                if (empty($this->lastError)) {
                    $this->lastError = "API login rejected for user '{$username}'. Check username/password and that the account is allowed API access.";
                }

                Log::error("MikroTik login failed for {$ip}");

                $this->disconnect();

                return false;
            }

            $nonce = $loginResponse['ret'] ?? null;

            if ($nonce) {
                $hash = $this->challengeResponse($password, $nonce);

                $loginResponse2 = $this->comm('/login', [
                    '=name='.$username,
                    '=response=0x'.$hash,
                ]);

                if ($loginResponse2 === false) {
                    if (empty($this->lastError)) {
                        $this->lastError = 'Challenge-response login failed.';
                    }

                    Log::error("MikroTik challenge-response login failed for {$ip}");

                    $this->disconnect();

                    return false;
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error("MikroTik connect exception: {$e->getMessage()}");
            $this->disconnect();

            return false;
        }
    }

    private function challengeResponse(string $password, string $nonce): string
    {
        $nonceBytes = @hex2bin($nonce);

        if ($nonceBytes === false) {
            return '';
        }

        $passwordHash = md5($password, true);
        $hash = md5("\x00".$passwordHash.$nonceBytes);

        return $hash;
    }

    public function disconnect(?string $ip = null): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
        $this->currentIp = '';
    }

    /**
     * Accept either pre-encoded words ('=name=admin') or an associative
     * attribute map (['name' => 'admin']). Booleans are normalised to the
     * RouterOS 'yes'/'no' convention, and null/empty values are dropped.
     */
    private function normaliseParams(array $params): array
    {
        $words = [];

        foreach ($params as $key => $value) {
            if (is_int($key)) {
                $words[] = (string) $value;

                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }

            $words[] = '='.$key.'='.$value;
        }

        return $words;
    }

    public function comm(string $command, array $params = []): array|false
    {
        if (! $this->socket || feof($this->socket)) {
            Log::error('MikroTik: No active connection');

            return false;
        }

        try {
            $sentence = '';
            $words = array_merge([$command], $this->normaliseParams($params));
            foreach ($words as $word) {
                $sentence .= $this->encodeWord($word);
            }
            $sentence .= "\x00";
            fwrite($this->socket, $sentence);

            return $this->readResponse();
        } catch (\Exception $e) {
            Log::error("MikroTik comm exception on '{$command}': {$e->getMessage()}");

            return false;
        }
    }

    public function sendCommand(string $command, array $attributes = []): array|false
    {
        return $this->comm($command, $attributes);
    }

    private function writeSentence(string $command, array $params = []): void
    {
        $sentence = '';
        $words = array_merge([$command], $params);

        foreach ($words as $word) {
            $sentence .= $this->encodeWord($word);
        }

        $sentence .= "\x00";

        fwrite($this->socket, $sentence);
    }

    private function encodeWord(string $word): string
    {
        $len = strlen($word);

        if ($len < 128) {
            return chr($len).$word;
        } elseif ($len < 16384) {
            return chr(($len >> 8) | 0x80).chr($len & 0xFF).$word;
        } elseif ($len < 2097152) {
            return chr(($len >> 16) | 0xC0).chr(($len >> 8) & 0xFF).chr($len & 0xFF).$word;
        }

        return chr(($len >> 24) | 0xE0).chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF).$word;
    }

    private function readResponse(): array|false
    {
        $response = [];

        while (true) {
            $words = $this->readSentenceWords();

            if ($words === false || $words === []) {
                return ! empty($response) ? $response : false;
            }

            $isReply = false;
            $isDone = false;

            foreach ($words as $word) {
                if (str_starts_with($word, '!trap') || str_starts_with($word, '!error')) {
                    $message = $word;
                    foreach ($words as $item) {
                        foreach (['=message=', '=detail='] as $prefix) {
                            if (str_starts_with($item, $prefix)) {
                                $message = substr($item, strlen($prefix));
                                break 2;
                            }
                        }
                    }
                    $this->lastError = $message;
                    Log::error("MikroTik error: {$message}");

                    return false;
                }

                if (str_starts_with($word, '!done')) {
                    $isDone = true;
                }

                if (str_starts_with($word, '!re')) {
                    $isReply = true;
                }
            }

            if ($isDone) {
                foreach ($words as $word) {
                    if (str_starts_with($word, '=')) {
                        $parts = explode('=', $word, 3);
                        if (count($parts) >= 3) {
                            $response[$parts[1]] = $parts[2];
                        }
                    }
                }

                return $response;
            }

            if ($isReply) {
                $row = [];
                foreach ($words as $word) {
                    if (str_starts_with($word, '=')) {
                        $parts = explode('=', $word, 3);
                        if (count($parts) >= 3) {
                            $row[$parts[1]] = $parts[2];
                        }
                    }
                }
                $response[] = $row;
            }
        }
    }

    private function readSentenceWords(): array|false
    {
        $words = [];

        while (true) {
            $word = $this->readWord();

            if ($word === false) {
                return false;
            }

            if ($word === '') {
                break;
            }

            $words[] = $word;
        }

        return $words;
    }

    private function readWord(): string|false
    {
        $byte = $this->readBytes(1);

        if ($byte === false) {
            return false;
        }

        $ord = ord($byte);

        if ($ord < 128) {
            $len = $ord;
        } elseif (($ord & 0xC0) === 0x80) {
            $extra = $this->readBytes(1);
            if ($extra === false) {
                return false;
            }
            $len = (($ord & 0x3F) << 8) | ord($extra);
        } elseif (($ord & 0xE0) === 0xC0) {
            $extra = $this->readBytes(2);
            if ($extra === false) {
                return false;
            }
            $len = (($ord & 0x1F) << 16) | (ord($extra[0]) << 8) | ord($extra[1]);
        } elseif (($ord & 0xF0) === 0xE0) {
            $extra = $this->readBytes(3);
            if ($extra === false) {
                return false;
            }
            $len = (($ord & 0x0F) << 24) | (ord($extra[0]) << 16) | (ord($extra[1]) << 8) | ord($extra[2]);
        } else {
            return false;
        }

        if ($len === 0) {
            return '';
        }

        $data = $this->readBytes($len);

        return $data !== false ? $data : false;
    }

    private function readBytes(int $count): string|false
    {
        $data = '';
        $deadline = time() + 15;
        while (strlen($data) < $count) {
            if (time() > $deadline) {
                break;
            }
            $chunk = @fread($this->socket, $count - strlen($data));
            if ($chunk === false || $chunk === '') {
                usleep(10000);

                continue;
            }
            $data .= $chunk;
        }

        return strlen($data) >= $count ? $data : false;
    }

    public function addHotspotUser(
        string $username,
        string $password,
        string $profile = 'default',
        string $server = ''
    ): array|false {
        $params = [
            '=name='.$username,
            '=password='.$password,
            '=profile='.$profile,
        ];

        if ($server !== '') {
            $params[] = '=server='.$server;
        }

        return $this->sendCommand('/ip/hotspot/user/add', $params);
    }

    public function ensureHttpPapEnabled(string $profileName): bool
    {
        $profiles = $this->sendCommand('/ip/hotspot/profile/print', [
            '?name='.$profileName,
        ]);

        if (! is_array($profiles) || empty($profiles)) {
            return false;
        }

        $profile = $profiles[0];
        $loginBy = array_values(array_filter(explode(',', $profile['login-by'] ?? '')));
        if (in_array('http-pap', $loginBy, true)) {
            return true;
        }

        $loginBy[] = 'http-pap';
        $result = $this->sendCommand('/ip/hotspot/profile/set', [
            '=.id='.$profile['.id'],
            '=login-by='.implode(',', array_unique($loginBy)),
        ]);

        return $result !== false;
    }

    public function removeHotspotUser(string $username): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $id = $users[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/user/remove', [
            '=.id='.$id,
        ]);
    }

    /**
     * Remove a hotspot profile (package) from the router by name.
     */
    public function removeHotspotProfile(string $profile): array|false
    {
        $profiles = $this->sendCommand('/ip/hotspot/profile/print', [
            '?name='.$profile,
        ]);

        if (! is_array($profiles) || empty($profiles)) {
            return false;
        }

        $id = $profiles[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/profile/remove', [
            '=.id='.$id,
        ]);
    }

    /**
     * Remove a hotspot server from the router by name.
     */
    public function removeHotspotServer(string $server): array|false
    {
        $servers = $this->sendCommand('/ip/hotspot/print', [
            '?name='.$server,
        ]);

        if (! is_array($servers) || empty($servers)) {
            return false;
        }

        $id = $servers[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/remove', [
            '=.id='.$id,
        ]);
    }

    public function enableHotspotUser(string $username): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $id = $users[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/user/set', [
            '=.id='.$id,
            '=disabled=no',
        ]);
    }

    public function disableHotspotUser(string $username): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $id = $users[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/user/set', [
            '=.id='.$id,
            '=disabled=yes',
        ]);
    }

    public function kickUser(string $username): array|false
    {
        $active = $this->sendCommand('/ip/hotspot/active/print', [
            '?user='.$username,
        ]);

        if (! is_array($active) || empty($active)) {
            return false;
        }

        $id = $active[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/active/remove', [
            '=.id='.$id,
        ]);
    }

    public function kickAllUsers(): array|false
    {
        $collections = [
            'cookies' => [
                'items' => $this->sendCommand('/ip/hotspot/cookie/print'),
                'remove' => '/ip/hotspot/cookie/remove',
            ],
            'active' => [
                'items' => $this->sendCommand('/ip/hotspot/active/print'),
                'remove' => '/ip/hotspot/active/remove',
            ],
            'hosts' => [
                'items' => $this->sendCommand('/ip/hotspot/host/print'),
                'remove' => '/ip/hotspot/host/remove',
            ],
        ];

        if (collect($collections)->every(fn (array $collection) => $collection['items'] === false)) {
            return false;
        }

        $removed = ['active' => 0, 'cookies' => 0, 'hosts' => 0];

        foreach ($collections as $type => $collection) {
            foreach (is_array($collection['items']) ? $collection['items'] : [] as $item) {
                $id = $item['.id'] ?? null;
                if ($id && $this->sendCommand($collection['remove'], ['=.id='.$id]) !== false) {
                    $removed[$type]++;
                }
            }
        }

        return $removed;
    }

    public function getHotspotActive(): array|false
    {
        return $this->sendCommand('/ip/hotspot/active/print');
    }

    public function getHotspotUsers(): array|false
    {
        return $this->sendCommand('/ip/hotspot/user/print');
    }

    public function getSystemIdentity(): array|false
    {
        return $this->sendCommand('/system/identity/print');
    }

    public function getSystemResource(): array|false
    {
        return $this->sendCommand('/system/resource/print');
    }

    public function getCapsmanRemoteCaps(): array|false
    {
        return $this->sendCommand('/caps-man/remote-cap/print');
    }

    public function getCapsmanRegistrations(): array|false
    {
        return $this->sendCommand('/caps-man/registration-table/print');
    }

    public function getWirelessRegistrationTable(): array|false
    {
        return $this->sendCommand('/interface/wireless/registration-table/print');
    }

    public function getWirelessAp(): array|false
    {
        return $this->sendCommand('/interface/wireless/print');
    }

    public function getNeighbors(): array|false
    {
        return $this->sendCommand('/ip/neighbor/print');
    }

    public function getHotspotProfiles(): array|false
    {
        return $this->sendCommand('/ip/hotspot/user/profile/print');
    }

    public function getHotspotServers(): array|false
    {
        return $this->sendCommand('/ip/hotspot/print');
    }

    public function getHotspotUsersByProfile(string $profile): array|false
    {
        return $this->sendCommand('/ip/hotspot/user/print', [
            '?profile='.$profile,
        ]);
    }

    public function getHotspotUsersByServerAndProfile(string $server, string $profile): array|false
    {
        $users = $profile === '__all__'
            ? $this->getHotspotUsers()
            : $this->getHotspotUsersByProfile($profile);

        if (! is_array($users)) {
            return false;
        }

        return array_values(array_filter($users, static function (array $user) use ($server, $profile) {
            $userServer = $user['server'] ?? 'all';

            return ($userServer === 'all' || $userServer === $server)
                && ($profile === '__all__' || ($user['profile'] ?? '') === $profile);
        }));
    }

    public function getHotspotUserByUsername(string $username): array|false
    {
        return $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);
    }

    public function getHotspotHosts(): array|false
    {
        return $this->sendCommand('/ip/hotspot/host/print');
    }

    public function getHotspotHostByIp(string $ip): array|false
    {
        return $this->sendCommand('/ip/hotspot/host/print', [
            '?by-address='.$ip,
        ]);
    }

    public function getHotspotHostByMac(string $mac): array|false
    {
        return $this->sendCommand('/ip/hotspot/host/print', [
            '?mac-address='.$mac,
        ]);
    }

    public function removeHotspotHostByMac(string $mac): bool
    {
        $hosts = $this->getHotspotHostByMac($mac);

        if (! is_array($hosts) || empty($hosts)) {
            return false;
        }

        $ok = true;

        foreach ($hosts as $host) {
            $id = $host['.id'] ?? null;
            if ($id) {
                $ok = $this->sendCommand('/ip/hotspot/host/remove', ['=.id='.$id]) !== false && $ok;
            }
        }

        return $ok;
    }

    public function removeHotspotActiveByMac(string $mac): bool
    {
        $active = $this->sendCommand('/ip/hotspot/active/print', [
            '?mac-address='.$mac,
        ]);

        if (! is_array($active) || empty($active)) {
            return false;
        }

        $ok = true;

        foreach ($active as $session) {
            $id = $session['.id'] ?? null;
            if ($id) {
                $ok = $this->sendCommand('/ip/hotspot/active/remove', ['=.id='.$id]) !== false && $ok;
            }
        }

        return $ok;
    }

    public function removeHotspotCookieByMac(string $mac): bool
    {
        $cookies = $this->sendCommand('/ip/hotspot/cookie/print', [
            '?mac-address='.$mac,
        ]);

        if (! is_array($cookies) || empty($cookies)) {
            return false;
        }

        $ok = true;

        foreach ($cookies as $cookie) {
            $id = $cookie['.id'] ?? null;
            if ($id) {
                $ok = $this->sendCommand('/ip/hotspot/cookie/remove', ['=.id='.$id]) !== false && $ok;
            }
        }

        return $ok;
    }

    public function setHotspotUserAddress(string $username, string $mac): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', [
            '?name='.$username,
        ]);

        if (! is_array($users) || empty($users)) {
            return false;
        }

        $id = $users[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ip/hotspot/user/set', [
            '=.id='.$id,
            '=mac-address='.$mac,
        ]);
    }

    public function clearHotspotUserState(string $username, ?string $knownMac = null, ?string $phone = null): array|false
    {
        $users = $this->sendCommand('/ip/hotspot/user/print', ['?name='.$username]);
        $active = $this->sendCommand('/ip/hotspot/active/print', ['?user='.$username]);
        $cookies = $this->sendCommand('/ip/hotspot/cookie/print', ['?user='.$username]);

        if ($users === false && $active === false && $cookies === false) {
            return false;
        }

        $macs = collect([$knownMac])
            ->merge(collect(is_array($users) ? $users : [])->pluck('mac-address'))
            ->merge(collect(is_array($active) ? $active : [])->pluck('mac-address'))
            ->merge(collect(is_array($cookies) ? $cookies : [])->pluck('mac-address'))
            ->filter()
            ->map(fn (string $mac) => strtolower($mac))
            ->unique()
            ->values();

        $addresses = collect(is_array($users) ? $users : [])->pluck('address')
            ->merge(collect(is_array($active) ? $active : [])->pluck('address'))
            ->filter(fn (?string $address) => $address && $address !== '0.0.0.0')
            ->unique()
            ->values();

        $removed = ['active' => 0, 'cookies' => 0, 'hosts' => 0, 'ip_bindings' => 0];

        foreach (is_array($cookies) ? $cookies : [] as $cookie) {
            if (! empty($cookie['.id']) && $this->sendCommand('/ip/hotspot/cookie/remove', ['=.id='.$cookie['.id']]) !== false) {
                $removed['cookies']++;
            }
        }

        foreach (is_array($active) ? $active : [] as $session) {
            if (! empty($session['.id']) && $this->sendCommand('/ip/hotspot/active/remove', ['=.id='.$session['.id']]) !== false) {
                $removed['active']++;
            }
        }

        $hosts = $this->sendCommand('/ip/hotspot/host/print');
        foreach (is_array($hosts) ? $hosts : [] as $host) {
            $matchesMac = $macs->contains(strtolower($host['mac-address'] ?? ''));
            $matchesIp = $addresses->contains($host['address'] ?? null) || $addresses->contains($host['to-address'] ?? null);
            if (($matchesMac || $matchesIp) && ! empty($host['.id']) && $this->sendCommand('/ip/hotspot/host/remove', ['=.id='.$host['.id']]) !== false) {
                $removed['hosts']++;
            }
        }

        $bindings = $this->sendCommand('/ip/hotspot/ip-binding/print');
        foreach (is_array($bindings) ? $bindings : [] as $binding) {
            $comment = strtolower($binding['comment'] ?? '');
            $matchesComment = str_contains($comment, strtolower($username))
                || ($phone && str_contains($comment, strtolower($phone)));
            $matchesMac = $macs->contains(strtolower($binding['mac-address'] ?? ''));
            $matchesIp = $addresses->contains($binding['address'] ?? null) || $addresses->contains($binding['to-address'] ?? null);
            if (($matchesComment || $matchesMac || $matchesIp) && ! empty($binding['.id']) && $this->sendCommand('/ip/hotspot/ip-binding/remove', ['=.id='.$binding['.id']]) !== false) {
                $removed['ip_bindings']++;
            }
        }

        foreach (is_array($users) ? $users : [] as $user) {
            if (! empty($user['.id'])) {
                $this->sendCommand('/ip/hotspot/user/set', [
                    '=.id='.$user['.id'],
                    '=mac-address=',
                    '=address=',
                ]);
            }
        }

        return $removed;
    }

    public function isConnected(): bool
    {
        return is_resource($this->socket) && ! feof($this->socket);
    }

    public function getActiveSocketIp(): string
    {
        return $this->currentIp;
    }

    // ============================================================
    // PPPoE (PPPoE server) support
    // ============================================================

    public function getPppActive(): array|false
    {
        return $this->sendCommand('/ppp/active/print');
    }

    public function getPppActiveForUser(string $username): array|false
    {
        return $this->sendCommand('/ppp/active/print', [
            '?name='.$username,
        ]);
    }

    public function kickPppActive(string $username): int
    {
        $active = $this->sendCommand('/ppp/active/print', [
            '?name='.$username,
        ]);

        if (! is_array($active)) {
            return 0;
        }

        $kicked = 0;
        foreach ($active as $session) {
            $id = $session['.id'] ?? null;
            if ($id && $this->sendCommand('/ppp/active/remove', ['=.id='.$id]) !== false) {
                $kicked++;
            }
        }

        return $kicked;
    }

    public function getPppSecrets(): array|false
    {
        return $this->sendCommand('/ppp/secret/print');
    }

    public function getPppSecret(string $username): array|false
    {
        return $this->sendCommand('/ppp/secret/print', [
            '?name='.$username,
        ]);
    }

    public function addPppSecret(string $username, string $password, string $profile = 'default', string $service = 'pppoe', ?string $remoteAddress = null): array|false
    {
        $params = [
            '=name='.$username,
            '=password='.$password,
            '=profile='.$profile,
            '=service='.$service,
        ];

        if ($remoteAddress) {
            $params[] = '=remote-address='.$remoteAddress;
        }

        return $this->sendCommand('/ppp/secret/add', $params);
    }

    public function updatePppSecret(string $username, string $password, string $profile = 'default', string $service = 'pppoe', ?string $remoteAddress = null): array|false
    {
        $secrets = $this->getPppSecret($username);

        if (! is_array($secrets) || empty($secrets)) {
            return $this->addPppSecret($username, $password, $profile, $service, $remoteAddress);
        }

        $id = $secrets[0]['.id'] ?? null;
        if (! $id) {
            return $this->addPppSecret($username, $password, $profile, $service, $remoteAddress);
        }

        $params = [
            '=.id='.$id,
            '=name='.$username,
            '=password='.$password,
            '=profile='.$profile,
            '=service='.$service,
            '=disabled=no',
        ];

        if ($remoteAddress) {
            $params[] = '=remote-address='.$remoteAddress;
        }

        return $this->sendCommand('/ppp/secret/set', $params);
    }

    public function removePppSecret(string $username): bool
    {
        $secrets = $this->getPppSecret($username);

        if (! is_array($secrets)) {
            return false;
        }

        $removed = false;
        foreach ($secrets as $secret) {
            if (! empty($secret['.id'])) {
                $this->sendCommand('/ppp/secret/remove', ['=.id='.$secret['.id']]);
                $removed = true;
            }
        }

        return $removed;
    }

    public function setPppSecretDisabled(string $username, bool $disabled = true): bool
    {
        $secrets = $this->getPppSecret($username);

        if (! is_array($secrets) || empty($secrets)) {
            return false;
        }

        $id = $secrets[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/ppp/secret/set', [
            '=.id='.$id,
            '=disabled='.($disabled ? 'yes' : 'no'),
        ]) !== false;
    }

    public function getPppProfiles(): array|false
    {
        return $this->sendCommand('/ppp/profile/print');
    }

    public function getPppoeServers(): array|false
    {
        return $this->sendCommand('/interface/pppoe-server/print');
    }

    public function getInterfaceTraffic(string $interface): array|false
    {
        return $this->sendCommand('/interface/monitor-traffic', [
            '=interface='.$interface,
            '=once=yes',
        ]);
    }

    public function getSimpleQueues(): array|false
    {
        return $this->sendCommand('/queue/simple/print');
    }

    public function getQueueForUser(string $username): array|false
    {
        return $this->sendCommand('/queue/simple/print', [
            '?name='.$username,
        ]);
    }

    public function setSimpleQueueLimit(string $username, string $maxLimit): array|false
    {
        $queues = $this->getQueueForUser($username);

        if (! is_array($queues) || empty($queues)) {
            return false;
        }

        $id = $queues[0]['.id'] ?? null;
        if (! $id) {
            return false;
        }

        return $this->sendCommand('/queue/simple/set', [
            '=.id='.$id,
            '=max-limit='.$maxLimit,
        ]);
    }
}
