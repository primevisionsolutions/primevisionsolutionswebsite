<?php

declare(strict_types=1);

namespace App\Portfolio\Entity;

use App\Portfolio\Enum\ProjectKind;
use App\Shared\Enum\PublicationStatus;

/**
 * Représente les données communes d'une réalisation du portfolio.
 */
final readonly class Project
{
    /**
     * @param list<string> $technologies
     * @param list<int> $galleryIds
     * @param list<int> $relatedArticleIds
     * @param list<int> $relatedProjectIds
     */
    public function __construct(
        public int $id,
        public string $slug,
        public ProjectKind $kind,
        public string $serviceCode,
        public ?int $year,
        public ?string $duration,
        public int $position,
        public PublicationStatus $status,
        public ?string $publishedAt,
        public ?int $coverMediaId,
        public array $galleryIds,
        public ?string $liveUrl,
        public ?string $demoKey,
        public array $technologies,
        public array $relatedArticleIds,
        public array $relatedProjectIds,
        public bool $isFeatured,
        public bool $isIndexable,
        public bool $everPublished,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
