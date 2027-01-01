<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Représente une ligne chiffrée (HT) du devis estimatif.
 */
final readonly class EstimateLine
{
    public function __construct(
        public string $label,
        public int $minHt,
        public int $maxHt,
        public bool $included = false,
        public bool $monthly = false,
    ) {
    }
}
