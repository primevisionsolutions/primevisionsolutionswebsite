<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

/**
 * Résultat d'un contrôle affiché dans le bloc « État du site ».
 */
final readonly class HealthCheck
{
    public function __construct(
        public bool $ok,
        public string $titleKey,
        public string $descriptionKey,
    ) {
    }
}
