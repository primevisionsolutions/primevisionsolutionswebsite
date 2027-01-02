<?php

declare(strict_types=1);

namespace App\Career\Entity;

/**
 * Représente le contenu traduit d'une offre d'emploi dans une langue donnée.
 */
final readonly class JobOfferTranslation
{
    /**
     * @param list<string> $missions
     * @param list<string> $profile
     * @param list<string> $benefits
     */
    public function __construct(
        public int $jobOfferId,
        public string $locale,
        public string $title,
        public string $department,
        public string $contractType,
        public string $location,
        public string $remotePolicy,
        public string $workHours,
        public string $salary,
        public string $experience,
        public string $skills,
        public string $summary,
        public string $descriptionHtml,
        public array $missions,
        public array $profile,
        public array $benefits,
        public ?string $seoTitle,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
