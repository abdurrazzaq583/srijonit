<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;

/**
 * PPPoE subscribers are not regular users: PppoeUser stores its password
 * encrypted with Crypt (reversible) rather than hashed, so the inherited
 * Hash::check() credential validation would never match. The model's
 * password accessor already returns the decrypted plaintext, which lets us
 * compare directly here.
 */
class PppoeUserProvider extends EloquentUserProvider
{
    public function validateCredentials(UserContract $user, array $credentials): bool
    {
        $plain = $credentials['password'] ?? null;
        $stored = $user->getAuthPassword();

        if ($plain === null || $stored === null || $stored === '') {
            return false;
        }

        return hash_equals((string) $stored, (string) $plain);
    }

    /**
     * PPPoE passwords are stored with Crypt (reversible), never hashed, so
     * the framework's rehash step always reports "needs rehash" for the
     * decrypted plaintext. Honouring it would bcrypt the password, push it
     * back through the model's encrypting mutator, corrupt the credential
     * and overflow the varchar(255) column with the longer ciphertext.
     */
    public function rehashPasswordIfRequired(UserContract $user, array $credentials, bool $force = false): void
    {
        // Intentionally a no-op: there is nothing to rehash.
    }
}
