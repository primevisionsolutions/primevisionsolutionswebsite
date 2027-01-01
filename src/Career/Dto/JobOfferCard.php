<?php

declare(strict_types=1);

namespace App\Career\Dto;

/**
 * Représente une ligne d'offre d'emploi prête à afficher sur la page Carrières.
 */
final readonly class JobOfferCard
{
    /**
     * @param list<string> $skills
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $url,
        public string $applyUrl,
        public bool $isFeatured,
        public string $department,
        public string $titleMain,
        public string $titleSuffix,
        public string $titlePlain,
        public string $summary,
        public string $contractLine,
        public string $remoteLine,
        public string $skillsLine,
        public array $skills,
        public string $searchText,
    ) {
    }
}
