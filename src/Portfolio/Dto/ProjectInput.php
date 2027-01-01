<?php

declare(strict_types=1);

namespace App\Portfolio\Dto;

use App\Portfolio\Enum\ProjectKind;
use App\Shared\Enum\PublicationStatus;

/**
 * Transporte les données saisies dans le formulaire d'une réalisation.
 */
final readonly class ProjectInput
{
    /**
     * @param list<string> $technologies
     * @param list<string> $approachPoints
     * @param list<array{title: string, text: string}> $solution
     * @param list<string> $contents
     * @param list<int> $galleryIds
     * @param array<int, string> $galleryAlts
     * @param list<int> $relatedArticleIds
     * @param list<int> $relatedProjectIds
     */
    public function __construct(
        public string $locale,
        public string $action,
        public int $version,
        public string $name,
        public string $title,
        public string $sector,
        public string $duration,
        public string $summary,
        public string $cardText,
        public string $seoTitle,
        public ?string $contextHtml,
        public ?string $approachHtml,
        public array $approachPoints,
        public array $solution,
        public array $contents,
        public string $disclaimer,
        public string $coverAlt,
        public array $galleryAlts,
        public string $slug,
        public ProjectKind $kind,
        public string $kindInput,
        public string $serviceCode,
        public ?int $year,
        public string $yearInput,
        public int $position,
        public string $positionInput,
        public PublicationStatus $status,
        public string $publishedAtInput,
        public ?string $publishedAtUtc,
        public ?int $coverMediaId,
        public array $galleryIds,
        public string $demoKey,
        public array $technologies,
        public array $relatedArticleIds,
        public array $relatedProjectIds,
        public bool $isIndexable,
    ) {
    }
}
