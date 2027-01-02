<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Catalog\Repository\ServiceRepository;
use RuntimeException;

/**
 * Lit les prix HT des formules et des services avec mise en cache par requête.
 */
final class PriceProvider implements PriceProviderInterface
{
    /** @var array<string, int> */
    private array $planCache = [];

    /** @var array<string, int> */
    private array $startingCache = [];

    public function __construct(
        private readonly ServiceRepository $repository,
    ) {
    }

    public function planPrice(string $serviceCode, string $planCode): int
    {
        $cacheKey = $serviceCode . '.' . $planCode;
        if (isset($this->planCache[$cacheKey])) {
            return $this->planCache[$cacheKey];
        }

        $price = $this->repository->findPlanPrice($serviceCode, $planCode);
        if ($price === null) {
            throw new RuntimeException(sprintf('Tarif introuvable : %s.%s', $serviceCode, $planCode));
        }

        $this->planCache[$cacheKey] = $price;

        return $price;
    }

    public function startingPrice(string $serviceCode): int
    {
        if (isset($this->startingCache[$serviceCode])) {
            return $this->startingCache[$serviceCode];
        }

        $price = $this->repository->findStartingPrice($serviceCode);
        if ($price === null) {
            throw new RuntimeException(sprintf('Service sans tarif : %s', $serviceCode));
        }

        $this->startingCache[$serviceCode] = $price;

        return $price;
    }
}
