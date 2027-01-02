<?php

declare(strict_types=1);

namespace App\Career\Dto;

use App\Career\Enum\JobOfferStatus;

/**
 * Transporte les données saisies dans le formulaire d'une offre d'emploi.
 */
final readonly class JobOfferInput
{
    /**
     * @param list<string> $missions
     * @param list<string> $profile
     * @param list<string> $benefits
     */
    public function __construct(
        public string $locale,
        public string $action,
        public int $version,
        public string $title,
        public string $department,
        public string $contractType,
        public string $location,
        public string $remotePolicy,
        public string $workHours,
        public string $salary,
        public string $experience,
        public string $summary,
        public string $seoTitle,
        public ?string $descriptionHtml,
        public array $missions,
        public array $profile,
        public array $benefits,
        public string $slug,
        public string $reference,
        public string $skills,
        public bool $isFeatured,
        public JobOfferStatus $status,
        public string $publishedAtInput,
        public ?string $publishedAtUtc,
        public bool $isIndexable,
    ) {
    }
}
