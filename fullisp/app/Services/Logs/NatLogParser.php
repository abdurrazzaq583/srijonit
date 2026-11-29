<?php

namespace App\Services\Logs;

/**
 * Parses MikroTik firewall / NAT syslog lines into the normalised NAT-log
 * shape shared by MySQL (nat_logs) and ClickHouse (nat_logs).
 *
 * Supported examples:
 *   firewall,info forward: in:ether1 out:bridge, proto TCP (SYN),
 *     100.64.1.5:34567->8.8.8.8:443, NAT (100.64.1.5:34567->203.0.113.5:45678->8.8.8.8:443), len 60
 *   firewall,info nat: src-address=100.64.1.5:5000 dst-address=1.1.1.1:443
 *     to-addresses=203.0.113.5 to-ports=5000
 */
class NatLogParser
{
    /**
     * @return array<string, mixed>|null
     */
    public function parse(string $message, ?int $adminId = null, ?int $routerId = null): ?array
    {
        $message = trim($message);

        if ($message === '') {
            return null;
        }

        $lower = strtolower($message);

        $looksLikeFlow = str_contains($message, '->')
            || str_contains($lower, 'nat')
            || str_contains($lower, 'firewall')
            || str_contains($lower, 'src-address')
            || str_contains($lower, 'to-addresses');

        if (! $looksLikeFlow) {
            return null;
        }

        $protocol = null;
        // Prefer the RouterOS protocol field. A hostname, comment, or sample
        // marker may itself contain a transport name before the packet field.
        if (preg_match('/\bproto(?:col)?\s*[:=]?\s*(TCP|UDP|ICMP(?:v6)?|GRE|ESP|AH|SCTP|DCCP)\b/i', $message, $m)) {
            $protocol = strtolower($m[1]);
        } elseif (preg_match('/\b(TCP|UDP|ICMP(?:v6)?|GRE|ESP|AH|SCTP|DCCP)\b/i', $message, $m)) {
            $protocol = strtolower($m[1]);
        }

        $sourceIp = $sourcePort = $publicIp = $publicPort = $destIp = $destPort = null;

        // Chained NAT form: private -> public -> destination.
        if (preg_match('/NAT\s*\(\s*([0-9a-f.:]+):(\d+)\s*->\s*([0-9a-f.:]+):(\d+)\s*->\s*([0-9a-f.:]+):(\d+)\s*\)/i', $message, $m)) {
            [$sourceIp, $sourcePort, $publicIp, $publicPort, $destIp, $destPort] = [$m[1], (int) $m[2], $m[3], (int) $m[4], $m[5], (int) $m[6]];
        }

        // Plain source -> destination pair (no NAT translation shown).
        if (! $sourceIp && preg_match('/(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?\s*->\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/', $message, $m)) {
            $sourceIp = $m[1];
            $sourcePort = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null;
            $destIp = $m[3];
            $destPort = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : null;
        }

        // Key/value style fallbacks (RouterOS NAT logging rules).
        if (! $sourceIp && preg_match('/(?:src-address=|src=)\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/i', $message, $m)) {
            $sourceIp = $m[1];
            $sourcePort = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null;
        }

        if (! $destIp && preg_match('/(?:dst-address=|dst=)\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/i', $message, $m)) {
            $destIp = $m[1];
            $destPort = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null;
        }

        if (! $publicIp && preg_match('/(?:to-addresses=|nat-address=|public-address=)\s*(\d{1,3}(?:\.\d{1,3}){3})/i', $message, $m)) {
            $publicIp = $m[1];
        }

        if (! $publicPort && preg_match('/(?:to-ports=|nat-port=|public-port=)(\d+)/i', $message, $m)) {
            $publicPort = (int) $m[1];
        }

        if (! $this->validIp($sourceIp)) {
            return null;
        }

        $publicIp = $this->validIp($publicIp) ? $publicIp : null;
        $destIp = $this->validIp($destIp) ? $destIp : null;

        $username = null;
        if (preg_match('/\b(?:user|username)[=: ]+([a-z0-9._@-]+)/i', $message, $m)) {
            $username = $m[1];
        } elseif (preg_match('/<([a-z0-9._@-]{2,64})>/i', $message, $m)) {
            $username = $m[1];
        }

        $domain = null;
        if (preg_match('/(?:host|tls-host|domain)=([a-z0-9._-]+)/i', $message, $m)) {
            $domain = strtolower(rtrim($m[1], '.'));
        }

        $action = null;
        if (preg_match('/firewall,\w+\s+([a-z-]+):/i', $message, $m)) {
            $action = strtolower($m[1]);
        } elseif (str_contains($lower, 'drop')) {
            $action = 'drop';
        } elseif (str_contains($lower, 'reject')) {
            $action = 'reject';
        } elseif (str_contains($lower, 'nat')) {
            $action = 'nat';
        }

        $bytes = 0;
        if (preg_match('/\bbytes[=: ]+(\d+)/i', $message, $m)) {
            $bytes = (int) $m[1];
        }

        $sourcePort = $this->port($sourcePort);
        $publicPort = $this->port($publicPort);
        $destPort = $this->port($destPort);

        return [
            'admin_id' => $adminId,
            'router_id' => $routerId,
            'username' => $username,
            'event_type' => str_contains($lower, 'nat') ? 'nat' : 'web',
            'logged_at' => now(),
            'source_ip' => $sourceIp,
            'source_port' => $sourcePort,
            'public_ip' => $publicIp,
            'public_port_start' => $publicPort,
            'public_port_end' => $publicPort,
            'dest_ip' => $destIp,
            'dest_port' => $destPort,
            'protocol' => $protocol,
            'action' => $action,
            'domain' => $domain,
            'bytes' => $bytes,
            'raw_message' => $message,
        ];
    }

    private function validIp(?string $ip): bool
    {
        return $ip !== null && filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function port(?int $port): ?int
    {
        if ($port === null || $port < 0 || $port > 65535) {
            return null;
        }

        return $port;
    }
}
