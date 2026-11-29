<?php

namespace App\Services;

use App\Models\AccessPoint;
use Exception;

class AccessPointSnmpService
{
    private const PORT = 161;

    private const OID_SYS_DESCR = '1.3.6.1.2.1.1.1.0';

    private const OID_SYS_NAME = '1.3.6.1.2.1.1.5.0';

    private const OID_SYS_UPTIME = '1.3.6.1.2.1.1.3.0';

    private const OID_SYS_OBJECT_ID = '1.3.6.1.2.1.1.2.0';

    private const OID_HR_SYSTEM_UPTIME = '1.3.6.1.2.1.25.1.0';

    public function check(AccessPoint $ap): array
    {
        $community = $ap->snmp_community ?: 'public';

        $oidValues = [
            'sys_name' => self::OID_SYS_NAME,
            'sys_descr' => self::OID_SYS_DESCR,
            'sys_object_id' => self::OID_SYS_OBJECT_ID,
            'sys_uptime' => self::OID_SYS_UPTIME,
        ];

        $results = [];

        foreach ($oidValues as $key => $oid) {
            try {
                $value = $this->get($ap->ip_address, $community, $oid, 2);
                $results[$key] = $value;
            } catch (Exception $e) {
                $results[$key] = null;
            }
        }

        $responded = ! empty($results['sys_name']) || ! empty($results['sys_descr']) || ! empty($results['sys_uptime']);

        if (! $responded) {
            return [
                'online' => false,
                'message' => 'SNMP did not respond. Check IP, SNMP enabled and community string.',
                'system_info' => [],
            ];
        }

        $systemInfo = [
            'hostname' => $results['sys_name'] ?: $ap->name,
            'os' => $results['sys_descr'] ?: null,
            'version' => $results['sys_descr'] ?: null,
            'load' => null,
            'kernel' => $results['sys_descr'] ?: null,
            'uptime' => null,
        ];

        if ($results['sys_uptime']) {
            $uptimeTicks = (int) $results['sys_uptime'];
            $uptimeSeconds = (int) ($uptimeTicks / 100);
            $systemInfo['uptime'] = gmdate('H:i:s', $uptimeSeconds);
        }

        return [
            'online' => true,
            'message' => 'SNMP response received successfully.',
            'system_info' => $systemInfo,
        ];
    }

