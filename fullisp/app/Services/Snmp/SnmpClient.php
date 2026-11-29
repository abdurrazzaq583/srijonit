<?php

namespace App\Services\Snmp;

use RuntimeException;

/**
 * Minimal, dependency-free SNMP v2c client.
 *
 * PHP's snmp extension is not installed on this stack, so this speaks BER over
 * a raw UDP socket. It only implements what a poller needs: GET and GETNEXT
 * (walk), with correct Counter64 / Counter32 / Gauge32 / TimeTicks decoding.
 *
 * The encoding/decoding mirrors AccessPointSnmpService, which has been talking
 * to live MikroTik devices for the access-point page.
 */
class SnmpClient
{
    private const PORT = 161;

    private const PDU_GET = 0xA0;

    private const PDU_GETNEXT = 0xA1;

    private const TYPE_COUNTER64 = 0x46;

    private const TYPE_END_OF_MIB = 0x82;

    private const TYPE_NO_SUCH_OBJECT = 0x80;

    private const TYPE_NO_SUCH_INSTANCE = 0x81;

    private int $requestId;

    public function __construct()
    {
        // Request ids only have to be unique per outstanding request; a random
        // 31-bit value is enough and avoids state between processes.
        $this->requestId = random_int(1, 0x7FFFFFFF);
    }

    /**
     * Read one OID. Returns null when the agent answers "no such object".
     */
    public function get(string $host, string $community, string $oid, ?int $timeout = null): mixed
    {
        $varbinds = $this->send($host, $community, self::PDU_GET, [$oid], $timeout);

        return $varbinds[0]['value'] ?? null;
    }

    /**
     * Walk a subtree with GETNEXT.
     *
     * @return array<string, mixed> OID => value (OIDs are keyed without the
     *                              leading dot, e.g. 1.3.6.1.2.1.2.2.1.2.1)
     */
    public function walk(string $host, string $community, string $baseOid, int $maxRows = 2000, ?int $timeout = null): array
    {
        $baseOid = rtrim($baseOid, '.');
        $current = $baseOid;
        $rows = [];

        for ($i = 0; $i < $maxRows; $i++) {
            $varbinds = $this->send($host, $community, self::PDU_GETNEXT, [$current], $timeout);
            $varbind = $varbinds[0] ?? null;

            if (! $varbind || $varbind['oid'] === null) {
                break;
            }

            if (in_array($varbind['type'], [self::TYPE_END_OF_MIB, self::TYPE_NO_SUCH_OBJECT, self::TYPE_NO_SUCH_INSTANCE], true)) {
                break;
            }

            // Stop as soon as the agent leaves the requested subtree.
            if (! str_starts_with($varbind['oid'].'.', $baseOid.'.')) {
                break;
            }

            $rows[$varbind['oid']] = $varbind['value'];

            // A broken agent that repeats the same OID would loop forever.
            $current = $varbind['oid'] === $current ? $this->incrementOid($current) : $varbind['oid'];
        }

        return $rows;
    }

    /**
     * Return the numeric instance suffix for an OID inside a table column.
     * e.g. column 1.3.6.1.2.1.2.2.1.2 with OID ...1.2.7 => "7".
     */
    public function instance(string $columnOid, string $fullOid): string
    {
        $prefix = rtrim($columnOid, '.').'.';

        return str_starts_with($fullOid, $prefix) ? substr($fullOid, strlen($prefix)) : '';
    }

