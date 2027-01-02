<?php

declare(strict_types=1);

namespace App\Catalog\Contract;

/**
 * Contrat de lecture des tarifs HT des formules et services.
 */
interface PriceProviderInterface
{
    public function planPrice(string $serviceCode, string $planCode): int;

    public function startingPrice(string $serviceCode): int;
}