    public function get(string $host, string $community, string $oid, int $timeout = 2): mixed
    {
        $socket = @stream_socket_client(
            'udp://'.$host.':'.self::PORT,
            $errno,
            $errstr,
            $timeout
        );

        if (! $socket) {
            throw new Exception("SNMP socket error: {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, $timeout);

        $requestPayload = $this->buildGetRequest($community, $oid);

        @fwrite($socket, $requestPayload);

        $response = @fread($socket, 65536);

        fclose($socket);

        if ($response === false || $response === '') {
            throw new Exception('SNMP no response.');
        }

        return $this->parseResponse($response);
    }

    private function buildGetRequest(string $community, string $oid): string
    {
        $requestId = 0xFFB432A1;

        $oidValue = $this->encodeOid($oid);

        $varbind = $this->encodeSequence(
            $this->encodeOid($oid).$this->encodeNull()
        );

        $varbinds = $this->encodeSequence($varbind);

        $pdu = $this->encodeTlv(
            0xA0,
            $this->encodeInteger($requestId)
            .$this->encodeInteger(0)
            .$this->encodeInteger(0)
            .$varbinds
        );

        return $this->encodeSequence(
            $this->encodeInteger(1)
            .$this->encodeOctetString($community)
            .$pdu
        );
    }

    private function parseResponse(string $data): mixed
    {
        $offset = 0;

        $global = $this->decodeTlv($data, $offset);
        $pdu = $this->decodeTlv($global['value'], $innerOffset = 0);

        if (($pdu['type'] & 0xFF) === 0xA2) {
            throw new Exception('SNMP error response from device.');
        }

        $pduValue = $pdu['value'];
        $pduOffset = 0;

        $requestId = $this->decodeTlv($pduValue, $pduOffset);
        $errorStatus = $this->decodeTlv($pduValue, $pduOffset);

        if (($errorStatus['length'] ?? 0) > 0) {
            $errorValue = (int) $errorStatus['value'];
            if ($errorValue !== 0) {
                $code = intval(chr($errorStatus['raw'][2] ?? 0));
                $messages = [
                    1 => 'too big', 2 => 'no such name', 3 => 'bad value',
                    4 => 'read only', 5 => 'general error', 6 => 'no access',
                    7 => 'wrong type', 8 => 'wrong length', 9 => 'wrong encoding',
                    10 => 'wrong value', 11 => 'no creation', 12 => 'inconsistent value',
                    13 => 'resource unavailable', 14 => 'commit failed', 15 => 'undo failed',
                    16 => 'authorization error', 17 => 'not writable', 18 => 'inconsistent name',
                ];

                $reason = $messages[$code] ?? 'unknown SNMP error';

                throw new Exception("SNMP agent error: {$reason}.");
            }
        }

        $varbindsTlv = $this->decodeTlv($pduValue, $pduOffset);
        $varbindsValue = $varbindsTlv['value'];
        $vbOffset = 0;
        $varbind = $this->decodeTlv($varbindsValue, $vbOffset);
        $vbValue = $varbind['value'];
        $itemOffset = 0;

        $returnedOid = $this->decodeTlv($vbValue, $itemOffset);
        $valueTlv = $this->decodeTlv($vbValue, $itemOffset);

        if (($valueTlv['type'] & 0xFF) === 0x84 || ($valueTlv['type'] & 0xFF) === 0x80) {
            return null;
        }

        return $this->decodeValue($valueTlv);
    }

    private function decodeValue(array $tlv): mixed
    {
        $type = $tlv['type'] & 0xFF;
        $raw = $tlv['raw'];
        $value = $tlv['value'];
        $length = $tlv['length'];

        switch ($type) {
            case 0x02:
                $int = 0;
                for ($i = 0; $i < $length; $i++) {
                    $int = ($int << 8) | ord($value[$i]);
                }
                if (($length > 0) && (ord($value[0]) & 0x80)) {
                    $int -= (1 << ($length * 8));
                }

                return $int;
            case 0x04:
                return $value;
            case 0x05:
                return null;
            case 0x40:
            case 0x41:
                $unsigned = 0;
                for ($i = 0; $i < $length; $i++) {
                    $unsigned = ($unsigned << 8) | ord($value[$i]);
                }

                return $unsigned;
            case 0x42:
            case 0x43:
                $time = 0;
                for ($i = 0; $i < $length; $i++) {
                    $time = ($time << 8) | ord($value[$i]);
                }

                return $time;
            case 0x46:
                return (float) $value;
            case 0x44:
            case 0x45:
                $hex = '';
                foreach (str_split($value) as $byte) {
                    $hex .= str_pad(dechex(ord($byte)), 2, '0', STR_PAD_LEFT);
                }

                return $hex;
            default:
                return $value;
        }
    }

    private function encodeInteger(int $value): string
    {
        $bytes = '';
        while ($value > 127) {
            $bytes = chr($value & 0xFF).$bytes;
            $value >>= 8;
        }
        $bytes = chr($value).$bytes;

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
            $byteStack = [];
            $word = $part;
            $byteStack[] = $word & 0x7F;
            $word >>= 7;
            while ($word > 0) {
                $byteStack[] = ($word & 0x7F) | 0x80;
                $word >>= 7;
            }

            for ($i = count($byteStack) - 1; $i >= 0; $i--) {
                $oidBytes .= chr($byteStack[$i]);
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
            throw new Exception('Malformed SNMP packet.');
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
