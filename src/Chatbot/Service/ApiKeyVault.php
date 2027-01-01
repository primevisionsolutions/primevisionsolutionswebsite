<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Shared\Security\SecretCipher;
use RuntimeException;

/**
 * Chiffre les clés d'API avec AI_ENCRYPTION_KEY et n'en garde en clair que les quatre derniers caractères.
 */
final class ApiKeyVault
{
    public function __construct(
        private readonly SecretCipher $cipher,
    ) {
    }

    public function isAvailable(): bool
    {
        try {
            $this->cipher->encrypt('check');

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function seal(#[\SensitiveParameter] string $apiKey): string
    {
        return $this->cipher->encrypt($apiKey);
    }

    /** @throws RuntimeException si la clé de chiffrement manque ou a changé */
    public function open(string $sealed): string
    {
        return $this->cipher->decrypt($sealed);
    }

    public function hint(#[\SensitiveParameter] string $apiKey): string
    {
        return substr($apiKey, -4);
    }
}
