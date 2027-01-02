<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Shared\Security\PublicAddressGuard;
use App\Shared\Security\UnsafeAddressException;

/**
 * Accepte seulement une adresse de base https, sans identifiants ni paramètres, vers une machine publique.
 */
final class ProviderUrlPolicy
{
    private const string PATTERN = '#\Ahttps://(\[[0-9a-fA-F:.]+\]|[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?)(:\d{1,5})?(/[^\s?\#]*)?\z#';

    public function __construct(
        private readonly PublicAddressGuard $guard,
    ) {
    }

    /**
     * Adresse IP publique à imposer à la connexion.
     *
     * @throws UnsafeAddressException
     */
    public function pinnedAddress(string $baseUrl): string
    {
        if (preg_match(self::PATTERN, $baseUrl, $matches) !== 1) {
            throw new UnsafeAddressException('adresse_privee');
        }

        return $this->guard->resolvePublicIp($matches[1]);
    }
}
