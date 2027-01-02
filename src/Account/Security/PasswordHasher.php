<?php

declare(strict_types=1);

namespace App\Account\Security;

/**
 * Hache, vérifie et contrôle la mise à niveau des mots de passe administrateurs.
 */
final class PasswordHasher
{
    /**
     * Hachage factice pré-calculé (bcrypt, coût 12) pour égaliser le temps de réponse des comptes inconnus.
     */
    private const string DUMMY_HASH = '$2y$12$C6UzMDM.H6dfI/f/IKxGhuX1n2N8.mG/b8G9dZ5xQ8L4m0K1n2O3p';

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function verify(string $password, string $hash): bool
    {
        if ($password === '' || $hash === '') {
            return false;
        }

        return password_verify($password, $hash);
    }

    public function dummyHash(): string
    {
        return self::DUMMY_HASH;
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }
}
