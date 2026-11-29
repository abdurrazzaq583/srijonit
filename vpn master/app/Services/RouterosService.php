<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class RouterosService
{
    private $socket = null;

    private const API_TO = '8728';
    private const WINBOX_TO = '8291';
    private const WEB_TO = '80';

    private const KINDS = [
        'api' => self::API_TO,
        'winbox' => self::WINBOX_TO,
        'web' => self::WEB_TO,
    ];

    public function connect(string $host, int $port, string $user, string $password): bool
    {
        try {
            $this->disconnect();
            $this->socket = @fsockopen($host, $port, $errno, $errstr, 10);
            if (! $this->socket) {
                return false;
            }
            stream_set_timeout($this->socket, 15);

            $resp = $this->comm('/login', ['=name='.$user, '=password='.$password]);
            if ($resp === false) {
                $this->disconnect();

                return false;
            }

            $nonce = $resp['ret'] ?? null;
            if ($nonce) {
                $hash = $this->challenge($password, $nonce);
                $resp2 = $this->comm('/login', ['=name='.$user, '=response=0x'.$hash]);
                if ($resp2 === false) {
                    $this->disconnect();

                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('RouterOS connect exception: '.$e->getMessage());
            $this->disconnect();

            return false;
        }
    }

    private function challenge(string $password, string $nonce): string
    {
        $nonceBytes = @hex2bin($nonce);
        if ($nonceBytes === false) {
            return '';
        }

        return md5("\x00".md5($password, true).$nonceBytes);
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    public function isConnected(): bool
    {
        return is_resource($this->socket) && ! feof($this->socket);
    }

    public function comm(string $command, array $params = []): array|false
    {
        if (! $this->isConnected()) {
            return false;
        }
        try {
            $sentence = '';
            foreach (array_merge([$command], $params) as $word) {
                $sentence .= $this->encodeWord($word);
            }
            $sentence .= "\x00";
            fwrite($this->socket, $sentence);

            return $this->readResponse();
        } catch (\Throwable $e) {
            Log::error("RouterOS comm exception on '{$command}': {$e->getMessage()}");

            return false;
        }
    }

    // ---------- high level ----------
    public function print(string $path): array
    {
        $res = $this->comm($path.'/print');

        return is_array($res) ? $res : [];
    }

    public function add(string $path, array $params): array|false
    {
        return $this->comm($path.'/add', $params);
    }

    public function set(string $path, string $id, array $params): array|false
    {
        return $this->comm($path.'/set', array_merge(['=.id='.$id], $params));
    }

    public function remove(string $path, string $id): array|false
    {
        return $this->comm($path.'/remove', ['=.id='.$id]);
    }

    // ---------- build account snapshot (like the desktop tool) ----------
    public function collectAccounts(): array
    {
        $secrets = $this->print('/ppp/secret');
        $active = $this->activeSessions();
        $byName = [];
        foreach ($active as $a) {
            $byName[$a['name']] = $a;
        }

        $dstnat = [];
        foreach ($this->print('/ip/firewall/nat') as $r) {
            if (($r['chain'] ?? '') === 'dstnat' && (($r['action'] ?? '') === 'dst-nat')) {
                $to = (string) ($r['to-ports'] ?? '');
                if (isset(self::KINDS[array_search($to, self::KINDS)])) {
                    $key = array_search($to, self::KINDS);
                    $dstnat[$r['to-addresses'] ?? ''][$key] = [
                        'dst_port' => $r['dst-port'] ?? '',
                        'to_ports' => $to,
                        'id' => $r['.id'] ?? null,
                    ];
                }
            }
        }

        $accounts = [];
        foreach ($secrets as $s) {
            $name = $s['name'] ?? '';
            $ip = $s['remote-address'] ?? '';
            $rules = $dstnat[$ip] ?? [];
            $isActive = isset($byName[$name]);
            $disabled = (($s['disabled'] ?? 'false') === 'true');
            $comment = $s['comment'] ?? '';
            $hasAssign = str_starts_with($comment, 'A=');
            $assignParts = $hasAssign ? array_pad(explode('|', substr($comment, 2), 3), 3, '') : null;
            $accounts[] = [
                'name' => $name,
                'password' => $s['password'] ?? '',
                'fixed_ip' => $ip,
                'api_port' => $rules['api']['dst_port'] ?? '',
                'winbox_port' => $rules['winbox']['dst_port'] ?? '',
                'web_port' => $rules['web']['dst_port'] ?? '',
                'api_to' => $rules['api']['to_ports'] ?? self::API_TO,
                'winbox_to' => $rules['winbox']['to_ports'] ?? self::WINBOX_TO,
                'web_to' => $rules['web']['to_ports'] ?? self::WEB_TO,
                'disabled' => $disabled,
                'status' => $isActive ? 'LIVE' : ($disabled ? 'DISABLED' : 'OFFLINE'),
                'live_ip' => $byName[$name]['address'] ?? '',
                'uptime' => $byName[$name]['uptime'] ?? '',
                'caller' => $byName[$name]['caller-id'] ?? '',
                'has_assign' => $hasAssign,
                'company_name' => $hasAssign ? trim($assignParts[0] ?? '') : '',
                'proprietor_name' => $hasAssign ? trim($assignParts[1] ?? '') : '',
                'phone' => $hasAssign ? trim($assignParts[2] ?? '') : '',
            ];
        }

        usort($accounts, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return $accounts;
    }

    public function activeSessions(): array
    {
        $raw = $this->print('/ppp/active');
        $out = [];
        foreach ($raw as $r) {
            $out[] = [
                'name' => $r['name'] ?? '',
                'address' => $r['address'] ?? '',
                'uptime' => $r['uptime'] ?? '',
                'caller-id' => $r['caller-id'] ?? '',
                'service' => $r['service'] ?? '',
                'encoding' => $r['encoding'] ?? '',
            ];
        }

        return $out;
    }

    public function ensureMasq(string $toPort): void
    {
        foreach ($this->print('/ip/firewall/nat') as $r) {
            if (($r['chain'] ?? '') === 'srcnat'
                && ($r['action'] ?? '') === 'masquerade'
                && ($r['dst-address'] ?? '') === '10.10.10.0/24'
                && (string) ($r['dst-port'] ?? '') === $toPort) {
                return;
            }
        }
        $this->add('/ip/firewall/nat', [
            '=chain=srcnat',
            '=protocol=tcp',
            '=dst-address=10.10.10.0/24',
            '=dst-port='.$toPort,
            '=action=masquerade',
            '=comment=sstp-reply-via-server',
        ]);
    }

    public function addAccount(array $data): bool
    {
        $name = trim($data['name'] ?? '');
        if ($name === '') {
            return false;
        }
        $ip = trim($data['fixed_ip'] ?? '') ?: $this->pickFreeIp();

        $params = ['=name='.$name, '=password='.($data['password'] ?: $name), '=service=sstp', '=profile=vpn-profile'];
        if ($ip !== '') {
            $params[] = '=remote-address='.$ip;
        }
        $params[] = '=comment='.($this->assignComment($data) ?: $name);
        if ($this->add('/ppp/secret', $params) === false) {
            return false;
        }

        foreach (self::KINDS as $kind => $defaultTo) {
            $dst = trim($data[$kind.'_port'] ?? '');
            $to = trim($data[$kind.'_to'] ?? '') ?: $defaultTo;
            if ($dst !== '') {
                if ($this->add('/ip/firewall/nat', [
                    '=chain=dstnat', '=protocol=tcp', '=dst-port='.$dst,
                    '=action=dst-nat', '=to-addresses='.$ip, '=to-ports='.$to,
                    '=comment='.$name.'-'.$kind,
                ]) === false) {
                    return false;
                }
                $this->ensureMasq($to);
            }
        }

        return true;
    }

    public function updateAccount(array $data): bool
    {
        $secrets = $this->print('/ppp/secret');
        $sec = null;
        foreach ($secrets as $s) {
            if (($s['name'] ?? '') === $data['orig_name']) {
                $sec = $s;
                break;
            }
        }
        if (! $sec) {
            return false;
        }

        $oldIp = $sec['remote-address'] ?? '';
        $newIp = trim($data['fixed_ip'] ?? '') ?: $oldIp;

        $upd = [];
        if (trim($data['password'] ?? '') !== '') {
            $upd['=password='] = $data['password'];
        }
        if ($newIp !== '') {
            $upd['=remote-address='] = $newIp;
        }
        if (array_key_exists('company_name', $data) || array_key_exists('proprietor_name', $data) || array_key_exists('phone', $data)) {
            $upd['=comment='] = $this->assignComment($data) ?: (string) $data['orig_name'];
        }
        if ($upd) {
            $final = [];
            foreach ($upd as $k => $v) {
                $final[] = $k.$v;
            }
            $this->set('/ppp/secret', $sec['.id'], $final);
        }

        foreach (self::KINDS as $kind => $defaultTo) {
            $dst = trim($data[$kind.'_port'] ?? '');
            $to = trim($data[$kind.'_to'] ?? '') ?: $defaultTo;
            $rule = null;
            foreach ($this->print('/ip/firewall/nat') as $r) {
                if (($r['chain'] ?? '') === 'dstnat'
                    && ($r['to-addresses'] ?? '') === $oldIp
                    && (string) ($r['to-ports'] ?? '') === $defaultTo) {
                    $rule = $r;
                    break;
                }
            }
            if ($rule) {
                if ($dst === '') {
                    $this->remove('/ip/firewall/nat', $rule['.id'] ?? '');
                    continue;
                }
                $this->set('/ip/firewall/nat', $rule['.id'] ?? '', [
                    '=dst-port='.$dst, '=to-addresses='.$newIp, '=to-ports='.$to,
                ]);
                $this->ensureMasq($to);
            } elseif ($dst !== '') {
                $this->add('/ip/firewall/nat', [
                    '=chain=dstnat', '=protocol=tcp', '=dst-port='.$dst,
                    '=action=dst-nat', '=to-addresses='.$newIp, '=to-ports='.$to,
                    '=comment='.$data['orig_name'].'-'.$kind,
                ]);
                $this->ensureMasq($to);
            }
        }

        return true;
    }

    public function updateField(array $account, string $field, ?string $value): bool
    {
        $secrets = $this->print('/ppp/secret');
        $sec = null;
        foreach ($secrets as $s) {
            if (($s['name'] ?? '') === $account['name']) {
                $sec = $s;
                break;
            }
        }
        if (! $sec) {
            return false;
        }

        $oldIp = $sec['remote-address'] ?? '';
        $value = trim((string) $value);

        switch ($field) {
            case 'password':
                if ($value === '') {
                    return true;
                }
                $this->set('/ppp/secret', $sec['.id'], ['=password='.$value]);

                return true;

            case 'fixed_ip':
                if ($value === '' || $value === $oldIp) {
                    return true;
                }
                $this->set('/ppp/secret', $sec['.id'], ['=remote-address='.$value]);
                foreach ($this->print('/ip/firewall/nat') as $r) {
                    if (($r['chain'] ?? '') === 'dstnat' && ($r['to-addresses'] ?? '') === $oldIp) {
                        $this->set('/ip/firewall/nat', $r['.id'], ['=to-addresses='.$value]);
                    }
                }

                return true;

            case 'api_port':
            case 'winbox_port':
            case 'web_port':
                $kind = (string) str_replace('_port', '', $field);
                $defaultTo = self::KINDS[$kind] ?? '0';
                $rule = $this->findRuleByDst($oldIp, $account[$kind.'_port'] ?? null);
                if ($value === '') {
                    if ($rule) {
                        $this->remove('/ip/firewall/nat', $rule['.id']);
                    }
                } elseif ($rule) {
                    $this->set('/ip/firewall/nat', $rule['.id'], ['=dst-port='.$value]);
                } else {
                    $this->add('/ip/firewall/nat', [
                        '=chain=dstnat', '=protocol=tcp', '=dst-port='.$value,
                        '=action=dst-nat', '=to-addresses='.$oldIp, '=to-ports='.$defaultTo,
                        '=comment='.$account['name'].'-'.$kind,
                    ]);
                    $this->ensureMasq($defaultTo);
                }

                return true;

            case 'api_to':
            case 'winbox_to':
            case 'web_to':
                $kind = (string) str_replace('_to', '', $field);
                $rule = $this->findRuleByDst($oldIp, $account[$kind.'_port'] ?? null);
                if ($rule && $value !== '') {
                    $this->set('/ip/firewall/nat', $rule['.id'], ['=to-ports='.$value]);
                    $this->ensureMasq($value);
                }

                return true;
        }

        return false;
    }

    private function findRuleByDst(string $ip, $dstPort): ?array
    {
        foreach ($this->print('/ip/firewall/nat') as $r) {
            if (($r['chain'] ?? '') !== 'dstnat') {
                continue;
            }
            if (($r['to-addresses'] ?? '') !== $ip) {
                continue;
            }
            if ($dstPort !== null && $dstPort !== '' && (string) ($r['dst-port'] ?? '') !== (string) $dstPort) {
                continue;
            }

            return $r;
        }

        return null;
    }

    private function assignComment(array $data): string
    {
        $c = trim($data['company_name'] ?? '');
        $p = trim($data['proprietor_name'] ?? '');
        $ph = trim($data['phone'] ?? '');
        if ($c === '' && $p === '' && $ph === '') {
            return '';
        }

        return 'A='.implode('|', [$c, $p, $ph]);
    }

    public function deleteAccount(string $name): bool
    {
        $secrets = $this->print('/ppp/secret');
        $sec = null;
        foreach ($secrets as $s) {
            if (($s['name'] ?? '') === $name) {
                $sec = $s;
                break;
            }
        }
        if (! $sec) {
            return false;
        }
        $ip = $sec['remote-address'] ?? '';
        $this->remove('/ppp/secret', $sec['.id'] ?? '');

        foreach ($this->print('/ip/firewall/nat') as $r) {
            if (($r['chain'] ?? '') === 'dstnat'
                && ($r['to-addresses'] ?? '') === $ip
                && in_array((string) ($r['to-ports'] ?? ''), self::KINDS, true)) {
                $this->remove('/ip/firewall/nat', $r['.id'] ?? '');
            }
        }

        return true;
    }

    public function removeActiveSessions(string $name): int
    {
        $removed = 0;
        foreach ($this->print('/ppp/active') as $a) {
            if (($a['name'] ?? '') === $name) {
                $this->remove('/ppp/active', $a['.id'] ?? '');
                $removed++;
            }
        }

        return $removed;
    }

    public function pickFreeIp(): string
    {
        $used = [1];
        foreach ($this->print('/ppp/secret') as $s) {
            $ip = $s['remote-address'] ?? '';
            if (str_starts_with($ip, '10.10.10.')) {
                $used[] = (int) substr($ip, strrpos($ip, '.') + 1);
            }
        }
        $used = array_unique($used);
        for ($c = 100; ; $c++) {
            if (! in_array($c, $used, true)) {
                return '10.10.10.'.$c;
            }
        }
    }

    // ---------- low level protocol ----------
    private function encodeWord(string $word): string
    {
        $len = strlen($word);
        if ($len < 128) {
            return chr($len).$word;
        }
        if ($len < 16384) {
            return chr(($len >> 8) | 0x80).chr($len & 0xFF).$word;
        }
        if ($len < 2097152) {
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
            $first = $words[0] ?? '';
            if (str_starts_with($first, '!trap') || str_starts_with($first, '!error')) {
                $messageWord = null;
                foreach ($words as $w) {
                    if (str_starts_with($w, '=message=')) {
                        $messageWord = substr($w, strlen('=message='));
                        break;
                    }
                }
                Log::error('RouterOS error: '.($messageWord ?: $first));

                return false;
            }

            if ($first === '!re') {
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
            } elseif (str_starts_with($first, '!done')) {
                if (count($words) > 1) {
                    $d = [];
                    foreach ($words as $word) {
                        if (str_starts_with($word, '=')) {
                            $parts = explode('=', $word, 3);
                            if (count($parts) >= 3) {
                                $d[$parts[1]] = $parts[2];
                            }
                        }
                    }
                    if (! empty($d)) {
                        $response = array_merge($response, [$d]);
                    }
                }

                return $response;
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
        $deadline = time() + 20;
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
}