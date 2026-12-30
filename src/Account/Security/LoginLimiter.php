<?php

declare(strict_types=1);

namespace App\Account\Security;

use App\Core\Security\RateLimiter;
use App\Shared\Security\ClientKey;

/**
 * Applique la limitation des essais de connexion (5/IP et 10/compte en 15 min) via des clés HMAC.
 */
final class LoginLimiter
{
    private const string IP_LIMITER = 'login_ip';
    private const string ACCOUNT_LIMITER = 'login_account';

    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
    ) {
    }

    /**
     * Réserve un essai sur l'IP puis sur le compte avant de vérifier le mot de passe ou le code.
     */
    public function consume(string $ip, string $email): bool
    {
        $ipHash = $this->clientKey->fromIp($ip, 'login');
        if (!$this->rateLimiter->consume(self::IP_LIMITER, $ipHash)) {
            return false;
        }

        $accountHash = $this->clientKey->fromAccount($email, 'login');
        if (!$this->rateLimiter->consume(self::ACCOUNT_LIMITER, $accountHash)) {
            $this->rateLimiter->release(self::IP_LIMITER, $ipHash);

            return false;
        }

        return true;
    }

    /**
     * Retire uniquement le dernier essai sur les deux clés après validation de la première étape.
     */
    public function release(string $ip, string $email): void
    {
        $this->rateLimiter->release(self::IP_LIMITER, $this->clientKey->fromIp($ip, 'login'));
        $this->rateLimiter->release(self::ACCOUNT_LIMITER, $this->clientKey->fromAccount($email, 'login'));
    }

    /**
     * Efface tous les essais sur les deux clés après une connexion complète.
     */
    public function clear(string $ip, string $email): void
    {
        $this->rateLimiter->clear(self::IP_LIMITER, $this->clientKey->fromIp($ip, 'login'));
        $this->rateLimiter->clear(self::ACCOUNT_LIMITER, $this->clientKey->fromAccount($email, 'login'));
    }
}
