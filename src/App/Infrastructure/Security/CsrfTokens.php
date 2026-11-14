<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Http\Session\Session;

/**
 * Jetons anti-CSRF gardés en session, un par formulaire ou outil (clé de session).
 * Disponible dans les vues sous le nom $csrf.
 */
final class CsrfTokens
{
    public function __construct(private readonly Session $session) {}

    /** Jeton de la clé donnée ; démarre la session et crée le jeton au besoin. */
    public function token(string $key): string
    {
        $this->session->start();

        return $this->ensure($key);
    }

    /**
     * Jeton seulement si une session est déjà ouverte, sinon chaîne vide : n'ouvre jamais de session
     * (les pages publiques mises en cache ne doivent pas déposer de cookie).
     */
    public function tokenIfSessionActive(string $key): string
    {
        return $this->session->isActive() ? $this->ensure($key) : '';
    }

    private function ensure(string $key): string
    {
        $token = $this->session->get($key);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set($key, $token);
        }

        return $token;
    }
}
