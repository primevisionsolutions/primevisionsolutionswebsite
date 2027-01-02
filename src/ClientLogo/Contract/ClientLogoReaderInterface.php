<?php

declare(strict_types=1);

namespace App\ClientLogo\Contract;

use App\ClientLogo\Entity\ClientLogo;

/**
 * Expose la liste ordonnée des logos clients visibles dotés d'une image pour la page d'accueil.
 */
interface ClientLogoReaderInterface
{
    /**
     * @return list<ClientLogo>
     */
    public function listVisible(): array;
}
