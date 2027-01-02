<?php

declare(strict_types=1);

namespace App\Shared\Security;

use RuntimeException;

/**
 * Calcule une clé de limitation dérivée de l'adresse IP par HMAC sans jamais la stocker en clair.
 */
final class ClientKey
{
    public function __construct(
        private readonly string $secret,
        string $env = 'production',
    ) {
        if ($env === 'production' && $this->secret === '') {
            $message = 'Variable de configuration obligatoire absente : APP_SECRET';
            error_log($message);
            throw new RuntimeException($message);
        }
    }

    public function fromIp(string $ip, string $scope = 'default'): string
    {
        $material = sprintf('ip|%s|%s', $scope, trim($ip));

        return hash_hmac('sha256', $material, $this->secret);
    }

    public function fromAccount(string $email, string $scope = 'login'): string
    {
        $normalized = mb_strtolower(trim($email), 'UTF-8');
        $material = sprintf('account|%s|%s', $scope, $normalized);

        return hash_hmac('sha256', $material, $this->secret);
    }

    public function fromSession(string $sessionId, string $scope = 'default'): string
    {
        $material = sprintf('session|%s|%s', $scope, $sessionId);

        return hash_hmac('sha256', $material, $this->secret);
    }
}
