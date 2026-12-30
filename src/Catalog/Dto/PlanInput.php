<?php

declare(strict_types=1);

namespace App\Catalog\Dto;

/**
 * Transporte les données validées d'une formule tarifaire lors d'une sauvegarde.
 */
final readonly class PlanInput
{
    /**
     * @param list<string> $features
     */
    public function __construct(
        public int $planId,
        public string $code,
        public ?int $price,
        public ?bool $isHighlighted,
        public string $name,
        public string $tagline,
        public string $delay,
        public array $features,
    ) {
    }
}
