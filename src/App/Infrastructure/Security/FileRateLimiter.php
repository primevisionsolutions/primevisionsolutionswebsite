<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Implémentation fondée sur le limiteur historique (fichiers dans storage/cache, clé = action + IP).
 */
final class FileRateLimiter implements RateLimiter
{
    public function allow(string $action, int $max, int $windowSeconds): bool
    {
        return \Security::rateLimit($action, $max, $windowSeconds);
    }
}
