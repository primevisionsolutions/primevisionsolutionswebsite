<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Catalog\Contract\PlanDirectoryInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Catalog\Dto\PlanView;
use App\Catalog\Repository\ServiceRepository;

/**
 * Rassemble les formules de tous les services pour la page des tarifs.
 */
final class PlanDirectory implements PlanDirectoryInterface
{
    public function __construct(
        private readonly ServiceRepository $repository,
        private readonly ServicePageInterface $servicePages,
    ) {
    }

    public function groupedByService(?string $locale = null): array
    {
        $groups = [];
        foreach ($this->repository->findAll() as $service) {
            foreach ($this->servicePages->plansForService($service->code, $locale) as $plan) {
                $groups[$service->code][] = new PlanView(
                    serviceCode: $service->code,
                    code: $plan['code'],
                    name: $plan['name'],
                    tagline: $plan['tagline'],
                    delay: $plan['delay'],
                    price: $plan['price'],
                    formattedPrice: $plan['formattedPrice'],
                    isMonthly: $plan['isMonthly'],
                    isHighlighted: $plan['isHighlighted'],
                    features: $plan['features'],
                );
            }
        }

        return $groups;
    }
}
