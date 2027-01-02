<?php

declare(strict_types=1);

namespace App\Catalog\Entity;

/**
 * Représente la traduction (nom, accroche, délai, avantages) d'une formule tarifaire.
 */
final readonly class ServicePlanTranslation
{
    /**
     * @param list<string> $features
     */
    public function __construct(
        public int $planId,
        public string $locale,
        public string $name,
        public string $tagline,
        public string $delay,
        public array $features,
    ) {
    }
}
