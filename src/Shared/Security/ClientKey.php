<?php

declare(strict_types=1);

namespace App\Shared\Security;

/**
 * Calcule une clé de limitation dérivée de l'adresse IP par HMAC sans jamais la stocker en clair.
 */
final class ClientKey
{
    public function __construct(
        private readonly string $secret,
    ) {
    }

    public function fromIp(string $ip, string $scope = 'default'): string
    {
        $material = sprintf('ip|%s|%s', $scope, trim($ip));

        return hash_hmac('sha256', $material, $this->secret);
    }

    public function fromSession(string $sessionId, string $scope = 'default'): string
    {
        $material = sprintf('session|%s|%s', $scope, $sessionId);

        return hash_hmac('sha256', $material, $this->secret);
    }
}
