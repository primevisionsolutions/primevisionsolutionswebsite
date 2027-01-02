<?php

declare(strict_types=1);

namespace App\Portfolio\Dto;

use App\Blog\Dto\PublishedArticleLink;
use App\Portfolio\Enum\ProjectKind;

/**
 * Porte l'ensemble des données résolues pour afficher la fiche publique d'une réalisation.
 */
final readonly class ProjectView
{
    /**
     * @param list<string> $technologies
     * @param list<string> $approachPoints
     * @param list<array{title: string, text: string}> $solution
     * @param list<string> $contents
     * @param list<string> $demoCaptionKeys
     * @param list<array{src: string, srcset: string, width: int, height: int, alt: string}> $galleryImages
     * @param list<array{url: string, tone: int, serviceCode: string, name: string, title: string}> $relatedProjects
     * @param list<PublishedArticleLink> $relatedArticles
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $url,
        public int $tone,
        public ProjectKind $kind,
        public ?int $year,
        public string $serviceCode,
        public ?string $serviceUrl,
        public int $startingPrice,
        public bool $isMonthlyService,
        public string $name,
        public string $title,
        public string $sector,
        public string $duration,
        public string $summary,
        public string $contextHtml,
        public string $approachHtml,
        public array $approachPoints,
        public array $solution,
        public array $contents,
        public array $technologies,
        public string $disclaimer,
        public ?string $seoTitle,
        public bool $isIndexable,
        public ?string $demoKey,
        public ?string $demoPartial,
        public array $demoCaptionKeys,
        public array $galleryImages,
        public array $relatedProjects,
        public array $relatedArticles,
    ) {
    }
}