    /**
     * @param  array<int, string>  $oids
     * @return array<int, array{oid:?string, type:int, value:mixed}>
     */
    private function send(string $host, string $community, int $pduType, array $oids, ?int $timeout): array
    {
        $timeout = max(1, $timeout ?? (int) config('monitoring.snmp.timeout', 1));

        $socket = @stream_socket_client(
            'udp://'.$host.':'.self::PORT,
            $errno,
            $errstr,
            $timeout
        );

        if (! $socket) {
            throw new RuntimeException("SNMP socket error for {$host}: {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, $timeout);

        $requestId = $this->requestId++;
        if ($this->requestId > 0x7FFFFFFF) {
            $this->requestId = 1;
        }

        $varbinds = '';
        foreach ($oids as $oid) {
            $varbinds .= $this->encodeSequence($this->encodeOid($oid).$this->encodeNull());
        }

        $pdu = $this->encodeTlv(
            $pduType,
            $this->encodeInteger($requestId)
            .$this->encodeInteger(0)   // error status
            .$this->encodeInteger(0)   // error index
            .$this->encodeSequence($varbinds)
        );

        $payload = $this->encodeSequence(
            $this->encodeInteger(1)            // version: v2c
            .$this->encodeOctetString($community)
            .$pdu
        );

        @fwrite($socket, $payload);
        $response = @fread($socket, 65536);
        fclose($socket);

        if ($response === false || $response === '') {
            throw new RuntimeException("SNMP timeout from {$host}.");
        }

        return $this->parseResponse($response);
    }

    /**
     * @return array<int, array{oid:?string, type:int, value:mixed}>
     */
    private function parseResponse(string $data): array
    {
        $offset = 0;
        $global = $this->decodeTlv($data, $offset);
        $pdu = $this->decodeTlv($global['value'], $inner = 0);

        if (($pdu['type'] & 0xFF) === 0xA2) {
            throw new RuntimeException('SNMP error response from device.');
        }

        $pduValue = $pdu['value'];
        $pduOffset = 0;

        $this->decodeTlv($pduValue, $pduOffset); // request id
        $errorStatus = $this->decodeTlv($pduValue, $pduOffset);
        $this->decodeTlv($pduValue, $pduOffset); // error index

        $errorValue = (int) $errorStatus['value'];
        if ($errorValue !== 0) {
            $messages = [
                1 => 'too big', 2 => 'no such name', 3 => 'bad value',
                4 => 'read only', 5 => 'general error', 6 => 'no access',
                7 => 'wrong type', 8 => 'wrong length', 9 => 'wrong encoding',
                10 => 'wrong value', 11 => 'no creation', 12 => 'inconsistent value',
                13 => 'resource unavailable', 14 => 'commit failed', 15 => 'undo failed',
                16 => 'authorization error', 17 => 'not writable', 18 => 'inconsistent name',
            ];

            throw new RuntimeException('SNMP agent error: '.($messages[$errorValue] ?? 'unknown').'.');
        }

        $varbindsTlv = $this->decodeTlv($pduValue, $pduOffset);
        $varbindsValue = $varbindsTlv['value'];
        $vbOffset = 0;
        $results = [];

        while ($vbOffset < strlen($varbindsValue)) {
            $varbind = $this->decodeTlv($varbindsValue, $vbOffset);
            $itemOffset = 0;

            try {
                $oidTlv = $this->decodeTlv($varbind['value'], $itemOffset);
                $valueTlv = $this->decodeTlv($varbind['value'], $itemOffset);
            } catch (\Throwable) {
                break;
            }

            $results[] = [
                'oid' => $this->decodeOid($oidTlv['value']),
                'type' => $valueTlv['type'] & 0xFF,
                'value' => $this->decodeValue($valueTlv),
            ];
        }

        return $results;
    }

    private function decodeValue(array $tlv): mixed
    {
        $type = $tlv['type'] & 0xFF;
        $value = $tlv['value'];
        $length = $tlv['length'];

        switch ($type) {
            case 0x02: // INTEGER
                $int = 0;
                for ($i = 0; $i < $length; $i++) {
                    $int = ($int << 8) | ord($value[$i]);
                }
                if ($length > 0 && (ord($value[0]) & 0x80)) {
                    $int -= (1 << ($length * 8));
                }

                return $int;

            case 0x04: // OCTET STRING
                return $value;

            case 0x05: // NULL
                return null;

            case 0x06: // OID
                return $this->decodeOid($value);

            case 0x40: // IpAddress
            case 0x41: // Counter32
            case 0x42: // Gauge32
            case 0x43: // TimeTicks
            case 0x46: // Counter64
                $int = 0;
                for ($i = 0; $i < $length; $i++) {
                    $int = ($int << 8) | ord($value[$i]);
                }

                return $int;

            case 0x44: // Opaque
            case 0x45: // NsapAddress
            default:
                return $value;
        }
    }

    private function decodeOid(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }

        $first = ord($bytes[0]);
        $parts = [intdiv($first, 40), $first % 40];

        $value = 0;
        for ($i = 1; $i < strlen($bytes); $i++) {
            $byte = ord($bytes[$i]);
            $value = ($value << 7) | ($byte & 0x7F);

            if (! ($byte & 0x80)) {
                $parts[] = $value;
                $value = 0;
            }
        }

        return implode('.', $parts);
    }

    private function incrementOid(string $oid): string
    {
        $parts = array_map('intval', explode('.', $oid));
        $parts[count($parts) - 1]++;

        return implode('.', $parts);
    }

    private function encodeInteger(int $value): string
    {
        if ($value === 0) {
            return $this->encodeTlv(0x02, "\x00");
        }

        $bytes = '';
        while ($value > 0) {
            $bytes = chr($value & 0xFF).$bytes;
            $value >>= 8;
        }

        // Keep the sign bit clear so it is read as a positive integer.
        if (ord($bytes[0]) & 0x80) {
            $bytes = "\x00".$bytes;
        }

        return $this->encodeTlv(0x02, $bytes);
    }

    private function encodeOctetString(string $str): string
    {
        return $this->encodeTlv(0x04, $str);
    }

    private function encodeNull(): string
    {
        return "\x05\x00";
    }

    private function encodeOid(string $oid): string
    {
        $parts = array_map('intval', explode('.', trim($oid, '.')));

        $first = array_shift($parts) * 40 + array_shift($parts);
        $oidBytes = chr($first);

        foreach ($parts as $part) {
            $stack = [$part & 0x7F];
            $part >>= 7;

            while ($part > 0) {
                $stack[] = ($part & 0x7F) | 0x80;
                $part >>= 7;
            }

            for ($i = count($stack) - 1; $i >= 0; $i--) {
                $oidBytes .= chr($stack[$i]);
            }
        }

        return $this->encodeTlv(0x06, $oidBytes);
    }

    private function encodeSequence(string $payload): string
    {
        return $this->encodeTlv(0x30, $payload);
    }

    private function encodeTlv(int $type, string $value): string
    {
        $length = strlen($value);

        if ($length < 128) {
            return chr($type).chr($length).$value;
        }

        $lenBytes = '';
        $len = $length;
        while ($len > 0) {
            $lenBytes = chr($len & 0xFF).$lenBytes;
            $len >>= 8;
        }

        return chr($type).chr(0x80 | strlen($lenBytes)).$lenBytes.$value;
    }

    private function decodeTlv(string $data, int &$offset): array
    {
        if ($offset >= strlen($data)) {
            throw new RuntimeException('Malformed SNMP packet.');
        }

        $type = ord($data[$offset]);
        $offset++;

        $length = ord($data[$offset]);
        $offset++;

        if ($length & 0x80) {
            $numBytes = $length & 0x7F;
            $length = 0;
            for ($i = 0; $i < $numBytes; $i++) {
                $length = ($length << 8) | ord($data[$offset]);
                $offset++;
            }
        }

        $value = substr($data, $offset, $length);
        $offset += $length;

        return [
            'type' => $type,
            'length' => $length,
            'value' => $value,
            'raw' => $value,
        ];
    }
}
