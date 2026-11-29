<?php

namespace App\Services;

use App\Models\Client;

/**
 * Stateless bearer token for a hotspot customer in the mobile app.
 *
 * The app already holds the router key, so a database-backed token would add a
 * migration without adding real secrecy. Instead the token is signed with that
 * same key: it identifies one Client, expires after 30 days, and cannot be
 * edited without invalidating the signature. Self-care endpoints verify it
 * instead of asking the app to keep a password.
 */
class PortalTokenService
{
    private const TTL_DAYS = 30;

    public function issue(Client $client): string
    {
        $payload = $this->encode([
            'uid' => $client->id,
            'u' => $client->username,
            'exp' => now()->addDays(self::TTL_DAYS)->timestamp,
        ]);

        return $payload.'.'.$this->sign($payload);
    }

    public function verify(?string $token): ?Client
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        [$payload, $signature] = $parts;
        if (! hash_equals($this->sign($payload), $signature)) {
            return null;
        }

        $data = json_decode($this->decode($payload), true);
        if (! is_array($data) || ! isset($data['uid'], $data['exp'])) {
            return null;
        }
        if ((int) $data['exp'] < now()->timestamp) {
            return null;
        }

        return Client::withoutGlobalScopes()->find((int) $data['uid']);
    }

    private function encode(array $data): string
    {
        return rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
    }

    private function decode(string $payload): string
    {
        $remainder = strlen($payload) % 4;

        return base64_decode(strtr($payload, '-_', '+/')
            .($remainder ? str_repeat('=', 4 - $remainder) : ''), true) ?: '';
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, HotspotApiConfig::token());
    }
}
