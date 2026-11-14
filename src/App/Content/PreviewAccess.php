<?php

declare(strict_types=1);

namespace App\Content;

use Closure;

/**
 * Accès à l'aperçu d'un contenu non publié : lien d'aperçu signé (?preview=<jeton>) ou administrateur connecté.
 */
final class PreviewAccess
{
    /** En-têtes d'une page d'aperçu : jamais indexée ni mise en cache. */
    public const HEADERS = ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private, max-age=0'];

    /**
     * @param Closure(string, string, string): bool $tokenIsValid jeton d'aperçu valide pour (type, slug, jeton)
     * @param Closure(): ?array<string, mixed>       $publicAdmin  administrateur connecté qui visite le site
     */
    public function __construct(
        private readonly Closure $tokenIsValid,
        private readonly Closure $publicAdmin,
    ) {}

    public function allows(string $type, string $slug, string $token): bool
    {
        return ($this->tokenIsValid)($type, $slug, $token)
            || ($token !== '' && ($this->publicAdmin)() !== null);
    }
}
