<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Http\Request;
use App\Http\Session\Session;
use Closure;

/**
 * Vérification anti-robot des formulaires : Cloudflare Turnstile s'il est configuré, sinon une petite addition
 * dont le résultat est gardé en session (défi à usage unique, renouvelé à chaque affichage).
 */
final class HumanVerification
{
    /**
     * @param Closure(string): bool $verifyTurnstile vérifie un jeton Turnstile auprès de Cloudflare
     */
    public function __construct(
        private readonly Session $session,
        private readonly string $turnstileSiteKey,
        private readonly Closure $verifyTurnstile,
    ) {}

    public function usesTurnstile(): bool
    {
        return $this->turnstileSiteKey !== '';
    }

    /** Vérifie la réponse envoyée ; le défi de calcul est consommé, que la réponse soit juste ou non. */
    public function passes(Request $request, string $challengeKey): bool
    {
        if ($this->usesTurnstile()) {
            return ($this->verifyTurnstile)($request->post('cf-turnstile-response'));
        }

        $answer = trim($request->post('captcha'));
        $expected = $this->session->get($challengeKey);
        $this->session->remove($challengeKey);

        return $expected !== null && is_scalar($expected) && ctype_digit($answer) && (int) $answer === (int) $expected;
    }

    /**
     * Crée un nouveau défi (a + b) et retourne ses deux termes.
     *
     * @return array{0: int, 1: int}
     */
    public function newChallenge(string $challengeKey, int $minA = 2, int $maxA = 9, int $minB = 2, int $maxB = 9): array
    {
        $a = random_int($minA, $maxA);
        $b = random_int($minB, $maxB);
        $this->session->set($challengeKey, $a + $b);

        return [$a, $b];
    }
}
