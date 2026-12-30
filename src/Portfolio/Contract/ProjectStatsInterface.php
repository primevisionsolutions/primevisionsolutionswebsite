<?php

declare(strict_types=1);

namespace App\Portfolio\Contract;

/**
 * Fournit le nombre de réalisations effectivement en ligne pour l'accueil du tableau de bord.
 */
interface ProjectStatsInterface
{
    public function countPublished(): int;
}
