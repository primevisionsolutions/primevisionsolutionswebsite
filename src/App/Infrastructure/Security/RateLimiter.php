<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Limitation du nombre d'actions par adresse IP sur une fenêtre de temps.
 */
interface RateLimiter
{
    public function allow(string $action, int $max, int $windowSeconds): bool;
}
