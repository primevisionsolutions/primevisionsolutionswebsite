<?php

declare(strict_types=1);

namespace App\Blog\Entity;

use App\Blog\Enum\ArticleTopic;
use App\Shared\Enum\PublicationStatus;

/**
 * Représente un article du blog (champs communs à toutes les langues).
 */
final readonly class Article
{
    /**
     * @param list<int> $relatedArticleIds
     */
    public function __construct(
        public int $id,
        public string $slug,
        public ArticleTopic $topic,
        public PublicationStatus $status,
        public ?string $publishedAt,
        public ?int $coverMediaId,
        public ?string $serviceCode,
        public ?int $authorId,
        public array $relatedArticleIds,
        public bool $isIndexable,
        public bool $everPublished,
        public int $readingMinutes,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
