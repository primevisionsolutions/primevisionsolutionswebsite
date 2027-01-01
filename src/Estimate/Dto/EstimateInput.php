<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Représente les choix validés d'une estimation de budget envoyés par le visiteur.
 */
final readonly class EstimateInput
{
    /**
     * @param list<string> $options Codes des options cochées.
     */
    public function __construct(
        public string $service,
        public int $tier,
        public int $elements,
        public array $options = [],
        public string $plan = 'none',
        public bool $priority = false,
        public bool $ttc = false,
    ) {
    }
}
