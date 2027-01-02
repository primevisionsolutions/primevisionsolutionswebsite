<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Réponse HTTP de redirection vers une cible sûre.
 */
final class RedirectResponse extends Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        string $location,
        int $statusCode = 302,
        array $headers = [],
    ) {
        $safeLocation = preg_replace('/[\r\n\x00-\x1F\x7F]+/', '', $location) ?? '/';
        $headers['Location'] = $safeLocation !== '' ? $safeLocation : '/';

        parent::__construct('', $statusCode, $headers);
    }
}
