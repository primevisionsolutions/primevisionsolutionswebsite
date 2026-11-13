<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Source de l'heure courante, injectable pour rendre les traitements datés testables.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
