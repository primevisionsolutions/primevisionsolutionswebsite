<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Session\Session;

/**
 * Génère et vérifie des jetons CSRF distincts par formulaire.
 */
final class CsrfTokens
{
    private const string SESSION_KEY = '_csrf_tokens';

    public function __construct(
        private readonly Session $session,
    ) {
    }

    public function token(string $form): string
    {
        $tokens = $this->storedTokens();
        if (!isset($tokens[$form]) || $tokens[$form] === '') {
            $tokens[$form] = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $tokens);
        }

        return $tokens[$form];
    }

    public function verify(string $form, string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $expected = $this->storedTokens()[$form] ?? '';
        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    /**
     * Vérifie un jeton contre les formulaires actifs de la session.
     */
    public function verifyAny(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $matched = false;
        foreach ($this->storedTokens() as $expected) {
            if ($expected !== '' && hash_equals($expected, $token)) {
                $matched = true;
            }
        }

        return $matched;
    }

    /**
     * @return array<string, string>
     */
    private function storedTokens(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);
        if (!is_array($raw)) {
            return [];
        }

        $tokens = [];
        foreach ($raw as $form => $value) {
            if (is_string($form) && is_string($value)) {
                $tokens[$form] = $value;
            }
        }

        return $tokens;
    }
}
