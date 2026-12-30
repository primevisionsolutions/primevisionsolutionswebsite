<?php

declare(strict_types=1);

namespace App\Career\Contract;

/**
 * Fournit le nombre d'offres d'emploi actuellement ouvertes pour l'accueil du dashboard.
 */
interface JobOfferStatsInterface
{
    public function countPublished(): int;
}
