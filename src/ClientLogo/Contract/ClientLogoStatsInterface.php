<?php

declare(strict_types=1);

namespace App\ClientLogo\Contract;

/**
 * Fournit le nombre de logos clients visibles pour le contrôle d'accueil du dashboard.
 */
interface ClientLogoStatsInterface
{
    public function countVisible(): int;
}
