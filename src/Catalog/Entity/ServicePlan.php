<?php

declare(strict_types=1);

namespace App\Catalog\Entity;

/**
 * Représente une formule tarifaire rattachée à un service.
 */
final readonly class ServicePlan
{
    public function __construct(
        public int $id,
        public int $serviceId,
        public string $code,
        public int $price,
        public bool $isMonthly,
        public bool $isHighlighted,
        public int $position,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
