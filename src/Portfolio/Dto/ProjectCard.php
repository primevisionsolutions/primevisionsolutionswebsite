<?php

declare(strict_types=1);

namespace App\Portfolio\Dto;

/**
 * Données d'une carte de la page Réalisations.
 */
final readonly class ProjectCard
{
    /**
     * @param list<string> $technologies
     * @param array{src: string, srcset: string, width: int, height: int, alt: string}|null $image
     */
    public function __construct(
        public string $name,
        public string $url,
        public string $serviceCode,
        public string $filterGroup,
        public string $phrase,
        public string $sector,
        public string $duration,
        public array $technologies,
        public string $demoKey,
        public ?array $image,
    ) {
    }
}
