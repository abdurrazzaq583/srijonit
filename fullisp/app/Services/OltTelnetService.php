<?php

namespace App\Services;

use App\Models\OltDevice;
use RuntimeException;

class OltTelnetService
{
    private const TIMEOUT = 8;

    public function vendors(): array
    {
        return [
            'ADTRAN_EPON', 'ADTRAN_GPON',
            'BDCOM_EPON', 'BDCOM_GPON',
            'CALIX_EPON', 'CALIX_GPON',
            'CDATA_EPON', 'CDATA_GPON',
            'CORELINK_EPON', 'CORELINK_GPON',
            'CORTINA_EPON', 'CORTINA_GPON',
            'DASAN_EPON', 'DASAN_GPON',
            'DLINK_EPON', 'DLINK_GPON',
            'ECOM_EPON', 'ECOM_GPON',
            'FIBERHOME_EPON', 'FIBERHOME_GPON',
            'GCOM_EPON', 'GCOM_GPON',
            'GENERIC_TELNET',
            'GXCOM_EPON', 'GXCOM_GPON',
            'HSGQ_EPON', 'HSGQ_GPON',
            'HUAWEI_EPON', 'HUAWEI_GPON',
            'KINGTYPE_EPON', 'KINGTYPE_GPON',
            'NETIS_EPON', 'NETIS_GPON',
            'NETLINK_EPON', 'NETLINK_GPON',
            'NOKIA_EPON', 'NOKIA_GPON',
            'OPTICTIMES_EPON', 'OPTICTIMES_GPON',
            'OPTRONIX_EPON', 'OPTRONIX_GPON',
            'RAISECOM_EPON', 'RAISECOM_GPON',
            'RICHERLINK_EPON', 'RICHERLINK_GPON',
            'SOLITINE_EPON', 'SOLITINE_GPON',
            'SYROTECH_EPON', 'SYROTECH_GPON',
            'TBS_EPON', 'TBS_GPON',
            'TPLINK_AGINET_EPON', 'TPLINK_AGINET_GPON',
            'UBIQUITI_EPON', 'UBIQUITI_GPON',
            'UTSTARCOM_EPON', 'UTSTARCOM_GPON',
            'VSOL_EPON', 'VSOL_GPON',
            'ZTE_EPON', 'ZTE_GPON',
            'ZYXEL_EPON', 'ZYXEL_GPON',
        ];
    }

    public function vendorCatalog(): array
    {
        return (new OltVendorCatalog())->forForm($this->vendors());
    }

    public function commandProfileStatus(?string $vendor): string
    {
        return $this->commandProfile($vendor) === null ? 'missing' : 'candidate';
    }

