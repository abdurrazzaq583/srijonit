<?php

namespace App\Support;

/**
 * Turns a plaintext password into the value a FreeRADIUS `radcheck` row expects.
 *
 * FreeRADIUS compares each password attribute differently, so a hash written
 * under the wrong name produces a user who can never log in: `Cleartext-Password`
 * is compared literally, while `Crypt-Password` needs a crypt(3) SHA-512 hash.
 */
class CryptPassword
{
    /**
     * Every `radcheck` attribute FreeRADIUS can compare a password with. Only
     * one of them should ever hold a row for a given username - a stale row
     * under a different attribute shadows the live one.
     *
     * @return array<int,string>
     */
    public static function attributes(): array
    {
        return [
            'Cleartext-Password',
            'Crypt-Password',
            'SHA2-Password',
            'SHA512-Password',
            'SHA256-Password',
            'MD5-Password',
            'NT-Password',
            'LM-Password',
        ];
    }

    /**
     * Encode $password for the given `radcheck` attribute name.
     */
    public static function encode(string $password, string $attribute): string
    {
        return $attribute === 'Cleartext-Password'
            ? $password
            : static::sha512Crypt($password);
    }

    /**
     * Is $password something RADIUS can still compare, or is it a one-way hash
     * that only the local login path can use?
     */
    public static function isRecoverable(?string $password): bool
    {
        if (blank($password)) {
            return false;
        }

        foreach (['$2y$', '$2a$', '$2b$'] as $prefix) {
            if (str_starts_with((string) $password, $prefix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * A crypt SHA-512 hash in the `$6$rounds=N$salt$hash` form that FreeRADIUS
     * compares against a `Crypt-Password` attribute.
     */
    public static function sha512Crypt(string $password): string
    {
        $rounds = max(1000, (int) config('radius.password_rounds', 10000));
        $salt = substr(bin2hex(random_bytes(8)), 0, 16);

        $hash = crypt($password, sprintf('$6$rounds=%d$%s$', $rounds, $salt));

        if (! is_string($hash) || strlen($hash) < 20) {
            throw new \RuntimeException('Could not hash the password for FreeRADIUS.');
        }

        return $hash;
    }
}
