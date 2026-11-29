<?php

namespace App\Services;

class BtrcLogParser
{
    public function parse(string $message): array
    {
        $lower = strtolower($message);

        if (str_contains($lower, 'query') || str_contains($lower, 'dns')) {
            return $this->parseDns($message);
        }

        if (
            str_contains($message, 'BTRC-WEB') ||
            str_contains($message, 'BTRC-NAT') ||
            str_contains($lower, 'firewall') ||
            str_contains($lower, 'nat') ||
            str_contains($message, '->')
        ) {
            return $this->parseFirewall($message);
        }

        if (str_contains($lower, 'ppp') || str_contains($lower, 'logged') || str_contains($lower, 'authenticated')) {
            return $this->parseSession($message);
        }

        return [
            'event_type' => 'raw',
            'raw_message' => $message,
        ];
    }

    private function parseDns(string $message): array
    {
        $domain = null;
        $subscriberIp = null;

        if (preg_match('/(?:from|src-address=|src=)\s*(\d{1,3}(?:\.\d{1,3}){3})/i', $message, $match)) {
            $subscriberIp = $match[1];
        }

        if (preg_match('/query(?:\[[^\]]+\])?\s+([a-z0-9._-]+)\.?/i', $message, $match)) {
            $domain = trim($match[1], '.');
        } elseif (preg_match('/\bquery\s+from\s+\d{1,3}(?:\.\d{1,3}){3}[^:]*:\s*([a-z0-9._-]+)\.?/i', $message, $match)) {
            $domain = trim($match[1], '.');
        } elseif (preg_match('/\b([a-z0-9-]+\.)+[a-z]{2,}\b/i', $message, $match)) {
            $domain = trim($match[0], '.');
        }

        return [
            'event_type' => 'dns',
            'domain' => $domain,
            'protocol' => 'dns',
            'subscriber_ip' => $subscriberIp,
            'source_ip' => $subscriberIp,
            'destination_port' => 53,
            'raw_message' => $message,
        ];
    }

    private function parseFirewall(string $message): array
    {
        $sourceIp = null;
        $sourcePort = null;
        $destinationIp = null;
        $destinationPort = null;
        $publicNatIp = null;
        $publicNatPort = null;
        $protocol = null;

        if (preg_match('/\b(TCP|UDP|ICMP|GRE|IPSEC-ESP)\b/i', $message, $match)) {
            $protocol = strtolower($match[1]);
        }

        if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?->(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/', $message, $match)) {
            $sourceIp = $match[1];
            $sourcePort = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : null;
            $destinationIp = $match[3];
            $destinationPort = isset($match[4]) && $match[4] !== '' ? (int) $match[4] : null;
        }

        if (! $sourceIp && preg_match('/(?:src-address=|src=)\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/i', $message, $match)) {
            $sourceIp = $match[1];
            $sourcePort = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : null;
        }

        if (! $destinationIp && preg_match('/(?:dst-address=|dst=)\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/i', $message, $match)) {
            $destinationIp = $match[1];
            $destinationPort = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : null;
        }

        if (preg_match('/(?:to-addresses=|to=)\s*(\d{1,3}(?:\.\d{1,3}){3})(?::(\d+))?/i', $message, $match)) {
            $publicNatIp = $match[1];
            $publicNatPort = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : null;
        }

        if (! $publicNatPort && preg_match('/(?:to-ports=|nat-port=)(\d+)/i', $message, $match)) {
            $publicNatPort = (int) $match[1];
        }

        $domain = null;
        if (preg_match('/(?:host=|tls-host=|domain=)([a-z0-9._-]+)/i', $message, $match)) {
            $domain = trim($match[1], '.');
        }

        $eventType = str_contains(strtolower($message), 'nat') || str_contains($message, 'BTRC-NAT')
            ? 'nat'
            : 'web';

        return [
            'event_type' => $eventType,
            'protocol' => $protocol,
            'source_ip' => $sourceIp,
            'source_port' => $sourcePort,
            'public_nat_ip' => $publicNatIp,
            'public_nat_port' => $publicNatPort,
            'destination_ip' => $destinationIp,
            'destination_port' => $destinationPort,
            'subscriber_ip' => $sourceIp,
            'domain' => $domain,
            'raw_message' => $message,
        ];
    }

    private function parseSession(string $message): array
    {
        $username = null;
        $subscriberIp = null;
        $mac = null;
        $status = null;

        if (preg_match('/<([^>]+)>/', $message, $match)) {
            $username = $match[1];
        } elseif (preg_match('/\buser(?:name)?[=: ]+([a-z0-9._@-]+)/i', $message, $match)) {
            $username = $match[1];
        }

        if (preg_match('/\b(\d{1,3}(?:\.\d{1,3}){3})\b/', $message, $match)) {
            $subscriberIp = $match[1];
        }

        if (preg_match('/\b([0-9a-f]{2}(?::[0-9a-f]{2}){5})\b/i', $message, $match)) {
            $mac = $match[1];
        }

        $lower = strtolower($message);
        if (str_contains($lower, 'logged in') || str_contains($lower, 'connected') || str_contains($lower, 'authenticated') || str_contains($lower, ' up')) {
            $status = 'online';
        } elseif (str_contains($lower, 'logged out') || str_contains($lower, 'disconnected') || str_contains($lower, 'terminating') || str_contains($lower, ' down')) {
            $status = 'offline';
        }

        $eventType = $status === 'online' ? 'pppoe-up' : ($status === 'offline' ? 'pppoe-down' : 'session');

        return [
            'event_type' => $eventType,
            'subscriber_username' => $username,
            'subscriber_ip' => $subscriberIp,
            'subscriber_mac' => $mac,
            'status' => $status,
            'raw_message' => $message,
        ];
    }
}
