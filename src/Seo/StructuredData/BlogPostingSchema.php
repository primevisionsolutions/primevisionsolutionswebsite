<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit un article ; seules les informations connues sont écrites.
 */
final readonly class BlogPostingSchema implements SchemaInterface
{
    /**
     * @param array<string, string>|null $author
     */
    public function __construct(
        private string $url,
        private string $headline,
        private string $publishedAt,
        private ?string $imageUrl = null,
        private ?string $id = null,
        private ?string $description = null,
        private ?string $modifiedAt = null,
        private ?string $locale = null,
        private ?array $author = null,
    ) {
    }

    public function toArray(): array
    {
        return array_filter([
            '@type' => 'BlogPosting',
            '@id' => $this->id,
            'headline' => $this->headline,
            'description' => $this->description,
            'url' => $this->url,
            'datePublished' => $this->publishedAt,
            'dateModified' => $this->modifiedAt,
            'inLanguage' => $this->locale,
            'author' => $this->author,
            'image' => $this->imageUrl,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