    public function test(OltDevice $olt): array
    {
        $started = microtime(true);
        $stream = $this->connect($olt);
        fclose($stream);

        return [
            'ok' => true,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    public function fetchUsers(OltDevice $olt): array
    {
        $stream = $this->connect($olt);
        $this->login($stream, $olt);

        $output = '';
        foreach ($this->commandsFor($olt->vendor) as $command) {
            fwrite($stream, $command."\r\n");
            $output .= "\n# ".$command."\n".$this->read($stream, 250000);
        }

        fwrite($stream, "exit\r\n");
        fclose($stream);

        return $this->parseUsers($output, $olt);
    }

    private function connect(OltDevice $olt)
    {
        $errno = 0;
        $errstr = '';
        $stream = @fsockopen($olt->host, (int) $olt->port, $errno, $errstr, self::TIMEOUT);

        if (! $stream) {
            throw new RuntimeException($errstr ?: 'Telnet connection failed.');
        }

        stream_set_timeout($stream, self::TIMEOUT);

        return $stream;
    }

    private function login($stream, OltDevice $olt): void
    {
        $banner = strtolower($this->read($stream));
        if (str_contains($banner, 'login') || str_contains($banner, 'username') || str_contains($banner, 'user')) {
            fwrite($stream, $olt->username."\r\n");
            $this->read($stream);
        }

        fwrite($stream, $olt->password."\r\n");
        $this->read($stream);

        fwrite($stream, "enable\r\n");
        $this->read($stream);
        fwrite($stream, "terminal length 0\r\n");
        $this->read($stream);
        fwrite($stream, "screen-length 0 temporary\r\n");
        $this->read($stream);
    }

    private function read($stream, int $maxBytes = 12000): string
    {
        $buffer = '';
        $started = microtime(true);

        while (! feof($stream) && strlen($buffer) < $maxBytes) {
            $chunk = fread($stream, 2048);
            if ($chunk !== false && $chunk !== '') {
                $buffer .= $chunk;
                $started = microtime(true);
            }

            $meta = stream_get_meta_data($stream);
            if (($meta['timed_out'] ?? false) || microtime(true) - $started > 1.2) {
                break;
            }
        }

        return $buffer;
    }

    private function commandsFor(?string $vendor): array
    {
        $commands = $this->commandProfile($vendor);

        if ($commands === null) {
            throw new RuntimeException('No CLI command profile is configured for this vendor and PON type. No commands were sent.');
        }

        return $commands;
    }

    private function commandProfile(?string $vendor): ?array
    {
        return match (strtoupper((string) $vendor)) {
            'HUAWEI_GPON' => ['display ont info summary 0', 'display ont optical-info 0 all', 'display ont autofind all'],
            'ZTE_GPON' => ['show gpon onu state', 'show gpon onu detail-info', 'show pon onu information'],
            'FIBERHOME_GPON' => ['show authorization slot all', 'show onu optical-info all', 'show onu state'],
            'NOKIA_GPON' => ['show equipment ont status', 'show equipment ont optics', 'show pon unprovision-onu'],
            'DASAN_GPON' => ['show gpon onu', 'show gpon onu detail', 'show interface gpon onu'],
            'RAISECOM_GPON', 'UTSTARCOM_GPON' => ['show gpon onu state', 'show onu optical-info all', 'show onu info'],
            'BDCOM_EPON', 'BDCOM_GPON' => ['show epon onu-information', 'show epon optical-transceiver-diagnosis', 'show gpon onu-information'],
            'CDATA_EPON', 'CDATA_GPON',
            'CORTINA_EPON', 'CORTINA_GPON',
            'DLINK_EPON', 'DLINK_GPON',
            'GCOM_EPON', 'GCOM_GPON',
            'GXCOM_EPON', 'GXCOM_GPON',
            'HSGQ_EPON', 'HSGQ_GPON',
            'NETIS_EPON', 'NETIS_GPON',
            'NETLINK_EPON', 'NETLINK_GPON',
            'SYROTECH_EPON', 'SYROTECH_GPON',
            'TPLINK_AGINET_GPON' => ['show onu info', 'show onu optical-info all', 'show onu status'],
            'ECOM_EPON', 'ECOM_GPON', 'TBS_EPON', 'TBS_GPON' => ['show onu info', 'show onu optical', 'show onu status'],
            'VSOL_GPON', 'VSOL_EPON' => ['show onu status', 'show onu optical', 'show onu info'],
            'GENERIC_TELNET' => ['show onu info', 'show onu status', 'show epon onu-information', 'show gpon onu state'],
            default => null,
        };
    }

    private function parseUsers(string $output, OltDevice $olt): array
    {
        $rows = [];
        $lines = preg_split('/\r\n|\r|\n/', $output) ?: [];

        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line) ?: '');
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $mac = $this->match('/([0-9A-F]{2}[:-]){5}[0-9A-F]{2}/i', $line)
                ?: $this->match('/[0-9A-F]{4}\.[0-9A-F]{4}\.[0-9A-F]{4}/i', $line);
            $pon = $this->match('/(?:gpon|epon|pon|onu)\s*[\w\/:-]+/i', $line);
            $rx = $this->match('/-?\d{1,2}\.\d{1,2}\s*(?:dbm)?/i', $line);

            if (! $mac && ! $pon && ! $rx) {
                continue;
            }

            $status = preg_match('/offline|down|deregister|los/i', $line) ? 'offline' : (preg_match('/online|up|working/i', $line) ? 'online' : null);

            $rows[] = [
                'client_id' => $this->match('/\b\d{3,8}\b/', $line),
                'client_name' => null,
                'ip_address' => $this->match('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $line),
                'mac_address' => strtoupper((string) $mac),
                'olt_name' => $olt->name,
                'pon_port' => $pon,
                'onu_id' => $this->match('/(?:onu|ont)[\s:-]*(\d+)/i', $line, 1),
                'rx_power' => $rx,
                'tx_power' => null,
                'vlan' => $this->match('/vlan[\s:-]*(\d+)/i', $line, 1),
                'distance' => $this->match('/\b(\d{2,5})\s*m?\b/i', $line, 1),
                'voltage' => $this->match('/(\d\.\d{1,2})\s*v/i', $line, 1),
                'temperature' => $this->match('/(\d{1,3}\.\d{1,2})\s*(?:c|℃)/i', $line, 1),
                'onu_model' => null,
                'onu_vendor' => null,
                'status' => $status,
                'dereg_reason' => $this->match('/(?:dying-gasp|los|power-off|link-failure)/i', $line),
                'raw_payload' => $line,
                'last_seen_at' => now(),
            ];
        }

        return $rows;
    }

    private function match(string $pattern, string $value, int $group = 0): ?string
    {
        if (preg_match($pattern, $value, $matches)) {
            return trim((string) ($matches[$group] ?? $matches[0]));
        }

        return null;
    }
}
