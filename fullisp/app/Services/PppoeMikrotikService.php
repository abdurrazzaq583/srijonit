<?php

namespace App\Services;

/**
 * Thin adapter over MikroTikService for the PPPoE module controllers.
 *
 * The controllers address profiles and secrets by their RouterOS internal id
 * (.id) rather than by name, so every write here is id based. All commands go
 * through the shared MikroTikService so the RouterOS API transport, login and
 * error handling stay in one place.
 */
class PppoeMikrotikService
{
    /** Form field name => RouterOS /ppp/profile property. */
    private const PROFILE_PROPERTIES = [
        'name' => 'name',
        'local_address' => 'local-address',
        'remote_address' => 'remote-address',
        'rate_limit' => 'rate-limit',
        'session_timeout' => 'session-timeout',
        'only_one' => 'only-one',
    ];

    /** Form field name => RouterOS /ppp/secret property, written only when non-empty. */
    private const SECRET_OPTIONAL_PROPERTIES = [
        'local_address' => 'local-address',
        'remote_address' => 'remote-address',
        'caller_id' => 'caller-id',
        'comment' => 'comment',
    ];

    private MikroTikService $mt;

    public function __construct(?MikroTikService $mt = null)
    {
        $this->mt = $mt ?? new MikroTikService;
    }

    public function connect($ip, $username = '', $password = '', $port = 8728): bool
    {
        return $this->mt->connectTo(
            (string) $ip,
            (int) $port ?: 8728,
            (string) $username,
            (string) $password
        );
    }

    public function disconnect(): void
    {
        $this->mt->disconnect();
    }

    public function lastError(): string
    {
        return $this->mt->getLastError();
    }

    // ---------------------------------------------------------------- profiles

    public function getProfiles(): array
    {
        $rows = $this->mt->getPppProfiles();

        return is_array($rows) ? $rows : [];
    }

    public function createProfile(array $data): bool
    {
        $words = $this->profileWords($data);

        if (! $this->hasWord($words, 'name')) {
            return false;
        }

        return $this->mt->sendCommand('/ppp/profile/add', $words) !== false;
    }

    public function updateProfile(string $id, array $data): bool
    {
        if ($id === '') {
            return false;
        }

        return $this->mt->sendCommand('/ppp/profile/set', array_merge(
            ['=.id='.$id],
            $this->profileWords($data)
        )) !== false;
    }

    public function deleteProfile(string $id): bool
    {
        if ($id === '') {
            return false;
        }

        return $this->mt->sendCommand('/ppp/profile/remove', ['=.id='.$id]) !== false;
    }

    // ----------------------------------------------------------------- secrets

    /** RouterOS services a PPPoE dial-in secret can carry. */
    private const PPPOE_SERVICES = ['pppoe', 'any'];

    /**
     * Secrets that belong to a PPPoE dial-in user, optionally narrowed to the
     * given profile names. An empty $profiles list keeps every PPPoE secret,
     * so an unfiltered sync behaves as before.
     */
    public function getSecrets(array $profiles = []): array
    {
        $rows = $this->mt->getPppSecrets();

        if (! is_array($rows)) {
            return [];
        }

        $wanted = array_values(array_filter(array_map(
            fn ($profile) => trim((string) $profile),
            $profiles
        ), fn ($profile) => $profile !== ''));

        return array_values(array_filter($rows, function (array $secret) use ($wanted) {
            $service = trim((string) ($secret['service'] ?? ''));

            // An unset service means "any", which RouterOS allows to dial in
            // over PPPoE, so it is kept alongside an explicit pppoe service.
            if (! in_array($service === '' ? 'any' : $service, self::PPPOE_SERVICES, true)) {
                return false;
            }

            if ($wanted === []) {
                return true;
            }

            $profile = trim((string) ($secret['profile'] ?? ''));

            return $profile !== '' && in_array($profile, $wanted, true);
        }));
    }

    public function getActiveConnections(): array
    {
        $rows = $this->mt->getPppActive();

        return is_array($rows) ? $rows : [];
    }

