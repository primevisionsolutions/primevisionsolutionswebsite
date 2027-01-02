<?php

declare(strict_types=1);

namespace App\Catalog\Contract;

use App\Catalog\Dto\PlanView;

/**
 * Contrat de lecture de toutes les formules du catalogue, rangées par service.
 */
interface PlanDirectoryInterface
{
    /**
     * Retourne les formules par code de service, dans l'ordre du catalogue. Un service sans formule est absent.
     *
     * @return array<string, list<PlanView>>
     */
    public function groupedByService(?string $locale = null): array;
}
