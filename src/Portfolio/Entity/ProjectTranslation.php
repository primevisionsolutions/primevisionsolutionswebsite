<?php

declare(strict_types=1);

namespace App\Portfolio\Entity;

/**
 * Représente le contenu traduit d'une réalisation dans une langue donnée.
 */
final readonly class ProjectTranslation
{
    /**
     * @param list<string> $approachPoints
     * @param list<array{title: string, text: string}> $solution
     * @param list<string> $results
     * @param list<string> $contents
     */
    public function __construct(
        public int $projectId,
        public string $locale,
        public string $name,
        public string $title,
        public string $sector,
        public string $summary,
        public string $contextHtml,
        public string $approachHtml,
        public array $approachPoints,
        public array $solution,
        public array $results,
        public array $contents,
        public string $disclaimer,
        public ?string $seoTitle,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
