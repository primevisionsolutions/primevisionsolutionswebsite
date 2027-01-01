<?php

declare(strict_types=1);

namespace App\Career\Dto;

/**
 * Porte les données complètes d'une offre d'emploi prête à afficher sur sa fiche publique ou en aperçu.
 */
final readonly class JobOfferView
{
    /**
     * @param list<string> $missions
     * @param list<string> $profile
     * @param list<string> $benefits
     * @param list<JobOfferCard> $otherOffers
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $url,
        public string $department,
        public string $titleMain,
        public string $titleSuffix,
        public string $titlePlain,
        public string $summary,
        public ?string $seoTitle,
        public bool $isIndexable,
        public bool $isPreview,
        public string $publishedAtIso,
        public string $contractType,
        public string $contractHoursLine,
        public string $locationMain,
        public string $locationSup,
        public string $remotePolicy,
        public string $experience,
        public string $salary,
        public string $reference,
        public string $formSubtitleLine,
        public string $descriptionHtml,
        public array $missions,
        public array $profile,
        public array $benefits,
        public string $toolsLine,
        public array $otherOffers,
        public string $allOffersLabel,
    ) {
    }
}
