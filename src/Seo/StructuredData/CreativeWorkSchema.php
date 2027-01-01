<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit une réalisation de l'agence.
 */
final readonly class CreativeWorkSchema implements SchemaInterface
{
    /**
     * @param list<string> $technologies
     */
    public function __construct(
        private string $pageUrl,
        private string $title,
        private string $summary,
        private string $locale,
        private ?int $year,
        private string $sector,
        private array $technologies,
        private ?string $imageUrl,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            '@type' => 'CreativeWork',
            '@id' => $this->pageUrl . '#work',
            'url' => $this->pageUrl,
            'name' => $this->title,
            'headline' => $this->title,
            'description' => $this->summary,
            'inLanguage' => $this->locale,
            'dateCreated' => $this->year !== null ? (string) $this->year : null,
            'genre' => $this->sector !== '' ? $this->sector : null,
            'keywords' => $this->technologies !== [] ? implode(', ', $this->technologies) : null,
            'image' => $this->imageUrl,
        ], static fn (?string $value): bool => $value !== null);
    }
}