    /**
     * Drop one live PPPoE session. RouterOS only reliably removes by internal
     * id, so a bare username is resolved against /ppp/active first.
     */
    public function removeActive(string $idOrUsername): bool
    {
        $value = trim($idOrUsername);

        if ($value === '') {
            return false;
        }

        if (str_starts_with($value, '*')) {
            return $this->mt->sendCommand('/ppp/active/remove', ['=.id='.$value]) !== false;
        }

        foreach ($this->getActiveConnections() as $session) {
            if (($session['name'] ?? '') !== $value) {
                continue;
            }

            $id = trim((string) ($session['.id'] ?? ''));

            if ($id === '') {
                return false;
            }

            return $this->mt->sendCommand('/ppp/active/remove', ['=.id='.$id]) !== false;
        }

        return false;
    }

    public function createSecret(array $data): bool
    {
        $username = trim((string) ($data['username'] ?? ''));

        if ($username === '') {
            return false;
        }

        $words = ['=name='.$username];

        $password = (string) ($data['password'] ?? '');
        if ($password !== '') {
            $words[] = '=password='.$password;
        }

        $words[] = '=profile='.(trim((string) ($data['profile'] ?? '')) ?: 'default');

        $service = trim((string) ($data['service'] ?? ''));
        $words[] = '=service='.($service !== '' ? $service : 'pppoe');

        foreach (self::SECRET_OPTIONAL_PROPERTIES as $field => $property) {
            $value = $this->stringOrNull($data[$field] ?? null);
            if ($value !== null) {
                $words[] = '='.$property.'='.$value;
            }
        }

        return $this->mt->sendCommand('/ppp/secret/add', $words) !== false;
    }

    public function updateSecret(string $id, array $data): bool
    {
        if ($id === '') {
            return false;
        }

        $words = ['=.id='.$id];

        $username = trim((string) ($data['username'] ?? ''));
        if ($username !== '') {
            $words[] = '=name='.$username;
        }

        // The controller drops the key when the field is left blank, which
        // means "keep the existing password".
        $password = (string) ($data['password'] ?? '');
        if ($password !== '') {
            $words[] = '=password='.$password;
        }

        $profile = trim((string) ($data['profile'] ?? ''));
        if ($profile !== '') {
            $words[] = '=profile='.$profile;
        }

        $service = trim((string) ($data['service'] ?? ''));
        if ($service !== '') {
            $words[] = '=service='.$service;
        }

        foreach (self::SECRET_OPTIONAL_PROPERTIES as $field => $property) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $words[] = '='.$property.'='.($this->stringOrNull($data[$field]) ?? '');
        }

        return $this->mt->sendCommand('/ppp/secret/set', $words) !== false;
    }

    public function deleteSecret(string $id): bool
    {
        if ($id === '') {
            return false;
        }

        return $this->mt->sendCommand('/ppp/secret/remove', ['=.id='.$id]) !== false;
    }

    public function enableSecret(string $id): bool
    {
        return $this->setSecretDisabled($id, false);
    }

    public function disableSecret(string $id): bool
    {
        return $this->setSecretDisabled($id, true);
    }

    private function setSecretDisabled(string $id, bool $disabled): bool
    {
        if ($id === '') {
            return false;
        }

        return $this->mt->sendCommand('/ppp/secret/set', [
            '=.id='.$id,
            '=disabled='.($disabled ? 'yes' : 'no'),
        ]) !== false;
    }

    // ----------------------------------------------------------------- helpers

    private function profileWords(array $data): array
    {
        $words = [];

        foreach (self::PROFILE_PROPERTIES as $field => $property) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];

            if (is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }

            if ($value === null || $value === '') {
                continue;
            }

            $words[] = '='.$property.'='.$value;
        }

        return $words;
    }

    private function hasWord(array $words, string $property): bool
    {
        $prefix = '='.$property.'=';

        foreach ($words as $word) {
            if ($word !== $prefix && str_starts_with($word, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function stringOrNull($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
