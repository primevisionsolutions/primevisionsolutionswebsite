<?php

declare(strict_types=1);

namespace App\Catalog\Dto;

/**
 * Transporte une formule traduite, prête à être affichée sur une page publique.
 */
final readonly class PlanView
{
    /**
     * @param list<string> $features
     */
    public function __construct(
        public string $serviceCode,
        public string $code,
        public string $name,
        public string $tagline,
        public string $delay,
        public int $price,
        public string $formattedPrice,
        public bool $isMonthly,
        public bool $isHighlighted,
        public array $features,
    ) {
    }
}
