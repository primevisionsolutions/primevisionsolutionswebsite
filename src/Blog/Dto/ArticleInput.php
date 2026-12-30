<?php

declare(strict_types=1);

namespace App\Blog\Dto;

use App\Blog\Enum\ArticleTopic;
use App\Shared\Enum\PublicationStatus;

/**
 * Données saisies pour la création ou la modification d'un article.
 */
final readonly class ArticleInput
{
    /**
     * @param list<int> $relatedArticleIds
     */
    public function __construct(
        public string $locale,
        public string $action,
        public int $version,
        public string $title,
        public string $summary,
        public string $seoTitle,
        public ?string $bodyJson,
        public string $coverAlt,
        public string $slug,
        public ArticleTopic $topic,
        public PublicationStatus $status,
        public string $publishedAtInput,
        public ?string $publishedAtUtc,
        public ?int $coverMediaId,
        public ?string $serviceCode,
        public ?int $authorId,
        public array $relatedArticleIds,
        public bool $isIndexable,
    ) {
    }
}
