<?php

declare(strict_types=1);

namespace Mikroitk;

use RuntimeException;

final class RouterOsClient
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private readonly string $host,
        private readonly string $username,
        private readonly string $password,
        private readonly int $port = 8728,
        private readonly bool $tls = false,
        private readonly float $timeout = 8.0,
    ) {
    }

    public function connect(): void
    {
        $target = ($this->tls ? 'ssl://' : 'tcp://') . $this->host;
        $errno = 0;
        $error = '';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ]]);

        $this->socket = @stream_socket_client(
            $target . ':' . $this->port,
            $errno,
            $error,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if (!is_resource($this->socket)) {
            throw new RuntimeException("Router connection failed: {$error} ({$errno})");
        }

        stream_set_timeout($this->socket, (int) $this->timeout);
        $this->login();
    }

    private function login(): void
    {
        try {
            // Modern RouterOS (6.43+/7.x) plaintext login.
            $this->command('/login', [
                'name' => $this->username,
                'password' => $this->password,
            ]);
            return;
        } catch (RuntimeException) {
            // Fall through to the legacy challenge/response flow.
        }

        $sentences = $this->querySentences('/login', ['name' => $this->username]);
        $challenge = null;
        $trapMessage = null;
        foreach ($sentences as $sentence) {
            $ret = (string) ($sentence['attrs']['ret'] ?? '');
            if (($sentence['type'] === '!done' || $sentence['type'] === '!re') && preg_match('/^[0-9a-fA-F]{32}$/', $ret)) {
                $challenge = $ret;
            } elseif (($sentence['type'] === '!trap' || $sentence['type'] === '!fatal') && $challenge === null) {
                $trapMessage = $sentence['attrs']['message'] ?? null;
            }
        }

        if ($challenge !== null) {
            $response = base64_encode(md5("\0" . $this->password . pack('H*', $challenge), true));
            $this->command('/login', [
                'name' => $this->username,
                'response' => $response,
            ]);
            return;
        }

        throw new RuntimeException('RouterOS login failed: ' . ($trapMessage ?? 'router did not return a login challenge.'));
    }

    /** @return array<int, array<string, string>> */
    public function command(string $command, array $attributes = [], array $queries = []): array
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Router API is not connected.');
        }
        $this->writeCommand($command, $attributes, $queries);
        return $this->readResponse(true);
    }

    private function writeCommand(string $command, array $attributes = [], array $queries = []): void
    {
        $this->writeWord($command);
        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $this->writeWord('=' . $name . '=' . (string) $value);
            }
        }
        foreach ($queries as $query) {
            $this->writeWord((string) $query);
        }
        $this->writeWord('');
    }

    /** @return array<int, array{type: string, attrs: array<string, string>}> */
    private function querySentences(string $command, array $attributes = [], array $queries = []): array
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Router API is not connected.');
        }
        $this->writeCommand($command, $attributes, $queries);
        return $this->readSentences();
    }

    /** @return array<int, array{type: string, attrs: array<string, string>}> */
    private function readSentences(): array
    {
        $sentences = [];
        while (true) {
            $sentence = $this->readSentence();
            if ($sentence === []) {
                continue;
            }
            $type = array_shift($sentence);
            $sentences[] = ['type' => $type, 'attrs' => $this->parseAttributes($sentence)];
            if ($type === '!done' || $type === '!fatal') {
                break;
            }
        }
        return $sentences;
    }

    private function readResponse(bool $throwOnTrap): array
    {
        $rows = [];
        foreach ($this->readSentences() as $sentence) {
            $type = $sentence['type'];
            $row = $sentence['attrs'];
            if ($type === '!re') {
                $rows[] = $row;
            } elseif (($type === '!trap' || $type === '!fatal') && $throwOnTrap) {
                throw new RuntimeException($row['message'] ?? 'RouterOS API command failed.');
            } elseif ($type === '!done' && $row !== []) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
        $this->socket = null;
    }

    public function __destruct()
    {
        $this->close();
    }

    private function writeWord(string $word): void
    {
        $data = $this->encodeLength(strlen($word)) . $word;
        $written = 0;
        while ($written < strlen($data)) {
            $result = fwrite($this->socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('Could not write to RouterOS API.');
            }
            $written += $result;
        }
    }

    /** @return string[] */
    private function readSentence(): array
    {
        $words = [];
        while (true) {
            $length = $this->readLength();
            if ($length === 0) {
                return $words;
            }
            $words[] = $this->readBytes($length);
        }
    }

    private function readLength(): int
    {
        $first = ord($this->readBytes(1));
        if (($first & 0x80) === 0) {
            return $first;
        }
        if (($first & 0xC0) === 0x80) {
            return (($first & 0x3F) << 8) + ord($this->readBytes(1));
        }
        if (($first & 0xE0) === 0xC0) {
            $bytes = unpack('C2', $this->readBytes(2));
            return (($first & 0x1F) << 16) + ($bytes[1] << 8) + $bytes[2];
        }
        if (($first & 0xF0) === 0xE0) {
            $bytes = unpack('C3', $this->readBytes(3));
            return (($first & 0x0F) << 24) + ($bytes[1] << 16) + ($bytes[2] << 8) + $bytes[3];
        }
        $bytes = unpack('Nlength', $this->readBytes(4));
        return (int) $bytes['length'];
    }

    private function encodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        if ($length < 0x4000) {
            return pack('n', $length | 0x8000);
        }
        if ($length < 0x200000) {
            return chr(($length >> 16) | 0xC0) . pack('n', $length & 0xFFFF);
        }
        if ($length < 0x10000000) {
            return pack('N', $length | 0xE0000000);
        }
        return chr(0xF0) . pack('N', $length);
    }

    private function readBytes(int $length): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = fread($this->socket, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                throw new RuntimeException(($meta['timed_out'] ?? false)
                    ? 'RouterOS API response timed out.'
                    : 'RouterOS API connection closed unexpectedly.');
            }
            $data .= $chunk;
        }
        return $data;
    }

    /** @param string[] $words */
    private function parseAttributes(array $words): array
    {
        $result = [];
        foreach ($words as $word) {
            if (str_starts_with($word, '=')) {
                $parts = explode('=', substr($word, 1), 2);
                $result[$parts[0]] = $parts[1] ?? '';
            }
        }
        return $result;
    }
}
